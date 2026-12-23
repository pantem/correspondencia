<?php

namespace App\Http\Resources;

use App\Services\AlcanceAsistentes;
use App\Services\FirmaElectronicaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimientoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'turno_id' => $this->turno_id,
            'turno' => new TurnoResource($this->whenLoaded('turno')),
            'tipo' => $this->tipo?->value ?? $this->tipo,
            'usuario_origen' => new UserResource($this->whenLoaded('usuarioOrigen')),
            'responsable_anterior' => new UserResource($this->whenLoaded('responsableAnterior')),
            'notas' => $this->notas,
            'fecha' => $this->fecha,
            'acuse_pendiente' => $this->acuse_pendiente,
            'archivos' => ArchivoResource::collection($this->whenLoaded('archivos')),
            'volantes' => VolanteResource::collection($this->whenLoaded('volantes')),
            'firma_electronica' => $this->when(
                $this->relationLoaded('firmaElectronica'),
                fn () => $this->firmaElectronica !== null
                    ? new FirmaElectronicaResource($this->firmaElectronica)
                    : null,
            ),
            'acuse_url' => $this->when(
                $this->relationLoaded('firmaElectronica') && $this->firmaElectronica !== null,
                fn () => route('movimientos.acuse.show', $this->id),
            ),
            'puede_firmar' => $request->user()
                ? app(FirmaElectronicaService::class)->puedeFirmar($request->user(), $this->resource)
                : false,
            'puede_subir_acuse' => $request->user() !== null
                && $request->user()->can('documents.upload')
                && app(AlcanceAsistentes::class)->puedeDigitalizarAcuse($request->user(), $this->resource),
            'created_at' => $this->created_at,
        ];
    }
}
