<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RenovarCertificadoRequest;
use App\Http\Requests\RevocarCertificadoRequest;
use App\Http\Requests\StoreCertificadoRequest;
use App\Http\Resources\CertificadoResource;
use App\Http\Resources\UserResource;
use App\Models\Certificado;
use App\Models\User;
use App\Services\CertificadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CertificadoController extends Controller
{
    public function __construct(private CertificadoService $certificados) {}

    /**
     * Usuarios con su certificado más reciente y su estado calculado.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('admin.certificates');

        $query = User::query()
            ->with([
                'roles:id,name,slug',
                'area:id,nombre,siglas',
                'titular:id,user_id,nombre,area_id',
                'titular.area:id,nombre,siglas',
                'ultimoCertificado.emitidoPor:id,name',
            ])
            ->orderBy('name');

        if ($request->filled('buscar')) {
            $busqueda = '%'.$request->string('buscar')->toString().'%';

            $query->where(fn ($usuarios) => $usuarios
                ->where('name', 'like', $busqueda)
                ->orWhere('email', 'like', $busqueda)
                ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'like', $busqueda))
                ->orWhereHas('area', fn ($areas) => $areas->where('nombre', 'like', $busqueda)));
        }

        return UserResource::collection(
            $query->paginate(15)->withQueryString()
        );
    }

    public function store(StoreCertificadoRequest $request): JsonResponse
    {
        $this->authorize('admin.certificates');

        $usuario = User::query()->findOrFail($request->integer('user_id'));

        $resultado = $this->certificados->emitir(
            $usuario,
            $request->user(),
            $request->filled('dias_vigencia') ? $request->integer('dias_vigencia') : null,
            $request->input('pin_activacion'),
            $request,
        );

        return $this->respuestaConPin($resultado, 201);
    }

    public function renovar(RenovarCertificadoRequest $request, Certificado $certificado): JsonResponse
    {
        $this->authorize('admin.certificates');

        $resultado = $this->certificados->renovar(
            $certificado,
            $request->user(),
            $request->filled('dias_vigencia') ? $request->integer('dias_vigencia') : null,
            $request->input('pin_activacion'),
            $request,
        );

        return $this->respuestaConPin($resultado, 201);
    }

    public function revocar(RevocarCertificadoRequest $request, Certificado $certificado): CertificadoResource
    {
        $this->authorize('admin.certificates');

        $revocado = $this->certificados->revocar(
            $certificado,
            $request->user(),
            $request->string('motivo')->toString(),
            $request,
        );

        return new CertificadoResource($revocado->load(['user', 'emitidoPor:id,name']));
    }

    /**
     * @param  array{certificado: Certificado, pin_activacion: string}  $resultado
     */
    private function respuestaConPin(array $resultado, int $estado): JsonResponse
    {
        return response()->json([
            'data' => new CertificadoResource(
                $resultado['certificado']->load(['user', 'emitidoPor:id,name'])
            ),
            'pin_activacion' => $resultado['pin_activacion'],
            'mensaje' => 'Entregue este PIN de activación al usuario por un canal seguro. No se volverá a mostrar.',
        ], $estado);
    }
}
