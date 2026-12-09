<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarAsistentesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('admin.catalogs') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $titular = $this->route('titular');

        $reglaUsuario = [
            'integer',
            'distinct',
            Rule::exists('users', 'id')
                ->where('activo', true)
                ->whereNull('area_id'),
        ];

        if ($titular?->user_id) {
            $reglaUsuario[] = Rule::notIn([$titular->user_id]);
        }

        return [
            'user_ids' => ['present', 'array'],
            'user_ids.*' => $reglaUsuario,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_ids.*.exists' => 'El usuario seleccionado no existe, está inactivo o tiene un área asignada.',
            'user_ids.*.not_in' => 'El usuario titular no puede ser su propio asistente.',
        ];
    }
}
