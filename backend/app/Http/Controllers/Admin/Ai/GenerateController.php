<?php

namespace App\Http\Controllers\Admin\Ai;

use App\Domain\Ai\Prompts\PromptRegistry;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GenerateController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'string'],
            'target_type' => ['nullable', 'string'],
            'target_id' => ['nullable', 'uuid'],
            'input' => ['required', 'array'],
        ]);

        if (! PromptRegistry::exists($data['kind'])) {
            return response()->json(['message' => 'Unknown prompt kind.', 'errors' => ['kind' => ['Unknown kind']]], 422);
        }

        $gen = AiGeneration::create([
            'user_id' => $request->user()->id,
            'kind' => $data['kind'],
            'status' => 'running',
            'target_type' => $data['target_type'] ?? null,
            'target_id' => $data['target_id'] ?? null,
            'prompt_input' => $data['input'],
        ]);

        return response()->json([
            'generation_id' => $gen->id,
            'stream_url' => url("/api/admin/ai/stream/{$gen->id}"),
        ], 201);
    }
}
