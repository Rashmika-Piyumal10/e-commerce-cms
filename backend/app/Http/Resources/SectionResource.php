<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'page_id' => $this->page_id,
            'type' => $this->type,
            'position' => $this->position,
            'settings' => $this->settings ?: (object) [],
            'blocks' => $this->blocks ?: [],
        ];
    }
}
