<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRazonSocialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalogs.fields') ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'string', 'max:255', Rule::unique('razones_sociales')->ignore($this->route('razonSocial'))],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
