<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProcedenciaRequest;
use App\Http\Requests\UpdateProcedenciaRequest;
use App\Http\Resources\ProcedenciaResource;
use App\Models\Procedencia;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProcedenciaController extends Controller
{
    public function __construct(private AuditService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Procedencia::query()->orderBy('nombre');

        if (! $request->boolean('todas')) {
            $query->where('activo', true);
        }

        return ProcedenciaResource::collection($query->get());
    }

    public function store(StoreProcedenciaRequest $request): ProcedenciaResource
    {
        $procedencia = Procedencia::create(array_merge(['activo' => true], $request->validated()));

        $this->auditoria->registrar(
            $request->user(),
            'procedencia.creada',
            $procedencia,
            null,
            $procedencia->toArray(),
            $request,
        );

        return new ProcedenciaResource($procedencia);
    }

    public function update(UpdateProcedenciaRequest $request, Procedencia $procedencia): ProcedenciaResource
    {
        $old = $procedencia->toArray();

        $procedencia->update($request->validated());

        $this->auditoria->registrar(
            $request->user(),
            'procedencia.actualizada',
            $procedencia,
            $old,
            $procedencia->toArray(),
            $request,
        );

        return new ProcedenciaResource($procedencia);
    }

    public function destroy(Request $request, Procedencia $procedencia): Response
    {
        $old = $procedencia->toArray();

        $procedencia->delete();

        $this->auditoria->registrar(
            $request->user(),
            'procedencia.eliminada',
            $procedencia,
            $old,
            null,
            $request,
        );

        return response()->noContent();
    }
}
