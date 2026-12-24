<?php

namespace App\Services;

use App\Enums\EstadoTurno;
use App\Models\Area;
use App\Models\Document;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Support\Collection;

class JerarquiaAreas
{
    public function __construct(private AlcanceAsistentes $alcance) {}

    /**
     * Mapa de ǭreas cargado una sola vez por instancia para evitar consultas
     * repetidas al resolver ra��ces y ramas.
     *
     * @var array<int, Area>|null
     */
    private ?array $mapa = null;

    /**
     * @return array<int, Area>
     */
    public function mapa(): array
    {
        if ($this->mapa === null) {
            $this->mapa = Area::query()
                ->get(['id', 'nombre', 'siglas', 'parent_id', 'activo'])
                ->keyBy('id')
                ->all();
        }

        return $this->mapa;
    }

    public function raiz(?Area $area): ?Area
    {
        if ($area === null) {
            return null;
        }

        $mapa = $this->mapa();
        $actual = $mapa[$area->id] ?? $area;
        $vistos = [];

        while ($actual !== null && $actual->parent_id !== null && ! isset($vistos[$actual->id])) {
            $vistos[$actual->id] = true;
            $actual = $mapa[$actual->parent_id] ?? null;
        }

        return $actual;
    }

    public function raizDeId(?int $areaId): ?Area
    {
        if ($areaId === null) {
            return null;
        }

        return $this->raiz($this->mapa()[$areaId] ?? null);
    }

    /**
     * Turno activo del grupo del usuario (titular y asistentes) en un
     * documento; define la rama y el origen del turnado interno.
     */
    public function turnoOrigen(Document $document, User $user): ?Turno
    {
        return $document->turnos()
            ->whereIn('responsable_id', $this->alcance->responsablesIds($user))
            ->whereIn('estado', [EstadoTurno::Pendiente->value, EstadoTurno::EnTramite->value])
            ->latest('id')
            ->first();
    }

    /**
     * Áreas activas a las que el usuario puede turnar. Oficialía y las áreas
     * raíz (direcciones) pueden turnar a cualquier rama; el resto solo dentro
     * de la rama de su área de origen.
     *
     * @return array<int>
     */
    public function idsPermitidos(User $user, ?int $origenAreaId = null): array
    {
        $activas = collect($this->mapa())
            ->filter(fn (Area $area): bool => $area->activo)
            ->pluck('id')
            ->map(fn (int|string $id): int => (int) $id)
            ->values()
            ->all();

        if ($user->can('documents.create')) {
            return $activas;
        }

        $areaId = $origenAreaId ?? $user->area_id;
        $origen = $areaId !== null ? ($this->mapa()[$areaId] ?? null) : null;

        if ($origen === null) {
            return [];
        }

        if ($origen->parent_id === null) {
            return $activas;
        }

        $raiz = $this->raiz($origen);

        if ($raiz === null) {
            return [];
        }

        return collect($this->mapa())
            ->filter(fn (Area $area): bool => $area->activo && $this->raiz($area)?->id === $raiz->id)
            ->pluck('id')
            ->map(fn (int|string $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function puedeTurnar(User $user, int $areaDestinoId, ?int $origenAreaId = null): bool
    {
        return in_array($areaDestinoId, $this->idsPermitidos($user, $origenAreaId), true);
    }

    /**
     * @return Collection<int, Area>
     */
    public function areasPermitidas(User $user, ?int $origenAreaId = null): Collection
    {
        $ids = $this->idsPermitidos($user, $origenAreaId);

        if ($ids === []) {
            return collect();
        }

        return Area::query()
            ->whereIn('id', $ids)
            ->orderBy('nombre')
            ->get();
    }

    public function esDescendiente(int $posibleDescendienteId, int $ancestroId): bool
    {
        $mapa = $this->mapa();
        $actual = $mapa[$posibleDescendienteId] ?? null;
        $vistos = [];

        while ($actual !== null && ! isset($vistos[$actual->id])) {
            if ($actual->id === $ancestroId) {
                return true;
            }

            $vistos[$actual->id] = true;
            $actual = $actual->parent_id !== null ? ($mapa[$actual->parent_id] ?? null) : null;
        }

        return false;
    }

    /**
     * Agrupa los turnos por el área raíz de su área destino, para que el
     * volante general no mezcle ramas jerárquicas distintas.
     *
     * @param  Collection<int, Turno>  $turnos
     * @return Collection<int, array{raiz: Area|null, turnos: Collection<int, Turno>}>
     */
    public function agruparTurnosPorRaiz(Collection $turnos): Collection
    {
        $mapa = $this->mapa();

        return $turnos
            ->groupBy(function (Turno $turno) use ($mapa): int {
                $area = $mapa[$turno->area_destino_id] ?? null;

                return $this->raiz($area)?->id ?? 0;
            })
            ->map(function (Collection $turnosGrupo, int|string $raizId) use ($mapa): array {
                $raiz = ((int) $raizId) > 0 ? ($mapa[(int) $raizId] ?? null) : null;

                return [
                    'raiz' => $raiz,
                    'turnos' => $turnosGrupo->values(),
                ];
            })
            ->sortBy(fn (array $grupo): string => $grupo['raiz']?->nombre ?? 'zzz')
            ->values();
    }
}
