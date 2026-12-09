<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTitularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin.catalogs') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'cargo_id' => ['required', 'integer', 'exists:cargos,id'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::unique('titulares', 'user_id'),
                Rule::exists('users', 'id')->where('activo', true),
            ],
            'desde' => ['required', 'date'],
            'hasta' => ['nullable', 'date', 'after:desde'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
