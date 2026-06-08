<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function show(string $handle): JsonResponse
    {
        $product = Product::query()
            ->where('handle', $handle)
            ->where('status', 'active')
            ->with(['images', 'variants', 'options'])
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return response()->json(['data' => [
            'id' => $product->id,
            'title' => $product->title,
            'handle' => $product->handle,
            'description' => $product->description,
            'price_cents' => $product->price_cents,
            'images' => $product->images->map(fn ($i) => ['url' => $i->url, 'alt_text' => $i->alt_text])->all(),
            'variants' => $product->variants,
            'inventory_quantity' => $product->inventory_quantity,
        ]]);
    }
}
