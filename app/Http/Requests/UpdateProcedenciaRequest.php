<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProcedenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalogs.fields') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('procedencias')->ignore($this->route('procedencia')),
            ],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
