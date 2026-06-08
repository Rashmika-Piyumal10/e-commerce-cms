<?php

namespace App\Http\Controllers\Admin;

use App\Application\Catalog\CreateProductHandler;
use App\Application\Catalog\UpdateProductHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()->with(['images']);

        if ($q = $request->query('q')) {
            $query->search($q);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($collectionId = $request->query('collection_id')) {
            $query->whereHas('collections', fn ($c) => $c->where('collections.id', $collectionId));
        }

        return ProductResource::collection(
            $query->orderByDesc('created_at')->paginate((int) $request->query('per_page', 25))
        );
    }

    public function store(ProductStoreRequest $request, CreateProductHandler $handler): JsonResponse
    {
        $product = $handler($request->validated());

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        $this->authorize('view', $product);

        return new ProductResource($product->load(['images', 'options', 'variants', 'collections']));
    }

    public function update(ProductUpdateRequest $request, Product $product, UpdateProductHandler $handler): ProductResource
    {
        $product = $handler($product, $request->validated());

        return new ProductResource($product);
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $product->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function duplicate(Product $product, CreateProductHandler $handler): JsonResponse
    {
        $this->authorize('create', Product::class);

        $product->load(['images', 'options', 'variants']);

        $clone = $handler([
            'title' => $product->title.' (copy)',
            'description' => $product->description,
            'vendor' => $product->vendor,
            'status' => 'draft',
            'price_cents' => $product->price_cents,
            'compare_at_price_cents' => $product->compare_at_price_cents,
            'cost_cents' => $product->cost_cents,
            'inventory_quantity' => 0,
            'requires_shipping' => $product->requires_shipping,
            'taxable' => $product->taxable,
            'images' => $product->images->map(fn ($i) => ['url' => $i->url, 'alt_text' => $i->alt_text])->all(),
            'options' => $product->options->map(fn ($o) => ['name' => $o->name, 'values' => $o->values])->all(),
            'variants' => $product->variants->map(fn ($v) => [
                'sku' => null,
                'price_cents' => $v->price_cents,
                'inventory_quantity' => 0,
                'option1' => $v->option1,
                'option2' => $v->option2,
                'option3' => $v->option3,
            ])->all(),
        ]);

        return (new ProductResource($clone))->response()->setStatusCode(201);
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['uuid'],
            'action' => ['required', 'in:publish,unpublish,delete,archive'],
        ]);

        $count = DB::transaction(function () use ($data) {
            $products = Product::query()->whereIn('id', $data['ids'])->get();
            foreach ($products as $p) {
                match ($data['action']) {
                    'publish' => $p->update(['status' => 'active', 'published_at' => now()]),
                    'unpublish' => $p->update(['status' => 'draft']),
                    'archive' => $p->update(['status' => 'archived']),
                    'delete' => $p->delete(),
                };
            }

            return $products->count();
        });

        return response()->json(['updated' => $count]);
    }
}
