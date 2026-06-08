<?php

namespace App\Http\Requests;

class ProductUpdateRequest extends ProductStoreRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product && ($this->user()?->can('update', $product) ?? false);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        foreach ($rules as $field => $r) {
            if (in_array('required', (array) $r, true)) {
                $rules[$field] = array_filter($r, fn ($v) => $v !== 'required');
                $rules[$field][] = 'sometimes';
            }
        }

        return $rules;
    }
}
