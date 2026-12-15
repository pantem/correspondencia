<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivarCertificadoRequest;
use App\Http\Resources\CertificadoResource;
use App\Services\CertificadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificadoController extends Controller
{
    public function __construct(private CertificadoService $certificados) {}

    /**
     * Estado del certificado del usuario autenticado, sin exponer el
     * contenedor PKCS#12 ni el material privado.
     */
    public function miCertificado(Request $request): JsonResponse
    {
        $certificado = $request->user()->ultimoCertificado;

        return response()->json([
            'data' => $certificado !== null ? new CertificadoResource($certificado) : null,
        ]);
    }

    /**
     * Primer uso: el usuario define su PIN de firma con el PIN de activación
     * que le entregó el administrador.
     */
    public function activar(ActivarCertificadoRequest $request): CertificadoResource
    {
        $certificado = $this->certificados->certificadoPendienteActivacion($request->user());

        abort_if(
            $certificado === null,
            409,
            'No tiene un certificado pendiente de activación. Solicite uno al administrador.',
        );

        $actualizado = $this->certificados->activar(
            $certificado,
            $request->user(),
            $request->string('pin_activacion')->toString(),
            $request->string('pin_firma')->toString(),
            $request,
        );

        return new CertificadoResource($actualizado->load('user'));
    }
}
