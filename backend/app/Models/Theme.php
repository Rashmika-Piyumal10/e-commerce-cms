<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = ['store_id', 'name', 'tokens', 'layout', 'published'];

    protected $casts = [
        'tokens' => 'array',
        'layout' => 'array',
        'published' => 'bool',
    ];
}
