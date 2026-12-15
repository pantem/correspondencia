<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActivarCertificadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pin_activacion' => ['required', 'string', 'min:4', 'max:64'],
            'pin_firma' => ['required', 'string', 'min:6', 'max:64', 'confirmed'],
        ];
    }
}
