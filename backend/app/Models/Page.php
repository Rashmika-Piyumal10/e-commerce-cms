<?php

namespace App\Models;

use App\Domain\Storefront\PageStatus;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasUuids, SoftDeletes, BelongsToStore;

    protected $fillable = [
        'store_id', 'slug', 'title', 'seo_title', 'seo_description',
        'status', 'published_at', 'is_home',
    ];

    protected $casts = [
        'status' => PageStatus::class,
        'published_at' => 'datetime',
        'is_home' => 'bool',
    ];

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }
}
