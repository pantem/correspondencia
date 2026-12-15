<?php

namespace App\Http\Requests;

use App\Enums\TipoAsignacion;
use App\Models\Document;
use App\Services\JerarquiaAreas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTurnosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('documents.turn') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'turnos' => ['required', 'array', 'min:1'],
            'turnos.*.area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('activo', true)],
            'turnos.*.tipo_asignacion' => ['required', Rule::enum(TipoAsignacion::class)],
            'turnos.*.instrucciones' => ['nullable', 'string', 'max:5000'],
            'turnos.*.plazo' => ['nullable', 'date', 'after_or_equal:today'],
            'turnos.*.responsable_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'turnos.min' => 'Debe indicar al menos un área destinataria.',
        ];
    }

    /**
     * Restringe el turnado interno a la rama jerárquica del área de origen.
     * Si el usuario no tiene un turno activo, se deja pasar para que la acción
     * de turnado responda con el 403 correspondiente.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $document = $this->route('document');

            if (! $document instanceof Document) {
                return;
            }

            if ($document->copiaConocimiento()->exists()) {
                foreach ($this->input('turnos', []) as $indice => $turno) {
                    if (($turno['tipo_asignacion'] ?? null) !== TipoAsignacion::Conocimiento->value) {
                        $validator->errors()->add(
                            "turnos.{$indice}.tipo_asignacion",
                            'Las copias de conocimiento solo pueden turnarse como conocimiento.',
                        );
                    }
                }
            }

            $user = $this->user();

            if ($user === null || $user->can('documents.create')) {
                return;
            }

            $jerarquia = app(JerarquiaAreas::class);
            $origen = $jerarquia->turnoOrigen($document, $user);

            if ($origen === null) {
                return;
            }

            $permitidas = $jerarquia->idsPermitidos($user, $origen->area_destino_id);

            foreach ($this->input('turnos', []) as $indice => $turno) {
                $areaId = isset($turno['area_id']) ? (int) $turno['area_id'] : null;

                if ($areaId !== null && ! in_array($areaId, $permitidas, true)) {
                    $validator->errors()->add(
                        "turnos.{$indice}.area_id",
                        'El área destino no pertenece a su rama jerárquica.'
                    );
                }
            }
        });
    }
}
