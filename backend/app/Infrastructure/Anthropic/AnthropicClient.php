<?php

namespace App\Infrastructure\Anthropic;

use App\Domain\Ai\AiClient;

class AnthropicClient implements AiClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function streamMessages(array $messages, ?string $system = null, int $maxTokens = 2048): \Generator
    {
        $payload = [
            'model' => $this->model,
            'max_tokens' => $maxTokens,
            'stream' => true,
            'messages' => $messages,
        ];
        if ($system) {
            $payload['system'] = $system;
        }

        $ch = curl_init('https://api.anthropic.com/v1/messages');
        $buffer = '';

        $events = [];

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'x-api-key: '.$this->apiKey,
                'anthropic-version: 2023-06-01',
                'content-type: application/json',
                'accept: text/event-stream',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$buffer, &$events) {
                $buffer .= $chunk;
                while (($pos = strpos($buffer, "\n\n")) !== false) {
                    $rawEvent = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 2);
                    $events[] = $this->parseSseEvent($rawEvent);
                }

                return strlen($chunk);
            },
            CURLOPT_TIMEOUT => 0,
        ]);

        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        $running = null;

        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi, 0.05);
            while (! empty($events)) {
                $ev = array_shift($events);
                if ($ev) {
                    yield $ev;
                    if ($ev['type'] === 'done' || $ev['type'] === 'error') {
                        break 2;
                    }
                }
            }
        } while ($running > 0);

        // flush any remaining events
        while (! empty($events)) {
            $ev = array_shift($events);
            if ($ev) {
                yield $ev;
            }
        }

        curl_multi_remove_handle($multi, $ch);
        curl_multi_close($multi);
        curl_close($ch);
    }

    private function parseSseEvent(string $raw): ?array
    {
        $data = null;
        foreach (preg_split('/\r?\n/', $raw) as $line) {
            if (str_starts_with($line, 'data: ')) {
                $data = substr($line, 6);
            }
        }
        if (! $data) {
            return null;
        }

        $json = json_decode($data, true);
        if (! is_array($json)) {
            return null;
        }

        $t = $json['type'] ?? '';

        return match ($t) {
            'content_block_delta' => [
                'type' => 'text',
                'text' => $json['delta']['text'] ?? '',
            ],
            'message_delta' => isset($json['usage'])
                ? ['type' => 'usage',
                    'input_tokens' => $json['usage']['input_tokens'] ?? 0,
                    'output_tokens' => $json['usage']['output_tokens'] ?? 0]
                : null,
            'message_stop' => ['type' => 'done'],
            'error' => ['type' => 'error', 'message' => $json['error']['message'] ?? 'Anthropic error'],
            default => null,
        };
    }
}
