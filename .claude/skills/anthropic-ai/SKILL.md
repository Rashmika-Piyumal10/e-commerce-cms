---
name: anthropic-ai
description: How to integrate the Anthropic Claude API into ShopWave with streaming SSE — server-side proxy, prompt design, token accounting, error handling. Use this skill whenever the user wants to add or modify AI features — product copy generation, SEO meta, collection descriptions, page section text, or any other Claude-powered workflow. Use this skill whenever the user mentions "AI", "Claude", "Anthropic", "stream", "SSE", "generate", "prompt", "tokens", "✨". The AI experience IS the differentiator vs Shopify — get the streaming UX right.
---

# Anthropic AI Integration for ShopWave

The AI experience is what sets ShopWave apart from Shopify. This skill defines how to wire Anthropic's Claude API into the admin so merchants generate copy in 5-10 seconds with streaming UX. Every detail matters here.

## The flow

```
[Admin UI] -- POST /api/admin/ai/generate { kind, inputs } --> [Laravel]
       Laravel creates ai_generations row (status=running), returns { id, stream_url }
[Admin UI] -- GET /api/admin/ai/stream/{id} (SSE) ----------> [Laravel]
       Laravel opens Anthropic streaming connection
       Laravel parses Anthropic SSE events, re-emits as SSE to UI
       On completion: Laravel updates ai_generations (status=completed, tokens)
[Admin UI] receives streamed text chunks, renders to inline editor
```

We don't expose the Anthropic API to the browser. The Laravel proxy:
- Keeps the API key server-side.
- Lets us enforce per-store credit limits.
- Records every generation for billing + audit.
- Centralises prompt logic (versioned in source control).

## Environment

```
ANTHROPIC_API_KEY=sk-ant-api03-...
ANTHROPIC_MODEL=claude-sonnet-4-20250514
```

The model id may change. Read it from `config('shopwave.anthropic.model')`, which reads `env('ANTHROPIC_MODEL')`. Don't hardcode model strings in app code.

## The Anthropic client

`app/Infrastructure/AI/AnthropicClient.php`:

```php
namespace App\Infrastructure\AI;

use Illuminate\Support\Facades\Http;

final class AnthropicClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $defaultModel,
    ) {}

    /**
     * Stream a messages call. Yields parsed Anthropic events.
     *
     * Event shapes (subset relevant to us):
     *  { type: 'message_start', message: { id, model, ... } }
     *  { type: 'content_block_start', index, content_block: { type:'text', text:'' } }
     *  { type: 'content_block_delta', index, delta: { type:'text_delta', text:'...' } }
     *  { type: 'content_block_stop', index }
     *  { type: 'message_delta', delta: { stop_reason: 'end_turn' }, usage: { output_tokens } }
     *  { type: 'message_stop' }
     *  { type: 'ping' }
     *  { type: 'error', error: { type, message } }
     *
     * @return \Generator<int, array>
     */
    public function streamMessages(array $payload): \Generator
    {
        $payload['stream'] = true;
        $payload['model'] ??= $this->defaultModel;
        $payload['max_tokens'] ??= 1024;

        $response = Http::withHeaders([
                'x-api-key'         => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])
            ->withOptions(['stream' => true])
            ->timeout(120)
            ->post('https://api.anthropic.com/v1/messages', $payload);

        if (!$response->successful()) {
            $body = (string) $response->body();
            throw new \RuntimeException("Anthropic error {$response->status()}: {$body}");
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (!$body->eof()) {
            $chunk = $body->read(8192);
            if ($chunk === '') continue;
            $buffer .= $chunk;

            // SSE format: blank line separates events.
            while (($pos = strpos($buffer, "\n\n")) !== false) {
                $rawEvent = substr($buffer, 0, $pos);
                $buffer   = substr($buffer, $pos + 2);

                $dataLine = collect(explode("\n", $rawEvent))
                    ->first(fn ($line) => str_starts_with($line, 'data: '));

                if (!$dataLine) continue;
                $json = substr($dataLine, 6);
                if ($json === '[DONE]') return;

                $parsed = json_decode($json, true);
                if ($parsed) yield $parsed;
            }
        }
    }

    /** Non-streaming convenience. */
    public function messages(array $payload): array
    {
        $payload['model'] ??= $this->defaultModel;
        $payload['max_tokens'] ??= 1024;

        return Http::withHeaders([
            'x-api-key'         => $this->apiKey,
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', $payload)
          ->throw()->json();
    }
}
```

Registered in a service provider:
```php
$this->app->singleton(AnthropicClient::class, fn () =>
    new AnthropicClient(
        config('shopwave.anthropic.api_key'),
        config('shopwave.anthropic.model'),
    )
);
```

## Prompts in PHP — versioned, reviewable

One prompt class per generation kind. They build the `messages` array from an inputs DTO.

```php
// app/Application/AI/Prompts/ProductCopyPrompt.php
namespace App\Application\AI\Prompts;

final class ProductCopyPrompt
{
    public static function build(array $inputs): array
    {
        $tone = $inputs['tone'] ?? 'friendly';
        $audience = $inputs['audience'] ?? 'general consumers';
        $bullets = collect($inputs['bullets'] ?? [])->map(fn($b) => "- {$b}")->implode("\n");
        $brand = $inputs['brand_voice'] ?? null;

        $system = <<<MD
        You are an expert e-commerce copywriter for ShopWave merchants.

        Write product descriptions that are:
        - Clear and scannable (short paragraphs, 2-3 sentences each)
        - Benefit-led, not feature-led ("never run out of coffee on busy mornings" beats "1kg capacity")
        - Honest — don't invent specs or claims you weren't given
        - Optionally use one ## subheading if there are multiple feature groups
        - End with a confident, low-pressure call-to-action

        Output Markdown only. No preamble, no postamble. Start directly with the description.
        MD;

        $user = <<<MD
        Write a product description.

        Product title: **{$inputs['title']}**
        Audience: {$audience}
        Tone: {$tone}

        Key points to highlight:
        {$bullets}
        MD;

        if ($brand) $user .= "\n\nBrand voice cue: {$brand}";

        return [
            'system'   => $system,
            'messages' => [['role' => 'user', 'content' => $user]],
        ];
    }
}
```

Same pattern for other kinds: `SeoMetaPrompt`, `CollectionCopyPrompt`, `SectionTextPrompt`. Keep prompts **simple and editable** — students should read these and understand them in 30 seconds.

## The streaming proxy endpoint

`app/Http/Controllers/Api/Admin/AiStreamController.php`:

```php
namespace App\Http\Controllers\Api\Admin;

use App\Application\AI\Prompts\{ProductCopyPrompt, SeoMetaPrompt, CollectionCopyPrompt, SectionTextPrompt};
use App\Infrastructure\AI\AnthropicClient;
use App\Models\AiGeneration;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiStreamController
{
    private const KIND_PROMPTS = [
        'product_copy'    => ProductCopyPrompt::class,
        'seo_meta'        => SeoMetaPrompt::class,
        'collection_copy' => CollectionCopyPrompt::class,
        'section_text'    => SectionTextPrompt::class,
    ];

    public function stream(AiGeneration $generation, Request $request, AnthropicClient $anthropic): StreamedResponse
    {
        abort_unless($generation->store_id === store()->id, 404);
        abort_if($generation->status !== 'running', 409, 'Generation already completed.');

        $promptClass = self::KIND_PROMPTS[$generation->kind] ?? null;
        abort_unless($promptClass, 400, 'Unknown kind.');
        $built = $promptClass::build($generation->inputs);

        return response()->stream(function () use ($anthropic, $built, $generation) {
            $outputText = '';
            $outputTokens = 0;
            $inputTokens = 0;

            try {
                $stream = $anthropic->streamMessages([
                    'system'   => $built['system'],
                    'messages' => $built['messages'],
                ]);

                foreach ($stream as $event) {
                    if (connection_aborted()) {
                        $generation->update(['status' => 'cancelled']);
                        return;
                    }

                    if ($event['type'] === 'message_start') {
                        $inputTokens = $event['message']['usage']['input_tokens'] ?? 0;
                    }

                    if ($event['type'] === 'content_block_delta' &&
                        ($event['delta']['type'] ?? null) === 'text_delta') {
                        $delta = $event['delta']['text'];
                        $outputText .= $delta;
                        echo "event: delta\n";
                        echo 'data: ' . json_encode(['text' => $delta]) . "\n\n";
                        @ob_flush(); @flush();
                    }

                    if ($event['type'] === 'message_delta') {
                        $outputTokens = $event['usage']['output_tokens'] ?? $outputTokens;
                    }

                    if ($event['type'] === 'message_stop') {
                        $generation->update([
                            'status'        => 'completed',
                            'output_text'   => $outputText,
                            'input_tokens'  => $inputTokens,
                            'output_tokens' => $outputTokens,
                        ]);
                        echo "event: done\n";
                        echo 'data: ' . json_encode([
                            'text' => $outputText,
                            'tokens' => ['input' => $inputTokens, 'output' => $outputTokens],
                        ]) . "\n\n";
                        @ob_flush(); @flush();
                        return;
                    }
                }
            } catch (\Throwable $e) {
                report($e);
                $generation->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
                echo "event: error\n";
                echo 'data: ' . json_encode(['message' => 'Generation failed. Try again.']) . "\n\n";
                @ob_flush(); @flush();
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no', // disable nginx buffering
        ]);
    }
}
```

The `kick-off` endpoint that creates the generation row:

```php
public function generate(StoreAiGenerationRequest $request): AiGenerationResource
{
    $generation = AiGeneration::create([
        'user_id'    => $request->user()->id,
        'kind'       => $request->validated('kind'),
        'target_type'=> $request->validated('target_type'),
        'target_id'  => $request->validated('target_id'),
        'inputs'     => $request->validated('inputs'),
        'status'     => 'running',
        'model'      => config('shopwave.anthropic.model'),
    ]);

    return (new AiGenerationResource($generation))->additional([
        'stream_url' => route('admin.ai.stream', $generation),
    ]);
}
```

## The frontend — `useAiStream()` composable

```js
// composables/useAiStream.js
import { ref } from 'vue'
import { useApi } from './useApi'

export function useAiStream() {
  const text = ref('')
  const isStreaming = ref(false)
  const error = ref(null)
  const tokens = ref(null)
  let eventSource = null

  async function start(kind, inputs, target = {}) {
    text.value = ''
    error.value = null
    tokens.value = null
    isStreaming.value = true

    try {
      const api = useApi()
      const { data, stream_url } = await api.post('/admin/ai/generate', {
        kind, inputs,
        target_type: target.type ?? null,
        target_id:   target.id   ?? null,
      })

      // SSE requires the same origin or CORS-allowed; EventSource doesn't
      // send custom headers, so we authenticate via a one-time token in
      // the URL OR open with fetch and read the stream manually.
      // Easiest: use fetch + ReadableStream and parse SSE ourselves.
      await streamFromFetch(stream_url, api)
    } catch (e) {
      error.value = e.message || 'Generation failed'
    } finally {
      isStreaming.value = false
    }
  }

  async function streamFromFetch(url, api) {
    const res = await api.raw(url.replace(import.meta.env.VITE_API_BASE, ''), {
      headers: { Accept: 'text/event-stream' },
    })
    // NOTE: api.raw above returns parsed JSON for non-ok; for SSE we want the raw Response.
    // For simplicity here, fetch manually:

    const response = await fetch(url, {
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('sw_token')}`,
        'X-Store-Slug': useStoreSlug(),
        'Accept': 'text/event-stream',
      },
    })

    const reader = response.body.getReader()
    const decoder = new TextDecoder()
    let buffer = ''

    while (true) {
      const { value, done } = await reader.read()
      if (done) break
      buffer += decoder.decode(value, { stream: true })

      let idx
      while ((idx = buffer.indexOf('\n\n')) !== -1) {
        const raw = buffer.slice(0, idx)
        buffer = buffer.slice(idx + 2)
        const event = parseSse(raw)
        handle(event)
      }
    }
  }

  function parseSse(raw) {
    const lines = raw.split('\n')
    const out = { event: 'message', data: '' }
    for (const l of lines) {
      if (l.startsWith('event: ')) out.event = l.slice(7).trim()
      else if (l.startsWith('data: ')) out.data += l.slice(6)
    }
    try { out.data = JSON.parse(out.data) } catch {}
    return out
  }

  function handle(ev) {
    if (ev.event === 'delta') text.value += ev.data.text
    if (ev.event === 'done')  { tokens.value = ev.data.tokens }
    if (ev.event === 'error') { error.value = ev.data.message }
  }

  function abort() {
    eventSource?.close()
    isStreaming.value = false
  }

  return { text, isStreaming, error, tokens, start, abort }
}

function useStoreSlug() {
  // Helper that reads from the store/auth Pinia store.
  // Inline implementation depends on your setup.
  return JSON.parse(localStorage.getItem('sw_store') || '{}').slug || ''
}
```

## UI: the AI button

`components/ai/AiAssistButton.vue`:

```vue
<script setup>
import { ref } from 'vue'
import { Sparkles } from 'lucide-vue-next'
import { useAiStream } from '@/composables/useAiStream'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'

const props = defineProps({
  kind: { type: String, required: true },
  inputs: { type: Object, required: true },
  target: { type: Object, default: () => ({}) },
})
const emit = defineEmits(['accept'])

const open = ref(false)
const { text, isStreaming, error, start } = useAiStream()

async function go() {
  open.value = true
  await start(props.kind, props.inputs, props.target)
}

function accept() {
  emit('accept', text.value)
  open.value = false
}
</script>

<template>
  <BaseButton variant="ghost" size="sm" @click="go">
    <Sparkles class="h-4 w-4" /> AI
  </BaseButton>

  <BaseModal :open="open" @close="open = false" title="AI Assistant">
    <div class="min-h-32 max-h-96 overflow-y-auto rounded-lg bg-slate-50 p-4 prose prose-sm">
      <div v-if="error" class="text-rose-600">{{ error }}</div>
      <div v-else-if="!text && isStreaming" class="text-slate-500">Thinking...</div>
      <div v-else v-html="renderMarkdown(text)"></div>
      <span v-if="isStreaming" class="inline-block h-4 w-2 bg-slate-700 animate-pulse" />
    </div>
    <template #footer>
      <BaseButton variant="ghost" @click="open = false">Cancel</BaseButton>
      <BaseButton variant="primary" :disabled="isStreaming || !text" @click="accept">
        Use this
      </BaseButton>
    </template>
  </BaseModal>
</template>
```

Use in the product editor:

```vue
<AiAssistButton
  kind="product_copy"
  :inputs="{ title: form.title, bullets: form.bullets, tone: 'friendly' }"
  :target="{ type: 'product', id: form.id }"
  @accept="text => form.description_html = renderMarkdownToHtml(text)"
/>
```

## Credit guards

Before opening a generation, check the store's plan credits. A simple counter on `stores.ai_credits_used_this_period` decremented on each `message_stop`. If a generation would exceed:

```php
public function authorize(): bool
{
    return store()->ai_credits_used_this_period < store()->plan->ai_credits_monthly;
}

protected function failedAuthorization()
{
    abort(402, 'AI credits exhausted for this month. Upgrade your plan.');
}
```

UI handles the `402` by showing an "Upgrade" CTA.

## Error handling rules

- **API errors mid-stream:** parse Anthropic `error` event; mark generation `failed`; send SSE `error` event to client.
- **Network drop:** `connection_aborted()` check in the loop; mark `cancelled`.
- **Rate limits (429):** retry once with backoff; if still fails, surface to user as "Anthropic is busy — try again in a moment."
- **Invalid prompt (4xx that isn't rate limit):** mark failed, log the prompt + response for debugging, show generic error to user.

## Token accounting

Every completed generation has:
- `input_tokens` (from `message_start.usage.input_tokens`)
- `output_tokens` (from `message_delta.usage.output_tokens`)
- `model`
- `target_type`, `target_id` for audit

Make a simple `Reports → AI Usage` page that lists generations with token totals + cost (if we want to expose it).

## Tips for live demo

- Pre-warm a couple of generations off-camera so the audience sees instant streaming. Streaming feels magical only when the first delta arrives in <2s.
- Use a simple example (3-bullet product) for the live demo, not a 20-bullet edge case.
- Have a fallback: if Anthropic is down during the webinar, have a "fake stream" toggle that yields canned text token-by-token from a setTimeout loop. Wrap the AnthropicClient in a small adapter so this swap is trivial.

## Final checklist

- [ ] API key in `.env`, never in code or client.
- [ ] Each prompt kind in its own class in `app/Application/AI/Prompts/`.
- [ ] Every generation persists to `ai_generations` with status lifecycle (`running → completed | failed | cancelled`).
- [ ] SSE uses `event:` + `data:` lines; emit `error` event on failures.
- [ ] Frontend uses `fetch` + ReadableStream (so we can pass auth headers EventSource can't).
- [ ] Markdown output rendered safely (`marked` + `dompurify`).
- [ ] Credit checks gate the request before the stream opens.
