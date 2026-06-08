<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:120'],
            'store_name' => ['required', 'string', 'max:120'],
            'store_slug' => ['required', 'string', 'regex:/^[a-z0-9-]{3,40}$/', 'unique:stores,slug'],
        ];
    }

    public function messages(): array
    {
        return [
            'store_slug.regex' => 'Store slug must be 3–40 chars, lowercase letters / digits / hyphens.',
        ];
    }
}
