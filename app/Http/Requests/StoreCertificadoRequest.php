<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCertificadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin.certificates') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'dias_vigencia' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'pin_activacion' => ['nullable', 'string', 'min:6', 'max:64'],
        ];
    }
}
