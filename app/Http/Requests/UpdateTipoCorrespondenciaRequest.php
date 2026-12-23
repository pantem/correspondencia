<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTipoCorrespondenciaRequest extends FormRequest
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
            'nombre' => ['sometimes', 'string', 'max:255', Rule::unique('tipos_correspondencia')->ignore($this->route('tipo'))],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
