<?php

namespace App\Application\Catalog;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class UpdateProductHandler
{
    public function __invoke(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $images = $data['images'] ?? null;
            $options = $data['options'] ?? null;
            $variants = $data['variants'] ?? null;
            $collectionIds = $data['collection_ids'] ?? null;
            unset($data['images'], $data['options'], $data['variants'], $data['collection_ids']);

            $product->update($data);

            if ($images !== null) {
                $product->images()->delete();
                foreach ($images as $i => $img) {
                    $product->images()->create([
                        'url' => $img['url'],
                        'alt_text' => $img['alt_text'] ?? null,
                        'position' => $img['position'] ?? $i,
                    ]);
                }
            }

            if ($options !== null) {
                $product->options()->delete();
                foreach ($options as $i => $opt) {
                    $product->options()->create([
                        'name' => $opt['name'],
                        'position' => $opt['position'] ?? $i,
                        'values' => $opt['values'],
                    ]);
                }
            }

            if ($variants !== null) {
                $product->variants()->delete();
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
            }

            if ($collectionIds !== null) {
                $sync = [];
                foreach ($collectionIds as $i => $cid) {
                    $sync[$cid] = ['store_id' => $product->store_id, 'position' => $i];
                }
                $product->collections()->sync($sync);
            }

            return $product->fresh(['images', 'options', 'variants', 'collections']);
        });
    }
}
