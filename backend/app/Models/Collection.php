<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Collection extends Model
{
    use HasUuids, SoftDeletes, BelongsToStore;

    protected $fillable = [
        'store_id', 'title', 'handle', 'description', 'image_url',
        'sort_order', 'status', 'seo_title', 'seo_description',
    ];

    protected $casts = [
        'sort_order' => 'int',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'collection_product')
            ->withPivot('position', 'store_id')
            ->orderBy('collection_product.position');
    }
}
