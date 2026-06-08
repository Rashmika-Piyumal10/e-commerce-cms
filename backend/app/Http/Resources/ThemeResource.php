<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ThemeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tokens' => $this->tokens ?: (object) [],
            'layout' => $this->layout ?: (object) [],
            'published' => (bool) $this->published,
            'updated_at' => $this->updated_at,
        ];
    }
}
