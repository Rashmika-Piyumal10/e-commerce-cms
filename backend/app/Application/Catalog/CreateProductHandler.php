<?php

namespace App\Application\Catalog;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProductHandler
{
    public function __invoke(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $images = $data['images'] ?? [];
            $options = $data['options'] ?? [];
            $variants = $data['variants'] ?? [];
            $collectionIds = $data['collection_ids'] ?? [];
            unset($data['images'], $data['options'], $data['variants'], $data['collection_ids']);

            if (empty($data['handle'])) {
                $data['handle'] = $this->uniqueHandle($data['title']);
            }
            if (empty($data['status'])) {
                $data['status'] = 'draft';
            }

            $product = Product::create($data);

            foreach ($images as $i => $img) {
                $product->images()->create([
                    'url' => $img['url'],
                    'alt_text' => $img['alt_text'] ?? null,
                    'position' => $img['position'] ?? $i,
                ]);
            }

            foreach ($options as $i => $opt) {
                $product->options()->create([
                    'name' => $opt['name'],
                    'position' => $opt['position'] ?? $i,
                    'values' => $opt['values'],
                ]);
            }

            foreach ($variants as $i => $v) {
                $product->variants()->create([
                    'sku' => $v['sku'] ?? null,
                    'price_cents' => $v['price_cents'],
                    'compare_at_price_cents' => $v['compare_at_price_cents'] ?? null,
                    'inventory_quantity' => $v['inventory_quantity'] ?? 0,
                    'option1' => $v['option1'] ?? null,
                    'option2' => $v['option2'] ?? null,
                    'option3' => $v['option3'] ?? null,
                    'position' => $v['position'] ?? $i,
                ]);
            }

            if (! empty($collectionIds)) {
                $sync = [];
                foreach ($collectionIds as $i => $cid) {
                    $sync[$cid] = ['store_id' => $product->store_id, 'position' => $i];
                }
                $product->collections()->sync($sync);
            }

            return $product->fresh(['images', 'options', 'variants', 'collections']);
        });
    }

    private function uniqueHandle(string $title): string
    {
        $base = Str::slug($title);
        $handle = $base;
        $i = 1;
        while (Product::where('handle', $handle)->exists()) {
            $handle = $base.'-'.($i++);
        }

        return $handle;
    }
}
