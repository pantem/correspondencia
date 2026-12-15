<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CertificadoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'serial' => $this->serial,
            'subject' => $this->subject,
            'fingerprint' => $this->fingerprint,
            'algoritmo' => $this->algoritmo,
            'estado' => $this->estado()->value,
            'esta_activo' => $this->estaActivo(),
            'valido_desde' => $this->valido_desde?->toIso8601String(),
            'valido_hasta' => $this->valido_hasta?->toIso8601String(),
            'dias_para_vencer' => $this->diasParaVencer(),
            'activado_at' => $this->activado_at?->toIso8601String(),
            'revocado_at' => $this->revocado_at?->toIso8601String(),
            'motivo_revocacion' => $this->motivo_revocacion,
            'emitido_por' => $this->emitido_por,
            'emisor' => new UserResource($this->whenLoaded('emitidoPor')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
