<?php

namespace App\Models;

use App\Domain\Catalog\ProductStatus;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasUuids, SoftDeletes, BelongsToStore;

    protected $fillable = [
        'store_id', 'title', 'handle', 'description', 'vendor', 'status',
        'price_cents', 'compare_at_price_cents', 'cost_cents', 'sku', 'barcode',
        'inventory_quantity', 'weight_grams', 'requires_shipping', 'taxable',
        'seo_title', 'seo_description', 'ai_generated_at', 'published_at',
    ];

    protected $casts = [
        'price_cents' => 'int',
        'compare_at_price_cents' => 'int',
        'cost_cents' => 'int',
        'inventory_quantity' => 'int',
        'weight_grams' => 'int',
        'requires_shipping' => 'bool',
        'taxable' => 'bool',
        'status' => ProductStatus::class,
        'ai_generated_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_product')
            ->withPivot('position', 'store_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', ProductStatus::Active->value);
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(function ($w) use ($term) {
            $w->where('title', 'like', "%{$term}%")
              ->orWhere('handle', 'like', "%{$term}%")
              ->orWhere('sku', 'like', "%{$term}%");
        });
    }
}
