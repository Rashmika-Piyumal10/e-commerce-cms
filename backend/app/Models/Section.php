<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = ['store_id', 'page_id', 'type', 'position', 'settings', 'blocks'];

    protected $casts = [
        'position' => 'int',
        'settings' => 'array',
        'blocks' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
