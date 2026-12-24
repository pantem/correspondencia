<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Movimiento;
use App\Models\Titular;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class AlcanceAsistentes
{
    /**
     * @var array<int, array<int, int>>
     */
    private array $responsablesPorUsuario = [];

    /**
     * Indica si el usuario apoya a un titular y, por tanto, su visibilidad
     * queda acotada a los turnos de ese grupo.
     */
    public function esAsistente(?User $user): bool
    {
        return $user?->titular_id !== null;
    }

    /**
     * Usuarios que forman el grupo del usuario para efectos de resolución:
     * el propio usuario, el usuario titular y los asistentes del mismo titular.
     *
     * @return array<int, int>
     */
    public function responsablesIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if (isset($this->responsablesPorUsuario[$user->id])) {
            return $this->responsablesPorUsuario[$user->id];
        }

        $titular = $this->esAsistente($user)
            ? $user->titular
            : $user->titularComoResponsable;

        $ids = $titular instanceof Titular
            ? $this->idsDelTitular($titular)
            : [$user->id];

        $ids = array_values(array_unique(array_map('intval', $ids)));

        return $this->responsablesPorUsuario[$user->id] = $ids;
    }

    public function puedeResolver(?User $user, Turno $turno): bool
    {
        if (! $user) {
            return false;
        }

        $grupo = $this->responsablesIds($user);

        if ($this->turnoFueTurnadoPorGrupo($turno, $grupo)) {
            return false;
        }

        if ($turno->responsable_id !== null) {
            return in_array((int) $turno->responsable_id, $grupo, true);
        }

        $titularDestino = $this->titularDelArea($turno->area_destino_id);

        if (! $titularDestino instanceof Titular) {
            return false;
        }

        return count(array_intersect($grupo, $this->idsDelTitular($titularDestino))) > 0;
    }

    /**
     * El grupo que turnó un documento ya no puede resolverlo: al derivarlo,
     * la resolución pasa al grupo del área siguiente.
     *
     * @param  array<int, int>  $grupo
     */
    private function turnoFueTurnadoPorGrupo(Turno $turno, array $grupo): bool
    {
        if ($turno->turnado_por_id !== null && in_array((int) $turno->turnado_por_id, $grupo, true)) {
            return true;
        }

        $hijos = $turno->relationLoaded('turnosHijos')
            ? $turno->turnosHijos
            : $turno->turnosHijos()->get(['id', 'turno_padre_id', 'turnado_por_id']);

        if ($hijos->contains(
            fn (Turno $hijo): bool => $hijo->turnado_por_id !== null
                && in_array((int) $hijo->turnado_por_id, $grupo, true),
        )) {
            return true;
        }

        // Datos anteriores a la corrección del turno padre: el turno derivado
        // quedó con turno_padre_id nulo; se detecta por ser posterior en el
        // mismo documento y haber sido creado por el mismo grupo.
        return Turno::query()
            ->where('document_id', $turno->document_id)
            ->where('id', '>', $turno->id)
            ->whereNull('turno_padre_id')
            ->whereIn('turnado_por_id', $grupo)
            ->exists();
    }

    /**
     * Titular al que fue turnado el movimiento: el propio responsable cuando
     * es titular, o el titular al que está asignado cuando el responsable es
     * un asistente.
     */
    public function titularDelTurno(?Turno $turno): ?Titular
    {
        if (! $turno) {
            return null;
        }

        $responsable = $turno->relationLoaded('responsable')
            ? $turno->responsable
            : $turno->responsable()->first();

        if (! $responsable) {
            return null;
        }

        return $this->titularDelUsuario($responsable);
    }

    /**
     * El acuse lo digitaliza el grupo del titular del área que realizó el
     * turno: el propio titular y sus asistentes. Se conserva además al usuario
     * que hizo el turno para no bloquear el flujo cuando no pertenece a un
     * grupo de titular (por ejemplo, Oficialía).
     */
    public function puedeDigitalizarAcuse(?User $user, ?Movimiento $movimiento): bool
    {
        if (! $user || ! $movimiento) {
            return false;
        }

        return in_array($user->id, $this->usuariosQuePuedenDigitalizarAcuse($movimiento), true);
    }

    /**
     * @return array<int, int>
     */
    public function usuariosQuePuedenDigitalizarAcuse(Movimiento $movimiento): array
    {
        $origen = $movimiento->relationLoaded('usuarioOrigen')
            ? $movimiento->usuarioOrigen
            : $movimiento->usuarioOrigen()->first();

        if (! $origen) {
            return [];
        }

        $titular = $this->titularDelUsuario($origen)
            ?? $this->titularDelArea($origen->area_id);

        $ids = [$origen->id];

        if ($titular instanceof Titular) {
            $ids = array_merge($ids, $this->idsDelTitular($titular));
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Un asistente activo solo puede firmar el volante de su propio titular,
     * sin importar si el turno quedó asignado al titular o a otro asistente.
     */
    public function esAsistenteDelTitularDelTurno(?User $user, ?Turno $turno): bool
    {
        if (! $user || ! $turno || ! $user->activo || $user->titular_id === null) {
            return false;
        }

        $titular = $this->titularDelTurno($turno);

        return $titular !== null && (int) $user->titular_id === (int) $titular->id;
    }

    /**
     * Un asistente solo ve turnos de su grupo; el resto de perfiles mantiene
     * el comportamiento global existente.
     */
    public function puedeVerTurno(?User $user, ?Turno $turno): bool
    {
        if (! $user || ! $turno) {
            return false;
        }

        if (! $this->esAsistente($user)) {
            return true;
        }

        return (int) $turno->turnado_por_id === (int) $user->id
            || in_array($turno->responsable_id, $this->responsablesIds($user), true)
            || $this->turnoEsDelAreaDelGrupo($turno, $user);
    }

    public function puedeVerDocumento(?User $user, ?Document $documento): bool
    {
        if (! $user || ! $documento) {
            return false;
        }

        if (! $this->esAsistente($user)) {
            return true;
        }

        $responsables = $this->responsablesIds($user);
        $areaTitular = $this->areaDelTitularDeGrupo($user);

        return (int) $documento->user_id === (int) $user->id
            || $documento->turnos()
                ->where(function (Builder $turnos) use ($responsables, $areaTitular): void {
                    $turnos->whereIn('responsable_id', $responsables);

                    if ($areaTitular !== null) {
                        $turnos->orWhere(function (Builder $sinResponsable) use ($areaTitular): void {
                            $sinResponsable->whereNull('responsable_id')
                                ->where('area_destino_id', $areaTitular);
                        });
                    }
                })
                ->exists();
    }

    public function aplicarDocumentos(Builder|Relation $query, ?User $user): Builder|Relation
    {
        if (! $this->esAsistente($user)) {
            return $query;
        }

        $responsables = $this->responsablesIds($user);
        $areaTitular = $this->areaDelTitularDeGrupo($user);

        return $query->where(function (Builder $consulta) use ($user, $responsables, $areaTitular): void {
            $consulta->where('user_id', $user->id)
                ->orWhereHas(
                    'turnos',
                    function (Builder $turnos) use ($responsables, $areaTitular): void {
                        $turnos->whereIn('responsable_id', $responsables);

                        if ($areaTitular !== null) {
                            $turnos->orWhere(function (Builder $sinResponsable) use ($areaTitular): void {
                                $sinResponsable->whereNull('responsable_id')
                                    ->where('area_destino_id', $areaTitular);
                            });
                        }
                    },
                );
        });
    }

    public function aplicarTurnos(Builder|Relation $query, ?User $user): Builder|Relation
    {
        if (! $this->esAsistente($user)) {
            return $query;
        }

        $responsables = $this->responsablesIds($user);
        $areaTitular = $this->areaDelTitularDeGrupo($user);

        return $query->where(function (Builder $consulta) use ($user, $responsables, $areaTitular): void {
            $consulta->where('turnado_por_id', $user->id)
                ->orWhereIn('responsable_id', $responsables);

            if ($areaTitular !== null) {
                $consulta->orWhere(function (Builder $sinResponsable) use ($areaTitular): void {
                    $sinResponsable->whereNull('responsable_id')
                        ->where('area_destino_id', $areaTitular);
                });
            }
        });
    }

    public function limpiarCache(?User $user = null): void
    {
        if ($user) {
            unset($this->responsablesPorUsuario[$user->id]);

            return;
        }

        $this->responsablesPorUsuario = [];
    }

    private function areaDelTitularDeGrupo(User $user): ?int
    {
        return $this->titularDelUsuario($user)?->area_id;
    }

    private function turnoEsDelAreaDelGrupo(Turno $turno, User $user): bool
    {
        if ($turno->responsable_id !== null) {
            return false;
        }

        $areaTitular = $this->areaDelTitularDeGrupo($user);

        return $areaTitular !== null && (int) $turno->area_destino_id === $areaTitular;
    }

    private function titularDelUsuario(User $usuario): ?Titular
    {
        if ($usuario->titular_id !== null) {
            return $usuario->relationLoaded('titular')
                ? $usuario->titular
                : $usuario->titular()->first();
        }

        return $usuario->relationLoaded('titularComoResponsable')
            ? $usuario->titularComoResponsable
            : $usuario->titularComoResponsable()->first();
    }

    private function titularDelArea(?int $areaId): ?Titular
    {
        if ($areaId === null) {
            return null;
        }

        return Titular::query()
            ->where('area_id', $areaId)
            ->where('activo', true)
            ->first();
    }

    /**
     * @return array<int, int>
     */
    private function idsDelTitular(Titular $titular): array
    {
        $ids = $titular->asistentes()->pluck('id')->all();

        if ($titular->user_id !== null) {
            $ids[] = $titular->user_id;
        }

        return $ids;
    }
}
