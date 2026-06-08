<?php

namespace App\Domain\Ai;

interface AiClient
{
    /**
     * Stream a Claude messages call. Yields associative arrays:
     *   ['type' => 'text',  'text' => '...']
     *   ['type' => 'usage', 'input_tokens' => int, 'output_tokens' => int]
     *   ['type' => 'done']
     *   ['type' => 'error', 'message' => '...']
     */
    public function streamMessages(array $messages, ?string $system = null, int $maxTokens = 2048): \Generator;
}
