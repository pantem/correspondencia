<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoTurno;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Resources\TurnoResource;
use App\Models\Document;
use App\Models\Movimiento;
use App\Models\Turno;
use App\Services\AlcanceAsistentes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private AlcanceAsistentes $alcance) {}

    /**
     * Indicadores de la portada (RF-61): KPIs, pendientes por área y
     * mis turnos pendientes.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('documents.view');

        $user = $request->user();
        $abiertos = [EstadoTurno::Pendiente->value, EstadoTurno::EnTramite->value];

        $documentosQuery = $this->alcance->aplicarDocumentos(Document::query(), $user)
            ->whereDoesntHave('copiaConocimiento');
        $turnosQuery = $this->alcance->aplicarTurnos(Turno::query(), $user)
            ->whereDoesntHave('document.copiaConocimiento');

        $acusesQuery = Movimiento::query()
            ->where('tipo', TipoMovimiento::Turnado->value)
            ->where('acuse_pendiente', true)
            ->whereHas(
                'turno',
                fn ($turnos) => $turnos->whereDoesntHave('document.copiaConocimiento'),
            );

        if ($this->alcance->esAsistente($user)) {
            $responsables = $this->alcance->responsablesIds($user);

            $acusesQuery->whereHas(
                'turno',
                fn ($turnos) => $turnos->whereIn('responsable_id', $responsables),
            );
        }

        $kpis = [
            'documentos' => (clone $documentosQuery)->count(),
            'turnos_pendientes' => (clone $turnosQuery)->where('estado', EstadoTurno::Pendiente->value)->count(),
            'turnos_en_tramite' => (clone $turnosQuery)->where('estado', EstadoTurno::EnTramite->value)->count(),
            'turnos_resueltos' => (clone $turnosQuery)->where('estado', EstadoTurno::Resuelto->value)->count(),
            'acuses_pendientes' => $acusesQuery->count(),
            'turnos_vencidos' => (clone $turnosQuery)
                ->where('tipo_asignacion', 'atencion')
                ->whereNotNull('plazo')
                ->whereDate('plazo', '<', today())
                ->whereIn('estado', $abiertos)
                ->count(),
        ];

        $pendientesPorArea = (clone $turnosQuery)
            ->whereIn('estado', $abiertos)
            ->join('areas', 'areas.id', '=', 'turnos.area_destino_id')
            ->select('areas.nombre as area')
            ->selectRaw('count(*) as total')
            ->groupBy('areas.nombre')
            ->orderByDesc('total')
            ->get();

        $misResponsables = $this->alcance->esAsistente($user)
            ? $this->alcance->responsablesIds($user)
            : [$user->id];

        $misTurnos = Turno::with(['document:id,folio,asunto', 'areaDestino:id,nombre,siglas', 'turnosHijos:id,turno_padre_id,turnado_por_id'])
            ->withExists([
                'movimientos as entrega_acuse_pendiente_count' => fn ($q) => $q
                    ->where('tipo', TipoMovimiento::Turnado)
                    ->where('acuse_pendiente', true),
            ])
            ->whereIn('responsable_id', $misResponsables)
            ->whereDoesntHave('document.copiaConocimiento')
            ->whereIn('estado', $abiertos)
            ->orderByRaw('plazo is null, plazo asc')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'kpis' => $kpis,
                'pendientes_por_area' => $pendientesPorArea,
                'mis_turnos' => TurnoResource::collection($misTurnos),
            ],
        ]);
    }
}
