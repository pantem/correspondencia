<?php

namespace App\Actions;

use App\Enums\EstadoTurno;
use App\Enums\TipoMovimiento;
use App\Models\Turno;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EliminarTurno
{
    public function __construct(private AuditService $auditoria) {}

    public function autorizado(User $usuario, Turno $turno): bool
    {
        return $usuario->can('turns.update')
            || (int) $turno->turnado_por_id === (int) $usuario->id;
    }

    public function eliminable(Turno $turno): bool
    {
        if ($turno->estado !== EstadoTurno::Pendiente || $turno->resuelto_at !== null) {
            return false;
        }

        if ($turno->turnosHijos()->exists()) {
            return false;
        }

        if ($turno->volantes()->count() > 1) {
            return false;
        }

        if ($turno->movimientos()->where('tipo', '!=', TipoMovimiento::Turnado->value)->exists()) {
            return false;
        }

        if ($turno->movimientos()->whereHas('firmaElectronica')->exists()) {
            return false;
        }

        return ! $turno->movimientos()->whereHas('archivos')->exists();
    }

    public function puede(User $usuario, Turno $turno): bool
    {
        return $this->autorizado($usuario, $turno) && $this->eliminable($turno);
    }

    public function handle(Turno $turno, User $usuario, ?Request $request = null): void
    {
        abort_unless(
            $this->autorizado($usuario, $turno),
            403,
            'No puede eliminar este turno.'
        );

        abort_unless(
            $this->eliminable($turno),
            409,
            'Solo se pueden eliminar turnos recién creados, sin historial ni turnos derivados.'
        );

        $rutas = DB::transaction(function () use ($turno, $usuario, $request): array {
            $bloqueado = Turno::query()->lockForUpdate()->findOrFail($turno->id);

            abort_unless(
                $this->autorizado($usuario, $bloqueado),
                403,
                'No puede eliminar este turno.'
            );

            abort_unless(
                $this->eliminable($bloqueado),
                409,
                'Solo se pueden eliminar turnos recién creados, sin historial ni turnos derivados.'
            );

            $old = $bloqueado->load('volantes')->toArray();
            $rutas = $bloqueado->volantes->pluck('path')->all();

            $bloqueado->volantes()->delete();
            $bloqueado->movimientos()->delete();
            $bloqueado->delete();

            $this->auditoria->registrar(
                $usuario,
                'turno.eliminado',
                $bloqueado,
                $old,
                null,
                $request,
            );

            return $rutas;
        });

        $disco = Storage::disk(config('filesystems.default'));

        foreach (array_unique($rutas) as $ruta) {
            $disco->delete($ruta);
        }
    }
}
