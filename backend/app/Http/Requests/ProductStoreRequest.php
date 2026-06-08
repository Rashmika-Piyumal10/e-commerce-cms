<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Product::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['nullable', 'string'],
            'handle' => ['nullable', 'string', 'regex:/^[a-z0-9-]+$/'],
            'vendor' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:draft,active,archived'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'compare_at_price_cents' => ['nullable', 'integer', 'min:0'],
            'cost_cents' => ['nullable', 'integer', 'min:0'],
            'sku' => ['nullable', 'string', 'max:80'],
            'barcode' => ['nullable', 'string', 'max:80'],
            'inventory_quantity' => ['nullable', 'integer'],
            'weight_grams' => ['nullable', 'integer', 'min:0'],
            'requires_shipping' => ['nullable', 'boolean'],
            'taxable' => ['nullable', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:320'],

            'images' => ['nullable', 'array'],
            'images.*.url' => ['required_with:images', 'url', 'max:1000'],
            'images.*.alt_text' => ['nullable', 'string', 'max:200'],

            'options' => ['nullable', 'array'],
            'options.*.name' => ['required_with:options', 'string', 'max:80'],
            'options.*.values' => ['required_with:options', 'array'],

            'variants' => ['nullable', 'array'],
            'variants.*.price_cents' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.sku' => ['nullable', 'string', 'max:80'],
            'variants.*.inventory_quantity' => ['nullable', 'integer'],
            'variants.*.option1' => ['nullable', 'string'],
            'variants.*.option2' => ['nullable', 'string'],
            'variants.*.option3' => ['nullable', 'string'],

            'collection_ids' => ['nullable', 'array'],
            'collection_ids.*' => ['uuid', 'exists:collections,id'],
        ];
    }
}
