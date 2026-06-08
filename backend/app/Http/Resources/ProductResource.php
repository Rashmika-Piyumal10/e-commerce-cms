<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'handle' => $this->handle,
            'description' => $this->description,
            'vendor' => $this->vendor,
            'status' => $this->status?->value ?? $this->status,
            'price_cents' => $this->price_cents,
            'price_formatted' => Money::format($this->price_cents),
            'compare_at_price_cents' => $this->compare_at_price_cents,
            'cost_cents' => $this->cost_cents,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'inventory_quantity' => $this->inventory_quantity,
            'weight_grams' => $this->weight_grams,
            'requires_shipping' => (bool) $this->requires_shipping,
            'taxable' => (bool) $this->taxable,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'ai_generated_at' => $this->ai_generated_at,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'options' => ProductOptionResource::collection($this->whenLoaded('options')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
            'collections' => $this->whenLoaded('collections', fn () => $this->collections->map(fn ($c) => [
                'id' => $c->id, 'title' => $c->title, 'handle' => $c->handle,
            ])),
        ];
    }
}
