<?php

namespace App\Http\Middleware;

use App\Models\AiGeneration;
use App\Models\Plan;
use Closure;
use Illuminate\Http\Request;

class CheckAiCredits
{
    public function handle(Request $request, Closure $next)
    {
        $store = app()->bound('current.store') ? app('current.store') : null;
        if (! $store) {
            return $next($request);
        }

        $plan = Plan::query()->where('code', $store->plan_code)->first();
        if (! $plan) {
            return $next($request);
        }

        $used = AiGeneration::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('output_tokens');

        if ($used >= $plan->ai_credits) {
            return response()->json([
                'message' => 'AI credit limit reached for the current billing period.',
            ], 402);
        }

        return $next($request);
    }
}
