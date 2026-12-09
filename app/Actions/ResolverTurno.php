<?php

namespace App\Actions;

use App\Enums\EstadoDocumento;
use App\Enums\EstadoTurno;
use App\Enums\TipoMovimiento;
use App\Models\Turno;
use App\Models\User;
use App\Services\AlcanceAsistentes;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ResolverTurno
{
    public function __construct(
        private AuditService $auditoria,
        private AlcanceAsistentes $alcance,
    ) {}

    /**
     * Marca un turno como resuelto. El usuario debe pertenecer al grupo del
     * responsable vigente (titular y sus asistentes); RN-09: no cierra los
     * demás turnos del documento; RF-29: la resolución queda en el historial.
     */
    public function handle(Turno $turno, User $usuario, ?Request $request = null): Turno
    {
        abort_unless(
            $this->alcance->puedeResolver($usuario, $turno),
            403,
            'Solo el responsable vigente o su grupo de apoyo puede marcar este turno como resuelto.'
        );

        abort_unless($turno->estaAbierto(), 409, 'El turno ya no está abierto.');

        $old = $turno->toArray();

        $turno->update([
            'estado' => EstadoTurno::Resuelto,
            'resuelto_por_id' => $usuario->id,
            'resuelto_at' => now(),
        ]);

        $turno->document?->update(['estado' => EstadoDocumento::Resuelto]);

        $turno->movimientos()->create([
            'tipo' => TipoMovimiento::Resolucion,
            'usuario_origen_id' => $usuario->id,
            'fecha' => now(),
        ]);

        $this->auditoria->registrar(
            $usuario,
            'turno.resuelto',
            $turno,
            $old,
            $turno->toArray(),
            $request,
        );

        return $turno;
    }
}
