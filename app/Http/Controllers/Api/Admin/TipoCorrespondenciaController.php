<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTipoCorrespondenciaRequest;
use App\Http\Requests\UpdateTipoCorrespondenciaRequest;
use App\Http\Resources\TipoCorrespondenciaResource;
use App\Models\TipoCorrespondencia;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TipoCorrespondenciaController extends Controller
{
    public function __construct(private AuditService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = TipoCorrespondencia::query()->orderBy('nombre');

        if (! $request->boolean('todas')) {
            $query->where('activo', true);
        }

        return TipoCorrespondenciaResource::collection($query->get());
    }

    public function store(StoreTipoCorrespondenciaRequest $request): TipoCorrespondenciaResource
    {
        $tipo = TipoCorrespondencia::create(array_merge(['activo' => true], $request->validated()));

        $this->auditoria->registrar($request->user(), 'tipo_correspondencia.creado', $tipo, null, $tipo->toArray(), $request);

        return new TipoCorrespondenciaResource($tipo);
    }

    public function update(UpdateTipoCorrespondenciaRequest $request, TipoCorrespondencia $tipo): TipoCorrespondenciaResource
    {
        $old = $tipo->toArray();

        $tipo->update($request->validated());

        $this->auditoria->registrar($request->user(), 'tipo_correspondencia.actualizado', $tipo, $old, $tipo->toArray(), $request);

        return new TipoCorrespondenciaResource($tipo);
    }

    public function destroy(Request $request, TipoCorrespondencia $tipo): Response
    {
        $old = $tipo->toArray();

        $tipo->delete();

        $this->auditoria->registrar($request->user(), 'tipo_correspondencia.eliminado', $tipo, $old, null, $request);

        return response()->noContent();
    }
}
