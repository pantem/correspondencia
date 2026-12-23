<?php

namespace App\Http\Requests;

use App\Enums\CanalRecepcion;
use App\Enums\SentidoCorrespondencia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('documents.create') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sentido' => ['sometimes', Rule::enum(SentidoCorrespondencia::class)],
            'tipo_correspondencia' => ['nullable', 'string', 'exists:tipos_correspondencia,nombre'],
            'fecha_documento' => ['required', 'date'],
            'fecha_recepcion' => ['nullable', 'date', 'after_or_equal:fecha_documento'],
            'oficio_original' => ['nullable', 'string', 'max:100'],
            'folio_invi' => ['nullable', 'string', 'max:100'],
            'remitente' => ['nullable', 'string', 'max:255'],
            'dependencia' => ['nullable', 'string', 'max:255'],
            'cargo_remitente' => ['nullable', 'string', 'max:255'],
            'asunto' => ['required', 'string', 'max:500'],
            'resumen' => ['nullable', 'string', 'max:5000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'anexos' => ['nullable', 'string', 'max:2000'],
            'canal_recepcion' => ['nullable', Rule::enum(CanalRecepcion::class)],
            'prioridad' => ['nullable', 'string', 'exists:prioridades,nombre'],
            'plazo' => ['nullable', 'date'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'datos_extra' => ['nullable', 'array'],
        ];
    }
}
