<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'filename' => $this->filename,
            'mime' => $this->mime,
            'size_bytes' => $this->size_bytes,
            'url' => $this->url,
            'width' => $this->width,
            'height' => $this->height,
            'alt_text' => $this->alt_text,
            'created_at' => $this->created_at,
        ];
    }
}
