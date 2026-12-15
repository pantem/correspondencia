<?php

namespace App\Http\Requests;

use App\Enums\TipoAsignacion;
use App\Models\CopiaConocimiento;
use App\Models\Turno;
use App\Services\JerarquiaAreas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('turns.update') ?? false;
    }

    /**
     * Corrección del destinatario de un turno pendiente sin recapturar los
     * datos generales del documento (RF-39).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'area_destino_id' => ['sometimes', 'integer', Rule::exists('areas', 'id')->where('activo', true)],
            'responsable_id' => ['nullable', 'integer', 'exists:users,id'],
            'tipo_asignacion' => ['sometimes', Rule::enum(TipoAsignacion::class)],
            'instrucciones' => ['nullable', 'string', 'max:5000'],
            'plazo' => ['nullable', 'date'],
        ];
    }

    /**
     * La corrección de destinatario solo puede moverse dentro de la rama
     * jerárquica del área actual del turno.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $turno = $this->route('turno');

            if ($turno instanceof Turno
                && $this->input('tipo_asignacion') === TipoAsignacion::Atencion->value
                && CopiaConocimiento::query()->where('document_id', $turno->document_id)->exists()) {
                $validator->errors()->add(
                    'tipo_asignacion',
                    'Las copias de conocimiento solo pueden turnarse como conocimiento.',
                );
            }

            if (! $this->has('area_destino_id')) {
                return;
            }

            if (! $turno instanceof Turno) {
                return;
            }

            $user = $this->user();

            if ($user === null) {
                return;
            }

            $areaId = (int) $this->input('area_destino_id');

            if (! app(JerarquiaAreas::class)->puedeTurnar($user, $areaId, $turno->area_destino_id)) {
                $validator->errors()->add(
                    'area_destino_id',
                    'El área destino no pertenece a la rama jerárquica del turno.'
                );
            }
        });
    }
}
