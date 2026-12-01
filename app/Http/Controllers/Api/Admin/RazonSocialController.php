<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRazonSocialRequest;
use App\Http\Requests\UpdateRazonSocialRequest;
use App\Http\Resources\RazonSocialResource;
use App\Models\RazonSocial;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RazonSocialController extends Controller
{
    public function __construct(private AuditService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = RazonSocial::query()->orderBy('nombre');

        if (! $request->boolean('todas')) {
            $query->where('activo', true);
        }

        return RazonSocialResource::collection($query->get());
    }

    public function store(StoreRazonSocialRequest $request): RazonSocialResource
    {
        $razon = RazonSocial::create(array_merge(['activo' => true], $request->validated()));

        $this->auditoria->registrar($request->user(), 'razon_social.creada', $razon, null, $razon->toArray(), $request);

        return new RazonSocialResource($razon);
    }

    public function update(UpdateRazonSocialRequest $request, RazonSocial $razonSocial): RazonSocialResource
    {
        $old = $razonSocial->toArray();

        $razonSocial->update($request->validated());

        $this->auditoria->registrar($request->user(), 'razon_social.actualizada', $razonSocial, $old, $razonSocial->toArray(), $request);

        return new RazonSocialResource($razonSocial);
    }

    public function destroy(Request $request, RazonSocial $razonSocial): Response
    {
        $old = $razonSocial->toArray();

        $razonSocial->delete();

        $this->auditoria->registrar($request->user(), 'razon_social.eliminada', $razonSocial, $old, null, $request);

        return response()->noContent();
    }
}
