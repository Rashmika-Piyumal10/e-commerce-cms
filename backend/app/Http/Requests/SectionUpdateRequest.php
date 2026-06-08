<?php

namespace App\Http\Requests;

use App\Domain\Storefront\SectionTypes;
use Illuminate\Foundation\Http\FormRequest;

class SectionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $section = $this->route('section');
        $type = $section?->type;

        $rules = [
            'settings' => ['sometimes', 'array'],
            'blocks' => ['sometimes', 'array'],
        ];

        if ($type && SectionTypes::allowsBlocks($type)) {
            $rules['blocks'][] = 'max:'.SectionTypes::maxBlocks($type);
        } elseif ($type) {
            $rules['blocks'] = ['sometimes', 'array', 'size:0'];
        }

        return $rules;
    }
}
