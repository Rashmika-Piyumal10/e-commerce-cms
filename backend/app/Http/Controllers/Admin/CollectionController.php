<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollectionStoreRequest;
use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $query = Collection::query()->withCount('products');
        if ($q = $request->query('q')) {
            $query->where('title', 'like', "%{$q}%");
        }

        return CollectionResource::collection(
            $query->orderBy('sort_order')->orderByDesc('created_at')
                ->paginate((int) $request->query('per_page', 25))
        );
    }

    public function store(CollectionStoreRequest $request): JsonResponse
    {
        $data = $request->validated();
        if (empty($data['handle'])) {
            $data['handle'] = $this->uniqueHandle($data['title']);
        }
        $collection = Collection::create($data);

        return (new CollectionResource($collection))->response()->setStatusCode(201);
    }

    public function show(Collection $collection): CollectionResource
    {
        $this->authorize('view', $collection);

        return new CollectionResource($collection->load('products.images'));
    }

    public function update(CollectionStoreRequest $request, Collection $collection): CollectionResource
    {
        $this->authorize('update', $collection);
        $collection->update($request->validated());

        return new CollectionResource($collection);
    }

    public function destroy(Collection $collection): JsonResponse
    {
        $this->authorize('delete', $collection);
        $collection->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function attachProducts(Request $request, Collection $collection): JsonResponse
    {
        $this->authorize('update', $collection);
        $data = $request->validate([
            'product_ids' => ['required', 'array'],
            'product_ids.*' => ['uuid', 'exists:products,id'],
        ]);

        $sync = [];
        foreach ($data['product_ids'] as $i => $id) {
            $sync[$id] = ['store_id' => $collection->store_id, 'position' => $i];
        }
        $collection->products()->syncWithoutDetaching($sync);

        return response()->json(['attached' => count($sync)]);
    }

    public function detachProducts(Request $request, Collection $collection): JsonResponse
    {
        $this->authorize('update', $collection);
        $data = $request->validate([
            'product_ids' => ['required', 'array'],
            'product_ids.*' => ['uuid'],
        ]);
        $collection->products()->detach($data['product_ids']);

        return response()->json(['detached' => count($data['product_ids'])]);
    }

    public function reorderProducts(Request $request, Collection $collection): JsonResponse
    {
        $this->authorize('update', $collection);
        $data = $request->validate([
            'product_ids' => ['required', 'array'],
            'product_ids.*' => ['uuid'],
        ]);

        DB::transaction(function () use ($collection, $data) {
            foreach ($data['product_ids'] as $i => $pid) {
                DB::table('collection_product')
                    ->where('collection_id', $collection->id)
                    ->where('product_id', $pid)
                    ->update(['position' => $i]);
            }
        });

        return response()->json(['ok' => true]);
    }

    private function uniqueHandle(string $title): string
    {
        $base = Str::slug($title);
        $handle = $base;
        $i = 1;
        while (Collection::where('handle', $handle)->exists()) {
            $handle = $base.'-'.($i++);
        }

        return $handle;
    }
}
