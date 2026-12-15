<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private AuditService $auditoria) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', $request->string('email')->lower()->toString())
            ->first();

        if (! $user || ! $user->activo || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas no son correctas.'],
            ]);
        }

        $token = $user->createToken('spa')->plainTextToken;

        $this->auditoria->registrar($user, 'auth.login', $user, null, null, $request);

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => new UserResource($user->load([
                    'roles.permissions',
                    'titularComoResponsable:id,user_id,area_id',
                    'ultimoCertificado',
                ])),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['data' => ['message' => 'Sesión cerrada.']]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource(
            $request->user()->load([
                'roles.permissions',
                'titularComoResponsable:id,user_id,area_id',
                'ultimoCertificado',
            ])
        );
    }
}
