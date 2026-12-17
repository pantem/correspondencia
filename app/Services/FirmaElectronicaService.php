<?php

namespace App\Services;

use App\Models\FirmaElectronica;
use App\Models\Movimiento;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FirmaElectronicaService
{
    public function __construct(
        private CertificadoService $certificados,
        private AlcanceAsistentes $alcance,
        private AuditService $auditoria,
    ) {}

    /**
     * Regla de negocio para mostrar la acción: el usuario debe ser asistente
     * activo del titular al que fue turnado el movimiento, el movimiento debe
     * tener un volante y aún no debe estar firmado.
     */
    public function puedeFirmar(User $usuario, Movimiento $movimiento): bool
    {
        return $this->puedeParticipar($usuario, $movimiento) && ! $this->firmado($movimiento);
    }

    public function puedeParticipar(User $usuario, Movimiento $movimiento): bool
    {
        $tieneVolante = $movimiento->relationLoaded('volantes')
            ? $movimiento->volantes->isNotEmpty()
            : $movimiento->volantes()->exists();

        if (! $tieneVolante) {
            return false;
        }

        $movimiento->loadMissing([
            'turno.responsable.titular',
            'turno.responsable.titularComoResponsable',
        ]);

        return $this->alcance->esAsistenteDelTitularDelTurno($usuario, $movimiento->turno);
    }

    public function firmado(Movimiento $movimiento): bool
    {
        return $movimiento->relationLoaded('firmaElectronica')
            ? $movimiento->firmaElectronica !== null
            : $movimiento->firmaElectronica()->exists();
    }

    public function firmar(Movimiento $movimiento, User $usuario, string $pinFirma, ?Request $request = null): FirmaElectronica
    {
        if (! $this->puedeParticipar($usuario, $movimiento)) {
            abort(403, 'Solo un asistente del titular al que fue turnado el volante puede firmarlo.');
        }

        return DB::transaction(function () use ($movimiento, $usuario, $pinFirma, $request): FirmaElectronica {
            /** @var Movimiento $bloqueado */
            $bloqueado = Movimiento::query()
                ->with([
                    'turno.responsable.titular',
                    'turno.responsable.titularComoResponsable',
                ])
                ->lockForUpdate()
                ->findOrFail($movimiento->getKey());

            if ($this->firmado($bloqueado)) {
                abort(409, 'El volante ya cuenta con una firma electrónica registrada.');
            }

            $certificado = $this->certificados->certificadoActivo($usuario);

            if ($certificado === null) {
                abort(409, 'No cuenta con un certificado vigente y activado. Solicite al administrador que emita o renueve su certificado.');
            }

            $payload = $this->construirPayload($bloqueado, $usuario);
            $hashVolante = hash('sha256', $payload);
            $firmaDigital = $this->certificados->firmarPayload($certificado, $pinFirma, $payload);
            $titular = $this->alcance->titularDelTurno($bloqueado->turno);

            try {
                $registro = FirmaElectronica::create([
                    'movimiento_id' => $bloqueado->id,
                    'firmante_user_id' => $usuario->id,
                    'titular_id' => $titular?->id,
                    'certificado_id' => $certificado->id,
                    'serial' => $certificado->serial,
                    'algoritmo' => 'SHA-256',
                    'hash_volante' => $hashVolante,
                    'payload' => $payload,
                    'firma_digital' => $firmaDigital,
                    'fecha_firma' => now(),
                    'ip_address' => $request?->ip(),
                    'user_agent' => $request?->userAgent(),
                ]);
            } catch (QueryException $e) {
                $sqlState = $e->errorInfo[0] ?? $e->getCode();

                if (in_array($sqlState, ['23000', '23505'], true)) {
                    abort(409, 'El volante ya cuenta con una firma electrónica registrada.');
                }

                throw $e;
            }

            $this->auditoria->registrar(
                $usuario,
                'volante.firmado',
                $registro,
                null,
                [
                    'movimiento_id' => $bloqueado->id,
                    'serial' => $certificado->serial,
                    'hash_volante' => $hashVolante,
                    'algoritmo' => 'SHA-256',
                ],
                $request,
            );

            return $registro->load([
                'firmante:id,name',
                'titular:id,nombre,area_id',
                'titular.area:id,nombre,siglas',
                'certificado',
            ]);
        });
    }

    public function verificar(FirmaElectronica $firma): bool
    {
        if ($firma->certificado === null || ! hash_equals(hash('sha256', $firma->payload), $firma->hash_volante)) {
            return false;
        }

        return $this->certificados->verificarFirma(
            $firma->certificado,
            $firma->payload,
            $firma->firma_digital,
        );
    }

    /**
     * Payload canónico que se firma. Incluye los datos del movimiento y del
     * volante vigente para ligar criptográficamente la firma al documento.
     */
    public function construirPayload(Movimiento $movimiento, User $usuario): string
    {
        $movimiento->loadMissing([
            'turno.document:id,folio,asunto',
            'turno.areaDestino:id,nombre,siglas',
            'turno.responsable:id,name',
            'volantes',
        ]);

        $volante = $movimiento->volantes->sortByDesc('version')->first();

        $datos = [
            'tipo' => 'firma_volante_electronico',
            'movimiento_id' => $movimiento->id,
            'tipo_movimiento' => $movimiento->tipo?->value ?? $movimiento->tipo,
            'fecha_movimiento' => $movimiento->fecha?->toIso8601String(),
            'turno_id' => $movimiento->turno_id,
            'documento' => [
                'folio' => $movimiento->turno?->document?->folio,
                'asunto' => $movimiento->turno?->document?->asunto,
            ],
            'area_destino' => $movimiento->turno?->areaDestino?->nombre,
            'responsable' => $movimiento->turno?->responsable?->name,
            'firmante' => [
                'user_id' => $usuario->id,
                'nombre' => $usuario->name,
                'titular_id' => $usuario->titular_id,
            ],
            'volante' => $volante === null ? null : [
                'id' => $volante->id,
                'version' => $volante->version,
                'sha256' => $volante->sha256,
                'emitido_at' => $volante->emitido_at?->toIso8601String(),
            ],
            'firmado_at' => now()->toIso8601String(),
        ];

        return (string) json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }
}
