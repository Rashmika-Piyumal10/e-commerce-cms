<?php

namespace App\Http\Controllers\Admin\Ai;

use App\Domain\Ai\AiClient;
use App\Domain\Ai\Prompts\PromptRegistry;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamController extends Controller
{
    public function __invoke(AiGeneration $generation, AiClient $client): StreamedResponse
    {
        $cls = PromptRegistry::classFor($generation->kind);
        $system = $cls::system();
        $user = $cls::user($generation->prompt_input);

        return new StreamedResponse(function () use ($generation, $client, $system, $user) {
            @ob_implicit_flush(true);
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            ignore_user_abort(false);

            $output = '';
            $inputTokens = 0;
            $outputTokens = 0;
            $errored = false;

            try {
                foreach ($client->streamMessages([['role' => 'user', 'content' => $user]], $system) as $event) {
                    if (connection_aborted()) {
                        $generation->update(['status' => 'cancelled', 'output' => $output]);

                        return;
                    }

                    $generation->refresh();
                    if ($generation->status->value === 'cancelled') {
                        return;
                    }

                    echo "event: chunk\n";
                    echo 'data: '.json_encode($event)."\n\n";
                    flush();

                    if ($event['type'] === 'text') {
                        $output .= $event['text'];
                    } elseif ($event['type'] === 'usage') {
                        $inputTokens = $event['input_tokens'];
                        $outputTokens = $event['output_tokens'];
                    } elseif ($event['type'] === 'error') {
                        $errored = true;
                        $generation->update(['status' => 'failed', 'error' => $event['message'], 'output' => $output]);

                        return;
                    } elseif ($event['type'] === 'done') {
                        break;
                    }
                }

                if (! $errored) {
                    $generation->update([
                        'status' => 'completed',
                        'output' => $output,
                        'input_tokens' => $inputTokens,
                        'output_tokens' => $outputTokens,
                    ]);
                    echo "event: done\ndata: ".json_encode(['ok' => true])."\n\n";
                    flush();
                }
            } catch (\Throwable $e) {
                $generation->update(['status' => 'failed', 'error' => $e->getMessage(), 'output' => $output]);
                echo "event: error\ndata: ".json_encode(['message' => $e->getMessage()])."\n\n";
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }
}
