<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sources' => ['sometimes', 'array'],
            'sources.*' => ['string', 'exists:sources,key'],

            'categories' => ['sometimes', 'array'],
            'categories.*' => ['string', 'exists:categories,slug'],

            'authors' => ['sometimes', 'array'],
            'authors.*' => ['integer', 'exists:authors,id'],
        ];
    }
}
