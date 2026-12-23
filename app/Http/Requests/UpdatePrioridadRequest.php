<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePrioridadRequest extends FormRequest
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
            'nombre' => ['sometimes', 'string', 'max:255', Rule::unique('prioridades')->ignore($this->route('prioridad'))],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
