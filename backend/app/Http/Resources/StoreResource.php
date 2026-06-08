<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'custom_domain' => $this->custom_domain,
            'plan_code' => $this->plan_code,
            'currency' => $this->currency,
            'country' => $this->country,
            'active' => (bool) $this->active,
            'role' => $this->whenPivotLoaded('store_user', fn () => $this->pivot->role),
        ];
    }
}
