<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use HasUuids, BelongsToStore;

    protected $table = 'media';

    protected $fillable = [
        'store_id', 'filename', 'mime', 'size_bytes', 'url',
        'width', 'height', 'alt_text',
    ];

    protected $casts = [
        'size_bytes' => 'int',
        'width' => 'int',
        'height' => 'int',
    ];
}
