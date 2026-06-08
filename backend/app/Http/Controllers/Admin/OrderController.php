<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $q = Order::query();
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
        }

        return response()->json($q->orderByDesc('created_at')->paginate((int) $request->query('per_page', 25)));
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json(['data' => $order]);
    }

    public function fulfill(Order $order, Request $request): JsonResponse
    {
        $order->update([
            'status' => 'fulfilled',
            'fulfillment_status' => 'fulfilled',
            'metadata' => array_merge($order->metadata ?? [], [
                'tracking' => $request->input('tracking'),
                'fulfilled_at' => now()->toIso8601String(),
            ]),
        ]);

        return response()->json(['ok' => true, 'data' => $order->fresh()]);
    }

    public function refund(Order $order): JsonResponse
    {
        $secret = config('services.stripe.secret');
        if ($secret && $order->payment_intent_id) {
            try {
                $stripe = new \Stripe\StripeClient($secret);
                $stripe->refunds->create(['payment_intent' => $order->payment_intent_id]);
            } catch (\Throwable $e) {
                return response()->json(['message' => 'Stripe refund failed: '.$e->getMessage()], 502);
            }
        }
        $order->update(['status' => 'refunded', 'payment_status' => 'refunded']);

        return response()->json(['ok' => true, 'data' => $order->fresh()]);
    }
}
