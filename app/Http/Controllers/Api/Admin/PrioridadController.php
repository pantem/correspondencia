<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePrioridadRequest;
use App\Http\Requests\UpdatePrioridadRequest;
use App\Http\Resources\PrioridadResource;
use App\Models\Prioridad;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PrioridadController extends Controller
{
    public function __construct(private AuditService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Prioridad::query()->orderBy('nombre');

        if (! $request->boolean('todas')) {
            $query->where('activo', true);
        }

        return PrioridadResource::collection($query->get());
    }

    public function store(StorePrioridadRequest $request): PrioridadResource
    {
        $prioridad = Prioridad::create(array_merge(['activo' => true], $request->validated()));

        $this->auditoria->registrar($request->user(), 'prioridad.creada', $prioridad, null, $prioridad->toArray(), $request);

        return new PrioridadResource($prioridad);
    }

    public function update(UpdatePrioridadRequest $request, Prioridad $prioridad): PrioridadResource
    {
        $old = $prioridad->toArray();

        $prioridad->update($request->validated());

        $this->auditoria->registrar($request->user(), 'prioridad.actualizada', $prioridad, $old, $prioridad->toArray(), $request);

        return new PrioridadResource($prioridad);
    }

    public function destroy(Request $request, Prioridad $prioridad): Response
    {
        $old = $prioridad->toArray();

        $prioridad->delete();

        $this->auditoria->registrar($request->user(), 'prioridad.eliminada', $prioridad, $old, null, $request);

        return response()->noContent();
    }
}
