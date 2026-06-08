<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductVariantResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'price_cents' => $this->price_cents,
            'price_formatted' => Money::format($this->price_cents),
            'compare_at_price_cents' => $this->compare_at_price_cents,
            'inventory_quantity' => $this->inventory_quantity,
            'option1' => $this->option1,
            'option2' => $this->option2,
            'option3' => $this->option3,
            'position' => $this->position,
        ];
    }
}
