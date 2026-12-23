<?php

namespace App\Http\Controllers\Api;

use App\Enums\TipoArchivo;
use App\Http\Controllers\Controller;
use App\Http\Requests\FirmarVolanteRequest;
use App\Http\Requests\SubirAcuseRequest;
use App\Http\Resources\ArchivoResource;
use App\Http\Resources\FirmaElectronicaResource;
use App\Models\Movimiento;
use App\Services\AlcanceAsistentes;
use App\Services\AuditService;
use App\Services\FirmaElectronicaService;
use App\Services\VolanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MovimientoController extends Controller
{
    public function __construct(
        private AuditService $auditoria,
        private AlcanceAsistentes $alcance,
    ) {}

    /**
     * Carga el acuse digital (copia sellada) del movimiento que acredita la
     * entrega física (RF-47…RF-52). Cada acuse queda vinculado al movimiento,
     * versionado y con usuario/fecha de carga; nunca sustituye versiones
     * anteriores (RF-54).
     */
    public function subirAcuse(SubirAcuseRequest $request, Movimiento $movimiento): ArchivoResource
    {
        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $movimiento->turno),
            403,
            'No tiene acceso a este turno.'
        );

        abort_unless(
            $this->alcance->puedeDigitalizarAcuse($request->user(), $movimiento),
            403,
            'Solo el titular del área que realizó el turno y sus asistentes pueden digitalizar su acuse.'
        );

        $file = $request->file('archivo');
        $hash = hash_file('sha256', $file->getRealPath());
        $documento = $movimiento->turno->document;

        $ruta = $file->store(
            'documentos/'.$documento->folio.'/acuses',
            config('filesystems.default'),
        );

        $version = $movimiento->archivos()
            ->where('tipo', TipoArchivo::Acuse)
            ->count() + 1;

        $archivo = $movimiento->archivos()->create([
            'document_id' => $documento->id,
            'tipo' => TipoArchivo::Acuse,
            'version' => $version,
            'original_name' => $file->getClientOriginalName(),
            'path' => $ruta,
            'sha256' => $hash,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'uploaded_by' => $request->user()->id,
        ]);

        $movimiento->update(['acuse_pendiente' => false]);

        $this->auditoria->registrar(
            $request->user(),
            'acuse.cargado',
            $archivo,
            null,
            $archivo->toArray(),
            $request,
        );

        return new ArchivoResource($archivo->load('uploader:id,name'));
    }

    /**
     * Acuse de recibo representado por el volante del turno firmado
     * electrónicamente.
     */
    public function acuse(Request $request, Movimiento $movimiento, VolanteService $volantes): Response
    {
        $this->authorize('documents.view');

        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $movimiento->turno),
            403,
            'No tiene acceso a este turno.',
        );

        $pdf = $volantes->generarAcuseFirmado($movimiento);

        $folio = $movimiento->turno?->document?->folio ?? $movimiento->turno_id;

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="acuse-'.$folio.'.pdf"',
        ]);
    }

    /**
     * Firma electrónica del volante por parte de un asistente del titular.
     * El PIN se usa solo en memoria y nunca se persiste ni se registra.
     */
    public function firmar(
        FirmarVolanteRequest $request,
        Movimiento $movimiento,
        FirmaElectronicaService $firmas,
    ): JsonResponse {
        $registro = $firmas->firmar(
            $movimiento,
            $request->user(),
            $request->string('pin')->toString(),
            $request,
        );

        return (new FirmaElectronicaResource($registro))->response()->setStatusCode(201);
    }

    /**
     * Evidencia de firma electrónica del movimiento, si existe.
     */
    public function firma(Request $request, Movimiento $movimiento): FirmaElectronicaResource|JsonResponse
    {
        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $movimiento->turno),
            403,
            'No tiene acceso a este turno.',
        );

        $firma = $movimiento->firmaElectronica()
            ->with(['firmante:id,name', 'titular:id,nombre,area_id', 'titular.area:id,nombre,siglas', 'certificado'])
            ->first();

        if ($firma === null) {
            return response()->json(['data' => null]);
        }

        return new FirmaElectronicaResource($firma);
    }

    public function subirResolucion(SubirAcuseRequest $request, Movimiento $movimiento): ArchivoResource
    {
        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $movimiento->turno),
            403,
            'No tiene acceso a este turno.'
        );

        $file = $request->file('archivo');
        $hash = hash_file('sha256', $file->getRealPath());
        $documento = $movimiento->turno->document;

        $ruta = $file->store(
            'documentos/'.$documento->folio.'/resoluciones',
            config('filesystems.default'),
        );

        $archivo = $movimiento->archivos()->create([
            'document_id' => $documento->id,
            'tipo' => TipoArchivo::Resolucion,
            'original_name' => $file->getClientOriginalName(),
            'path' => $ruta,
            'sha256' => $hash,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'uploaded_by' => $request->user()->id,
        ]);

        $this->auditoria->registrar(
            $request->user(),
            'resolucion.cargada',
            $archivo,
            null,
            $archivo->toArray(),
            $request,
        );

        return new ArchivoResource($archivo->load('uploader:id,name'));
    }
}
