<?php

namespace App\Application\Storefront;

use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;

class HydratePageHandler
{
    public function __invoke(Page $page): array
    {
        $page->load('sections');

        $productIds = [];
        $collectionIds = [];

        foreach ($page->sections as $section) {
            $settings = $section->settings ?: [];
            if ($section->type === 'product_grid' && ! empty($settings['product_ids'])) {
                $productIds = array_merge($productIds, $settings['product_ids']);
            }
            if ($section->type === 'featured_collection' && ! empty($settings['collection_id'])) {
                $collectionIds[] = $settings['collection_id'];
            }
        }

        $products = Product::query()
            ->whereIn('id', array_unique($productIds))
            ->with('images')
            ->get()->keyBy('id');

        $collections = Collection::query()
            ->whereIn('id', array_unique($collectionIds))
            ->with(['products' => fn ($q) => $q->limit(24)->with('images')])
            ->get()->keyBy('id');

        return [
            'id' => $page->id,
            'slug' => $page->slug,
            'title' => $page->title,
            'seo_title' => $page->seo_title,
            'seo_description' => $page->seo_description,
            'is_home' => (bool) $page->is_home,
            'sections' => $page->sections->map(fn ($s) => $this->hydrateSection($s, $products, $collections))->all(),
        ];
    }

    private function hydrateSection($section, $productsById, $collectionsById): array
    {
        $context = [];
        $settings = $section->settings ?: [];

        if ($section->type === 'product_grid' && ! empty($settings['product_ids'])) {
            $context['products'] = collect($settings['product_ids'])
                ->map(fn ($id) => $productsById->get($id))
                ->filter()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'handle' => $p->handle,
                    'price_cents' => $p->price_cents,
                    'image' => $p->images->first()?->url,
                ])->values()->all();
        }

        if ($section->type === 'featured_collection' && ! empty($settings['collection_id'])) {
            $coll = $collectionsById->get($settings['collection_id']);
            if ($coll) {
                $limit = (int) ($settings['limit'] ?? 8);
                $context['collection'] = [
                    'id' => $coll->id,
                    'title' => $coll->title,
                    'handle' => $coll->handle,
                ];
                $context['products'] = $coll->products->take($limit)->map(fn ($p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'handle' => $p->handle,
                    'price_cents' => $p->price_cents,
                    'image' => $p->images->first()?->url,
                ])->all();
            }
        }

        return [
            'id' => $section->id,
            'type' => $section->type,
            'position' => $section->position,
            'settings' => $section->settings ?: (object) [],
            'blocks' => $section->blocks ?: [],
            'context' => $context,
        ];
    }
}
