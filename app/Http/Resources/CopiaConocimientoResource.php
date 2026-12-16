<?php

namespace App\Http\Resources;

use App\Enums\TipoMovimiento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CopiaConocimientoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $turnos = $this->document?->relationLoaded('turnos')
            ? $this->document->turnos
            : collect();
        $movimientos = $turnos->flatMap(
            fn ($turno) => $turno->relationLoaded('movimientos') ? $turno->movimientos : collect(),
        );
        $movimientoFirmado = $movimientos->first(
            fn ($movimiento) => $movimiento->relationLoaded('firmaElectronica') && $movimiento->firmaElectronica !== null,
        );

        return [
            'id' => $this->id,
            'folio' => $this->folio,
            'procedencia' => $this->procedencia,
            'recepcion_por' => $this->recepcion_por?->value ?? $this->recepcion_por,
            'fecha' => $this->fecha?->toDateString(),
            'dependencia' => $this->dependencia,
            'remitente' => $this->remitente,
            'cargo' => $this->cargo,
            'numero_oficio' => $this->numero_oficio,
            'asunto' => $this->asunto,
            'codigo_vivienda' => $this->codigo_vivienda,
            'resumen' => $this->resumen,
            'original_name' => $this->original_name,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'sha256' => $this->sha256,
            'document_id' => $this->document_id,
            'turnada' => $this->document_id !== null,
            'acuse_pendiente' => $movimientos->contains(
                fn ($movimiento) => $movimiento->tipo === TipoMovimiento::Turnado && $movimiento->acuse_pendiente,
            ),
            'firmada' => $movimientoFirmado !== null,
            'acuse_url' => $movimientoFirmado !== null
                ? route('movimientos.acuse.show', $movimientoFirmado->id)
                : null,
            'document' => new DocumentResource($this->whenLoaded('document')),
            'user' => new UserResource($this->whenLoaded('user')),
            'archivo_url' => route('copias-conocimiento.archivo', $this->id),
            'descargar_url' => route('copias-conocimiento.descargar', $this->id),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
