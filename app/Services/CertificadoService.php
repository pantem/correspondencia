<?php

namespace App\Services;

use App\Models\Certificado;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CertificadoService
{
    public function __construct(private AuditService $auditoria) {}

    /**
     * Emite un certificado nuevo y devuelve el PIN de activación en claro una
     * sola vez. El PIN nunca se persiste: el administrador lo entrega al
     * usuario por un canal seguro.
     *
     * @return array{certificado: Certificado, pin_activacion: string}
     */
    public function emitir(
        User $usuario,
        User $admin,
        ?int $diasVigencia = null,
        ?string $pinActivacion = null,
        ?Request $request = null,
    ): array {
        $yaTieneCertificado = $usuario->certificados()
            ->whereNull('revocado_at')
            ->exists();

        if ($yaTieneCertificado) {
            throw ValidationException::withMessages([
                'user_id' => ['El usuario ya cuenta con un certificado. Use la opción de renovar.'],
            ]);
        }

        return $this->crear(
            $usuario,
            $admin,
            $diasVigencia,
            $pinActivacion,
            'certificado.emitido',
            $request,
        );
    }

    /**
     * Renueva el certificado: revoca los anteriores y emite uno nuevo con un
     * PIN de activación distinto. La contraseña de acceso del usuario nunca
     * participa en el proceso.
     *
     * @return array{certificado: Certificado, pin_activacion: string}
     */
    public function renovar(
        Certificado $anterior,
        User $admin,
        ?int $diasVigencia = null,
        ?string $pinActivacion = null,
        ?Request $request = null,
    ): array {
        $this->revocarVigentesDe($anterior->user, $admin, $request);

        return $this->crear(
            $anterior->user,
            $admin,
            $diasVigencia,
            $pinActivacion,
            'certificado.renovado',
            $request,
        );
    }

    /**
     * El usuario define su PIN de firma en el primer uso. Se descifra el
     * contenedor con el PIN de activación, se vuelve a cifrar con el PIN
     * elegido y se sobrescribe el archivo.
     */
    public function activar(
        Certificado $certificado,
        User $usuario,
        string $pinActivacion,
        string $pinFirma,
        ?Request $request = null,
    ): Certificado {
        if ($certificado->revocado_at !== null) {
            abort(409, 'El certificado está revocado. Solicite uno nuevo al administrador.');
        }

        if ($certificado->valido_hasta->isPast()) {
            abort(409, 'El certificado está vencido. Solicite una renovación al administrador.');
        }

        if ($certificado->activado_at !== null) {
            abort(409, 'El certificado ya fue activado.');
        }

        $disk = $this->disk();
        $contenido = $disk->get($certificado->path);

        if ($contenido === null) {
            abort(409, 'El archivo del certificado no está disponible. Solicite una renovación.');
        }

        $lectura = [];

        try {
            $ok = openssl_pkcs12_read($contenido, $lectura, $pinActivacion);
            $this->limpiarErroresOpenSsl();

            if (! $ok || ! isset($lectura['cert'], $lectura['pkey'])) {
                throw ValidationException::withMessages([
                    'pin_activacion' => ['El PIN de activación no es correcto.'],
                ]);
            }

            $reempaquetado = '';
            $ok = openssl_pkcs12_export(
                $lectura['cert'],
                $reempaquetado,
                $lectura['pkey'],
                $pinFirma,
                ['friendly_name' => $certificado->serial],
            );
            $this->limpiarErroresOpenSsl();

            if (! $ok || ! $disk->put($certificado->path, $reempaquetado)) {
                throw new RuntimeException('No se pudo proteger el certificado con el nuevo PIN.');
            }
        } finally {
            unset($lectura, $contenido, $reempaquetado);
        }

        $certificado->update(['activado_at' => now()]);

        $this->auditoria->registrar(
            $usuario,
            'certificado.activado',
            $certificado,
            null,
            ['activado_at' => $certificado->activado_at?->toIso8601String()],
            $request,
        );

        return $certificado->fresh();
    }

    public function revocar(
        Certificado $certificado,
        User $admin,
        ?string $motivo = null,
        ?Request $request = null,
    ): Certificado {
        if ($certificado->revocado_at !== null) {
            abort(409, 'El certificado ya está revocado.');
        }

        $certificado->update([
            'revocado_at' => now(),
            'motivo_revocacion' => $motivo,
        ]);

        $disk = $this->disk();

        if ($certificado->path !== '' && $disk->exists($certificado->path)) {
            $disk->delete($certificado->path);
        }

        $this->auditoria->registrar(
            $admin,
            'certificado.revocado',
            $certificado,
            null,
            [
                'revocado_at' => $certificado->revocado_at?->toIso8601String(),
                'motivo' => $motivo,
            ],
            $request,
        );

        return $certificado->fresh();
    }

    public function certificadoActivo(User $usuario): ?Certificado
    {
        return $usuario->certificados()
            ->whereNull('revocado_at')
            ->whereNotNull('activado_at')
            ->where('valido_hasta', '>=', now())
            ->latest('id')
            ->first();
    }

    public function certificadoPendienteActivacion(User $usuario): ?Certificado
    {
        return $usuario->certificados()
            ->whereNull('revocado_at')
            ->whereNull('activado_at')
            ->latest('id')
            ->first();
    }

    /**
     * Descifra la llave privada en memoria, firma el payload con SHA-256 y
     * libera inmediatamente el material sensible.
     */
    public function firmarPayload(Certificado $certificado, string $pinFirma, string $payload): string
    {
        $contenido = $this->disk()->get($certificado->path);

        if ($contenido === null) {
            abort(409, 'El archivo del certificado no está disponible. Solicite una renovación.');
        }

        $lectura = [];

        try {
            $ok = openssl_pkcs12_read($contenido, $lectura, $pinFirma);
            $this->limpiarErroresOpenSsl();

            if (! $ok || ! isset($lectura['pkey'])) {
                throw ValidationException::withMessages([
                    'pin' => ['El PIN de firma no es correcto.'],
                ]);
            }

            $firma = '';
            $ok = openssl_sign($payload, $firma, $lectura['pkey'], OPENSSL_ALGO_SHA256);
            $this->limpiarErroresOpenSsl();

            if (! $ok) {
                throw new RuntimeException('No se pudo generar la firma digital.');
            }

            return base64_encode($firma);
        } finally {
            unset($lectura, $contenido, $firma);
        }
    }

    public function verificarFirma(Certificado $certificado, string $payload, string $firmaDigital): bool
    {
        $llavePublica = openssl_pkey_get_public($certificado->certificado_pem);

        if ($llavePublica === false) {
            $this->limpiarErroresOpenSsl();

            return false;
        }

        try {
            $firma = base64_decode($firmaDigital, true);

            if ($firma === false) {
                return false;
            }

            $resultado = openssl_verify($payload, $firma, $llavePublica, OPENSSL_ALGO_SHA256);
            $this->limpiarErroresOpenSsl();

            return $resultado === 1;
        } finally {
            unset($llavePublica, $firma);
        }
    }

    /**
     * @return array{p12: string, pem: string, serial: string, fingerprint: string, subject: string}
     */
    private function generarMaterial(User $usuario, string $pinActivacion, int $diasVigencia): array
    {
        $config = $this->opensslConfig();

        $llavePrivada = openssl_pkey_new($config);

        if ($llavePrivada === false) {
            $this->limpiarErroresOpenSsl();

            throw new RuntimeException('No se pudo generar el par de llaves del certificado.');
        }

        try {
            $solicitud = openssl_csr_new($this->nombreDistinguido($usuario), $llavePrivada, $config);

            if ($solicitud === false) {
                $this->limpiarErroresOpenSsl();

                throw new RuntimeException('No se pudo generar la solicitud del certificado.');
            }

            $serial = random_int(1, 2_000_000_000);
            $certificadoX509 = openssl_csr_sign($solicitud, null, $llavePrivada, $diasVigencia, $config, $serial);

            if ($certificadoX509 === false) {
                $this->limpiarErroresOpenSsl();

                throw new RuntimeException('No se pudo firmar el certificado.');
            }

            $p12 = '';
            $ok = openssl_pkcs12_export(
                $certificadoX509,
                $p12,
                $llavePrivada,
                $pinActivacion,
                ['friendly_name' => (string) $serial],
            );
            $this->limpiarErroresOpenSsl();

            if (! $ok) {
                throw new RuntimeException('No se pudo empaquetar el certificado PKCS#12.');
            }

            $pem = '';
            openssl_x509_export($certificadoX509, $pem);

            $datos = openssl_x509_parse($certificadoX509);
            $serialHex = $datos['serialNumberHex'] ?? (string) $serial;
            $fingerprint = openssl_x509_fingerprint($certificadoX509, 'sha256') ?: '';

            return [
                'p12' => $p12,
                'pem' => $pem,
                'serial' => (string) $serialHex,
                'fingerprint' => (string) $fingerprint,
                'subject' => $this->sujetoLegible($usuario),
            ];
        } finally {
            unset($llavePrivada, $solicitud, $certificadoX509, $p12, $pem);
        }
    }

    /**
     * @return array{certificado: Certificado, pin_activacion: string}
     */
    private function crear(
        User $usuario,
        User $admin,
        ?int $diasVigencia,
        ?string $pinActivacion,
        string $accion,
        ?Request $request,
    ): array {
        $dias = max(1, min($diasVigencia ?? (int) config('certificados.dias_vigencia', 365), 3650));
        $pin = $pinActivacion !== null && trim($pinActivacion) !== ''
            ? $pinActivacion
            : $this->generarPinActivacion();

        $material = $this->generarMaterial($usuario, $pin, $dias);

        $path = sprintf('certificados/%d/%s.p12', $usuario->id, $material['serial']);

        if (! $this->disk()->put($path, $material['p12'])) {
            throw new RuntimeException('No se pudo guardar el certificado en el almacenamiento privado.');
        }

        $certificado = Certificado::create([
            'user_id' => $usuario->id,
            'serial' => $material['serial'],
            'subject' => $material['subject'],
            'fingerprint' => $material['fingerprint'],
            'algoritmo' => 'SHA-256',
            'certificado_pem' => $material['pem'],
            'path' => $path,
            'valido_desde' => now(),
            'valido_hasta' => now()->addDays($dias),
            'emitido_por' => $admin->id,
        ]);

        $this->auditoria->registrar(
            $admin,
            $accion,
            $certificado,
            null,
            [
                'serial' => $certificado->serial,
                'fingerprint' => $certificado->fingerprint,
                'valido_hasta' => $certificado->valido_hasta?->toIso8601String(),
            ],
            $request,
        );

        unset($material);

        return ['certificado' => $certificado, 'pin_activacion' => $pin];
    }

    private function revocarVigentesDe(User $usuario, User $admin, ?Request $request): void
    {
        $usuario->certificados()
            ->whereNull('revocado_at')
            ->get()
            ->each(fn (Certificado $certificado) => $this->revocar(
                $certificado,
                $admin,
                'Renovación de certificado',
                $request,
            ));
    }

    private function generarPinActivacion(): string
    {
        return strtoupper(bin2hex(random_bytes(6)));
    }

    /**
     * @return array<string, mixed>
     */
    private function opensslConfig(): array
    {
        $config = [
            'private_key_bits' => (int) config('certificados.key_bits', 2048),
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'digest_alg' => 'sha256',
        ];

        $rutas = array_filter([
            config('certificados.openssl_config'),
            getenv('OPENSSL_CONF') ?: null,
            PHP_OS_FAMILY === 'Windows' ? dirname(PHP_BINARY).'/extras/ssl/openssl.cnf' : null,
            '/etc/ssl/openssl.cnf',
            '/usr/local/ssl/openssl.cnf',
        ]);

        foreach ($rutas as $ruta) {
            if (is_string($ruta) && is_file($ruta)) {
                $config['config'] = $ruta;

                break;
            }
        }

        return $config;
    }

    /**
     * @return array<string, string>
     */
    private function nombreDistinguido(User $usuario): array
    {
        return [
            'commonName' => $usuario->name,
            'emailAddress' => $usuario->email,
            'organizationName' => 'Comision para la Reconstruccion de la Ciudad de Mexico',
            'organizationalUnitName' => 'SICORE - Sistema Integral de Correspondencia y Registro',
        ];
    }

    private function sujetoLegible(User $usuario): string
    {
        return sprintf(
            'CN=%s, emailAddress=%s, O=Comision para la Reconstruccion de la Ciudad de Mexico',
            $usuario->name,
            $usuario->email,
        );
    }

    private function disk(): Filesystem
    {
        return Storage::disk((string) config('certificados.disk', 'local'));
    }

    private function limpiarErroresOpenSsl(): void
    {
        while (openssl_error_string() !== false) {
            // Vacía la cola de errores para no filtrar detalles criptográficos.
        }
    }
}
