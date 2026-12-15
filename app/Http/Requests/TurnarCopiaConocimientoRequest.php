<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TurnarCopiaConocimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->activo ?? true)
            && $user->hasRole('admin')
            && $user->can('documents.turn');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'id')->where('activo', true)],
            'responsable_id' => ['required', 'integer', 'exists:users,id'],
            'instrucciones' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $responsable = User::query()
                ->with('titularComoResponsable')
                ->find($this->integer('responsable_id'));

            if ($responsable === null) {
                return;
            }

            if (! $responsable->activo || ! $responsable->esTitular()) {
                $validator->errors()->add(
                    'responsable_id',
                    'El responsable destino debe ser un titular activo.',
                );
            }

            $areaId = $this->input('area_id')
                ?? $responsable->area_id
                ?? $responsable->titularComoResponsable?->area_id;

            if ($areaId === null) {
                $validator->errors()->add(
                    'area_id',
                    'Seleccione el área destino o asigne un área al titular.',
                );

                return;
            }

            if (! Area::query()->whereKey($areaId)->where('activo', true)->exists()) {
                $validator->errors()->add(
                    'area_id',
                    'El área destino no está activa.',
                );
            }
        });
    }
}
