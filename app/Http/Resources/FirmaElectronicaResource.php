<?php

namespace App\Http\Resources;

use App\Services\FirmaElectronicaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FirmaElectronicaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'movimiento_id' => $this->movimiento_id,
            'firmante_user_id' => $this->firmante_user_id,
            'firmante' => new UserResource($this->whenLoaded('firmante')),
            'titular_id' => $this->titular_id,
            'titular' => new TitularResource($this->whenLoaded('titular')),
            'certificado_id' => $this->certificado_id,
            'serial' => $this->serial,
            'algoritmo' => $this->algoritmo,
            'hash_volante' => $this->hash_volante,
            'payload' => $this->payload,
            'firma_digital' => $this->firma_digital,
            'fecha_firma' => $this->fecha_firma?->toIso8601String(),
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'firma_valida' => app(FirmaElectronicaService::class)->verificar($this->resource),
            'created_at' => $this->created_at,
        ];
    }
}
