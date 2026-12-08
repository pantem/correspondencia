<?php

namespace App\Http\Requests;

use App\Enums\RecepcionCopia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCopiaConocimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('documents.upload') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'folio' => ['required', 'string', 'max:30', Rule::unique('copias_conocimiento', 'folio')],
            'procedencia' => ['required', 'string', 'exists:procedencias,nombre'],
            'recepcion_por' => ['required', Rule::enum(RecepcionCopia::class)],
            'fecha' => ['required', 'date'],
            'dependencia' => ['required', 'string', 'max:255'],
            'remitente' => ['required', 'string', 'max:255'],
            'cargo' => ['required', 'string', 'max:255'],
            'numero_oficio' => ['nullable', 'string', 'max:100'],
            'asunto' => ['required', 'string', 'max:500'],
            'codigo_vivienda' => ['nullable', 'string', 'max:100'],
            'resumen' => ['nullable', 'string', 'max:500'],
            'documento' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }
}
