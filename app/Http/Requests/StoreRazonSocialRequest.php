<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRazonSocialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalogs.fields') ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255', Rule::unique('razones_sociales')],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
