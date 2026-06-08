<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasUuids, BelongsToStore;

    protected $fillable = ['store_id', 'product_id', 'url', 'alt_text', 'position'];

    protected $casts = ['position' => 'int'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
