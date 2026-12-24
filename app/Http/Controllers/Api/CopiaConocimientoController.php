<?php

namespace App\Http\Controllers\Api;

use App\Actions\TurnarCopiaConocimiento;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCopiaConocimientoRequest;
use App\Http\Requests\TurnarCopiaConocimientoRequest;
use App\Http\Resources\CopiaConocimientoResource;
use App\Http\Resources\MovimientoResource;
use App\Http\Resources\TurnoResource;
use App\Models\CopiaConocimiento;
use App\Models\Movimiento;
use App\Models\Turno;
use App\Services\AlcanceAsistentes;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CopiaConocimientoController extends Controller
{
    public function __construct(
        private AuditService $auditoria,
        private AlcanceAsistentes $alcance,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = CopiaConocimiento::query()
            ->with(['user:id,name', 'document:id,folio,asunto,estado', 'document.turnos:id,document_id,tipo_asignacion,estado,responsable_id', 'document.turnos.movimientos:id,turno_id,tipo,acuse_pendiente', 'document.turnos.movimientos.firmaElectronica:id,movimiento_id'])
            ->latest('fecha')
            ->latest('id');

        if ($this->alcance->esAsistente($request->user())) {
            $query->whereHas(
                'document.turnos',
                fn ($turnos) => $turnos->whereIn('responsable_id', $this->alcance->responsablesIds($request->user())),
            );
        }

        if ($busqueda = trim($request->string('buscar')->toString())) {
            $query->where(function ($consulta) use ($busqueda): void {
                $consulta->where('folio', 'like', "%{$busqueda}%")
                    ->orWhere('asunto', 'like', "%{$busqueda}%")
                    ->orWhere('remitente', 'like', "%{$busqueda}%")
                    ->orWhere('dependencia', 'like', "%{$busqueda}%");
            });
        }

        return CopiaConocimientoResource::collection(
            $query->paginate(10)->withQueryString()
        );
    }

    public function store(StoreCopiaConocimientoRequest $request): CopiaConocimientoResource
    {
        $this->denegarAsistentes($request);

        $archivo = $request->file('documento');
        $folio = $request->string('folio')->toString();
        $ruta = $archivo->store('copias-conocimiento/'.$folio, config('filesystems.default'));

        $copia = CopiaConocimiento::create([
            ...$request->safe()->except('documento'),
            'original_name' => $archivo->getClientOriginalName(),
            'path' => $ruta,
            'sha256' => hash_file('sha256', $archivo->getRealPath()),
            'size' => $archivo->getSize(),
            'mime_type' => $archivo->getMimeType(),
            'user_id' => $request->user()->id,
        ]);

        $this->auditoria->registrar(
            $request->user(),
            'copia.creada',
            $copia,
            null,
            $copia->toArray(),
            $request,
        );

        return new CopiaConocimientoResource($copia->load(['user:id,name', 'document:id,folio,asunto,estado', 'document.turnos:id,document_id,tipo_asignacion,estado,responsable_id', 'document.turnos.movimientos:id,turno_id,tipo,acuse_pendiente', 'document.turnos.movimientos.firmaElectronica:id,movimiento_id']));
    }

    public function show(Request $request, CopiaConocimiento $copia): CopiaConocimientoResource
    {
        $this->autorizarCopiaVisible($request, $copia);

        return new CopiaConocimientoResource($copia->load(['user:id,name', 'document:id,folio,asunto,estado', 'document.turnos:id,document_id,tipo_asignacion,estado,responsable_id', 'document.turnos.movimientos:id,turno_id,tipo,acuse_pendiente', 'document.turnos.movimientos.firmaElectronica:id,movimiento_id']));
    }

    public function archivo(Request $request, CopiaConocimiento $copia): StreamedResponse
    {
        $this->autorizarCopiaVisible($request, $copia);

        return $this->respuestaArchivo($copia, 'inline');
    }

    public function descargar(Request $request, CopiaConocimiento $copia): StreamedResponse
    {
        $this->autorizarCopiaVisible($request, $copia);

        return $this->respuestaArchivo($copia, 'attachment');
    }

    public function turnos(Request $request, CopiaConocimiento $copia): AnonymousResourceCollection
    {
        $this->autorizarCopiaVisible($request, $copia);
        $copia->loadMissing('document');

        if ($copia->document === null) {
            return TurnoResource::collection(collect());
        }

        $query = $this->alcance->aplicarTurnos(
            $copia->document->turnos()
                ->with([
                    'areaDestino:id,nombre,siglas',
                    'responsable:id,name,titular_id',
                    'turnadoPor:id,name',
                    'turnosHijos:id,turno_padre_id,turnado_por_id',
                ])
                ->withExists([
                    'movimientos as entrega_acuse_pendiente_count' => fn ($consulta) => $consulta
                        ->where('tipo', TipoMovimiento::Turnado)
                        ->where('acuse_pendiente', true),
                    'movimientos as volante_firmado_count' => fn ($consulta) => $consulta
                        ->whereHas('firmaElectronica'),
                    'volantes',
                ]),
            $request->user(),
        );

        return TurnoResource::collection($query->orderBy('id')->get());
    }

    public function historial(Request $request, CopiaConocimiento $copia): AnonymousResourceCollection
    {
        $this->autorizarCopiaVisible($request, $copia);
        $copia->loadMissing('document');

        if ($copia->document === null) {
            return MovimientoResource::collection(collect());
        }

        $turnos = $this->alcance->aplicarTurnos(
            $copia->document->turnos()->select('id'),
            $request->user(),
        );

        $movimientos = Movimiento::query()
            ->whereIn('turno_id', $turnos)
            ->with([
                'usuarioOrigen:id,name,titular_id,area_id',
                'responsableAnterior:id,name',
                'archivos.uploader:id,name',
                'volantes.emisor:id,name',
                'firmaElectronica.firmante:id,name',
                'firmaElectronica.titular:id,nombre,area_id',
                'firmaElectronica.titular.area:id,nombre,siglas',
                'firmaElectronica.certificado',
                'turno.areaDestino:id,nombre,siglas',
                'turno.document:id,folio,asunto',
                'turno.responsable:id,name,titular_id',
                'turno.responsable.titular:id,nombre',
                'turno.responsable.titularComoResponsable:id,user_id,nombre',
            ])
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return MovimientoResource::collection($movimientos);
    }

    public function storeTurno(TurnarCopiaConocimientoRequest $request, CopiaConocimiento $copia, TurnarCopiaConocimiento $turnar): JsonResponse
    {
        $turnos = $turnar->handle($copia, $request->validated(), $request->user(), $request);

        $creados = Turno::with(['areaDestino:id,nombre,siglas', 'responsable:id,name', 'turnadoPor:id,name'])
            ->findMany($turnos->pluck('id'))
            ->sortBy('id')
            ->values();

        return TurnoResource::collection($creados)->response()->setStatusCode(201);
    }

    private function autorizarCopiaVisible(Request $request, CopiaConocimiento $copia): void
    {
        if (! $this->alcance->esAsistente($request->user())) {
            return;
        }

        $copia->loadMissing('document');

        abort_unless(
            $copia->document !== null && $this->alcance->puedeVerDocumento($request->user(), $copia->document),
            403,
            'No tiene acceso a esta copia de conocimiento.',
        );
    }

    private function denegarAsistentes(Request $request): void
    {
        abort_if(
            $request->user()?->titular_id !== null,
            403,
            'Las copias de conocimiento no están disponibles para asistentes.'
        );
    }

    private function respuestaArchivo(CopiaConocimiento $copia, string $disposicion): StreamedResponse
    {
        $disk = Storage::disk(config('filesystems.default'));

        abort_unless($disk->exists($copia->path), 404);

        return $disk->response($copia->path, $copia->original_name, [
            'Content-Disposition' => $disposicion.'; filename="'.$copia->original_name.'"',
        ]);
    }
}
