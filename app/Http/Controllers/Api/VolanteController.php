<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VolanteResource;
use App\Models\Document;
use App\Models\Turno;
use App\Models\Volante;
use App\Services\AlcanceAsistentes;
use App\Services\VolanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VolanteController extends Controller
{
    public function __construct(
        private VolanteService $volantes,
        private AlcanceAsistentes $alcance,
    ) {}

    /**
     * Historial de versiones de volantes de un turno (RF-36).
     */
    public function turno(Request $request, Turno $turno): AnonymousResourceCollection
    {
        $this->authorize('documents.view');

        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $turno),
            403,
            'No tiene acceso a este turno.'
        );

        return VolanteResource::collection(
            $turno->volantes()
                ->with(['emisor:id,name', 'turno.areaDestino:id,nombre,siglas', 'turno.document:id,folio,asunto'])
                ->orderByDesc('version')
                ->get()
        );
    }

    /**
     * Localizar los volantes de un documento por su folio principal (RF-38).
     */
    public function documento(Request $request, Document $document): AnonymousResourceCollection
    {
        $this->authorize('documents.view');

        abort_unless(
            $this->alcance->puedeVerDocumento($request->user(), $document),
            403,
            'No tiene acceso a este documento.'
        );

        $query = $document->volantes()
            ->with(['emisor:id,name', 'turno.areaDestino:id,nombre,siglas', 'turno.document:id,folio,asunto']);

        if ($this->alcance->esAsistente($request->user())) {
            $responsables = $this->alcance->responsablesIds($request->user());

            $query->whereHas(
                'turno',
                fn ($turnos) => $turnos->whereIn('responsable_id', $responsables),
            );
        }

        return VolanteResource::collection(
            $query->orderByDesc('id')->get()
        );
    }

    /**
     * Genera una nueva versión del volante de un turno (RF-35, RF-36).
     */
    public function store(Request $request, Turno $turno): JsonResponse
    {
        abort_if(
            $this->alcance->esAsistente($request->user()),
            403,
            'Los asistentes de titular solo pueden consultar y resolver turnos.'
        );

        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $turno),
            403,
            'No tiene acceso a este turno.'
        );

        abort_unless($turno->estaAbierto(), 409, 'Solo se pueden generar volantes de turnos abiertos.');

        $volante = $this->volantes->generar($turno, $request->user(), null, $request);

        return (new VolanteResource(
            $volante->load(['emisor:id,name', 'turno.areaDestino:id,nombre,siglas', 'turno.document:id,folio,asunto'])
        ))->response()->setStatusCode(201);
    }

    /**
     * Volante general con todos los turnos del documento, más recientes al
     * inicio. Es una vista adicional que no sustituye los volantes por turno.
     */
    public function general(Request $request, Document $document): Response
    {
        $this->authorize('documents.view');

        abort_unless(
            $this->alcance->puedeVerDocumento($request->user(), $document),
            403,
            'No tiene acceso a este documento.'
        );

        abort_if(
            $this->alcance->esAsistente($request->user()),
            403,
            'El volante general no está disponible para asistentes.'
        );

        $pdf = $this->volantes->generarGeneral($document, $request->user(), $request);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="volante-general-'.$document->folio.'.pdf"',
        ]);
    }

    /**
     * Datos del volante para consulta en pantalla (RF-33, RF-34).
     */
    public function show(Request $request, Volante $volante): VolanteResource
    {
        $this->authorize('documents.view');

        $volante->loadMissing('turno');

        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $volante->turno),
            403,
            'No tiene acceso a este volante.'
        );

        return new VolanteResource(
            $volante->load(['emisor:id,name', 'turno.areaDestino:id,nombre,siglas', 'turno.responsable:id,name', 'turno.document:id,folio,asunto'])
        );
    }

    /**
     * Descarga del PDF del volante (RF-33).
     */
    public function pdf(Request $request, Volante $volante): StreamedResponse
    {
        $this->authorize('documents.view');

        $volante->loadMissing('turno');

        abort_unless(
            $this->alcance->puedeVerTurno($request->user(), $volante->turno),
            403,
            'No tiene acceso a este volante.'
        );

        $disk = Storage::disk(config('filesystems.default'));

        abort_unless($disk->exists($volante->path), 404);

        $folio = $volante->turno?->document?->folio ?? $volante->id;

        return $disk->response($volante->path, 'volante-'.$folio.'-v'.$volante->version.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="volante-'.$folio.'-v'.$volante->version.'.pdf"',
        ]);
    }
}
