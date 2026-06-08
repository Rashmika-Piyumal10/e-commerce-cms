<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: null,
            'phone' => $this->phone,
            'accepts_marketing' => (bool) $this->accepts_marketing,
            'orders_count' => (int) $this->orders_count,
            'total_spent_cents' => (int) $this->total_spent_cents,
            'total_spent_formatted' => Money::format((int) $this->total_spent_cents),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->map(fn ($a) => [
                'id' => $a->id,
                'line1' => $a->line1,
                'line2' => $a->line2,
                'city' => $a->city,
                'region' => $a->region,
                'country' => $a->country,
                'postal_code' => $a->postal_code,
                'is_default' => (bool) $a->is_default,
            ])->all()),
            'recent_orders' => $this->whenLoaded('orders', fn () => $this->orders->map(fn ($o) => [
                'id' => $o->id,
                'number' => $o->number,
                'status' => $o->status?->value ?? $o->status,
                'total_cents' => (int) $o->total_cents,
                'total_formatted' => Money::format((int) $o->total_cents),
                'created_at' => $o->created_at,
            ])->all()),
        ];
    }
}
