<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'activo' => $this->activo,
            'area_id' => $this->area_id,
            'area_efectiva_id' => $this->area_id ?? ($this->relationLoaded('titularComoResponsable')
                ? $this->titularComoResponsable?->area_id
                : null),
            'titular_id' => $this->titular_id,
            'es_asistente' => $this->titular_id !== null,
            'es_titular' => $this->relationLoaded('titularComoResponsable')
                ? $this->titularComoResponsable !== null
                : null,
            'area' => new AreaResource($this->whenLoaded('area')),
            'titular' => $this->when(
                $this->relationLoaded('titular') && $this->titular !== null,
                fn () => new TitularResource($this->titular),
            ),
            'titular_como_responsable' => $this->when(
                $this->relationLoaded('titularComoResponsable') && $this->titularComoResponsable !== null,
                fn () => new TitularResource($this->titularComoResponsable),
            ),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'permissions' => $this->when(
                $this->relationLoaded('roles'),
                fn () => $this->permissionsList(),
            ),
            'certificado' => $this->when(
                $this->relationLoaded('ultimoCertificado'),
                fn () => $this->ultimoCertificado !== null
                    ? new CertificadoResource($this->ultimoCertificado)
                    : null,
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
