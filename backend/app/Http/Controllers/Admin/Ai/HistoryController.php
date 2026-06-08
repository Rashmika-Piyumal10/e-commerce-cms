<?php

namespace App\Http\Controllers\Admin\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $q = AiGeneration::query()->orderByDesc('created_at');
        if ($kind = $request->query('kind')) {
            $q->where('kind', $kind);
        }

        return response()->json(
            $q->paginate((int) $request->query('per_page', 25))
        );
    }

    public function cancel(AiGeneration $generation): JsonResponse
    {
        if ($generation->status->value === 'running') {
            $generation->update(['status' => 'cancelled']);
        }

        return response()->json(['ok' => true, 'status' => $generation->status->value]);
    }
}
