<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function createSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cart_token' => ['required', 'string'],
            'customer' => ['required', 'array'],
            'customer.email' => ['required', 'email'],
            'customer.name' => ['required', 'string'],
            'customer.address' => ['nullable', 'array'],
            'shipping_method' => ['nullable', 'string'],
        ]);

        $cart = Cart::where('token', $data['cart_token'])->first();
        if (! $cart) {
            return response()->json(['message' => 'Cart not found.'], 404);
        }

        $items = $cart->items ?: [];
        if (empty($items)) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        $order = DB::transaction(function () use ($cart, $items, $data) {
            $subtotal = 0;
            $lineItems = [];
            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                if (! $product) {
                    continue;
                }
                $qty = (int) ($item['quantity'] ?? 1);
                $subtotal += $product->price_cents * $qty;
                $lineItems[] = [
                    'product_id' => $product->id,
                    'title' => $product->title,
                    'price_cents' => $product->price_cents,
                    'quantity' => $qty,
                    'line_total_cents' => $product->price_cents * $qty,
                ];
            }

            return Order::create([
                'customer_id' => null,
                'number' => date('y').strtoupper(Str::random(6)),
                'email' => $data['customer']['email'],
                'phone' => $data['customer']['phone'] ?? null,
                'status' => 'pending',
                'payment_status' => 'pending',
                'fulfillment_status' => 'unfulfilled',
                'subtotal_cents' => $subtotal,
                'shipping_cents' => 0,
                'tax_cents' => 0,
                'discount_cents' => 0,
                'total_cents' => $subtotal,
                'currency' => $cart->currency,
                'shipping_address' => $data['customer']['address'] ?? null,
                'billing_address' => $data['customer']['address'] ?? null,
                'line_items' => $lineItems,
                'metadata' => ['cart_token' => $cart->token],
            ]);
        });

        $stripeSecret = config('services.stripe.secret');
        $checkoutUrl = $stripeSecret
            ? $this->stripeCheckoutUrl($order, $stripeSecret)
            : url("/api/storefront/orders/{$order->id}/mock-pay");

        return response()->json([
            'checkout_url' => $checkoutUrl,
            'order_id' => $order->id,
        ]);
    }

    public function mockPay(string $orderId): JsonResponse
    {
        // Demo-only: when no Stripe key is configured, mark the order paid directly.
        $handler = app(\App\Application\Stripe\MarkOrderPaidHandler::class);
        $store = \App\Models\Store::query()->whereHas('orders', fn ($q) => $q->where('id', $orderId))->first();
        if ($store) {
            \App\Support\StoreContext::set($store);
        }

        $order = $handler($orderId, 'mock_pi_'.\Illuminate\Support\Str::random(10));
        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        return response()->json(['ok' => true, 'order_id' => $order->id, 'status' => $order->status->value]);
    }

    private function stripeCheckoutUrl($order, string $secret): string
    {
        $stripe = new \Stripe\StripeClient($secret);
        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'success_url' => url("/checkout/success?order={$order->id}"),
            'cancel_url' => url('/cart'),
            'metadata' => [
                'order_id' => $order->id,
                'store_id' => $order->store_id,
            ],
            'line_items' => collect($order->line_items)->map(fn ($i) => [
                'price_data' => [
                    'currency' => strtolower($order->currency),
                    'product_data' => ['name' => $i['title']],
                    'unit_amount' => $i['price_cents'],
                ],
                'quantity' => $i['quantity'],
            ])->all(),
            'customer_email' => $order->email,
        ]);

        return $session->url;
    }
}
