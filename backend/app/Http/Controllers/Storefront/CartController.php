<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $cart = Cart::where('token', $token)->first();
        if (! $cart) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => $this->view($cart)]);
    }

    public function store(Request $request): JsonResponse
    {
        $cart = Cart::create([
            'token' => Str::uuid()->toString(),
            'items' => [],
            'totals' => ['subtotal_cents' => 0, 'total_cents' => 0],
            'currency' => app('current.store')->currency,
            'expires_at' => now()->addDays(7),
        ]);

        return response()->json(['data' => $this->view($cart)]);
    }

    public function addItem(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = Cart::where('token', $token)->firstOrFail();
        $product = Product::findOrFail($data['product_id']);
        $qty = $data['quantity'] ?? 1;

        $items = $cart->items ?: [];
        $found = false;
        foreach ($items as &$i) {
            if ($i['product_id'] === $product->id) {
                $i['quantity'] += $qty;
                $found = true;
                break;
            }
        }
        if (! $found) {
            $items[] = ['product_id' => $product->id, 'title' => $product->title, 'price_cents' => $product->price_cents, 'quantity' => $qty];
        }

        $cart->update(['items' => $items, 'totals' => $this->totals($items)]);

        return response()->json(['data' => $this->view($cart->fresh())]);
    }

    public function updateItem(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart = Cart::where('token', $token)->firstOrFail();
        $items = collect($cart->items ?: [])
            ->filter(fn ($i) => ! ($i['product_id'] === $data['product_id'] && $data['quantity'] === 0))
            ->map(fn ($i) => $i['product_id'] === $data['product_id'] ? array_merge($i, ['quantity' => $data['quantity']]) : $i)
            ->values()
            ->all();

        $cart->update(['items' => $items, 'totals' => $this->totals($items)]);

        return response()->json(['data' => $this->view($cart->fresh())]);
    }

    private function totals(array $items): array
    {
        $sub = 0;
        foreach ($items as $i) {
            $sub += $i['price_cents'] * $i['quantity'];
        }

        return ['subtotal_cents' => $sub, 'total_cents' => $sub];
    }

    private function view(Cart $cart): array
    {
        return [
            'token' => $cart->token,
            'items' => $cart->items ?: [],
            'totals' => $cart->totals,
            'currency' => $cart->currency,
        ];
    }
}
