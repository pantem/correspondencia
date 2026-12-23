<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Certificado;
use App\Models\FirmaElectronica;
use App\Models\Movimiento;
use App\Models\Role;
use App\Models\Titular;
use App\Models\Turno;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FirmaElectronicaTest extends TestCase
{
    use RefreshDatabase;

    private const PIN_FIRMA = 'Firma-123456';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
    }

    private function userConRol(string $rol): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $rol)->firstOrFail());

        return $user;
    }

    private function admin(): User
    {
        return $this->userConRol('admin');
    }

    private function oficialia(): User
    {
        return $this->userConRol('oficialia');
    }

    /**
     * @return array{0: Titular, 1: User, 2: User}
     */
    private function crearGrupo(): array
    {
        $titular = Titular::factory()->create();
        $titularUser = User::factory()->create(['area_id' => $titular->area_id]);
        $titularUser->roles()->attach(Role::query()->where('slug', 'responsable')->firstOrFail());
        $titular->update(['user_id' => $titularUser->id]);

        $asistente = User::factory()->create([
            'titular_id' => $titular->id,
            'activo' => true,
        ]);
        $asistente->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        return [$titular, $titularUser, $asistente];
    }

    /**
     * @return array{id: int, pin: string, serial: string}
     */
    private function emitirCertificado(User $usuario, int $diasVigencia = 365): array
    {
        Sanctum::actingAs($this->admin());

        $response = $this->postJson('/api/admin/certificados', [
            'user_id' => $usuario->id,
            'dias_vigencia' => $diasVigencia,
        ])->assertCreated();

        return [
            'id' => $response->json('data.id'),
            'pin' => $response->json('pin_activacion'),
            'serial' => $response->json('data.serial'),
        ];
    }

    private function activarCertificado(User $usuario, string $pinActivacion, string $pinFirma = self::PIN_FIRMA): void
    {
        Sanctum::actingAs($usuario);

        $this->postJson('/api/certificados/activar', [
            'pin_activacion' => $pinActivacion,
            'pin_firma' => $pinFirma,
            'pin_firma_confirmation' => $pinFirma,
        ])->assertOk()->assertJsonPath('data.esta_activo', true);
    }

    private function crearTurnoPara(User $responsable): Turno
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => now()->subDay()->toDateString(),
            'asunto' => 'Solicitud de firma electrónica',
        ])->assertCreated()->json('data.folio');

        $turnoId = $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [
                [
                    'area_id' => $responsable->area_id,
                    'tipo_asignacion' => 'atencion',
                    'instrucciones' => 'Revisar y firmar',
                    'responsable_id' => $responsable->id,
                ],
            ],
        ])->assertCreated()->json('data.0.id');

        return Turno::query()->findOrFail($turnoId);
    }

    private function movimientoTurnado(Turno $turno): Movimiento
    {
        return $turno->movimientos()->where('tipo', 'turnado')->firstOrFail();
    }

    public function test_admin_emite_certificado_sin_persistir_el_pin_de_activacion(): void
    {
        $usuario = User::factory()->create();

        $certificado = $this->emitirCertificado($usuario);

        $this->assertNotEmpty($certificado['pin']);
        $this->assertDatabaseHas('certificados', [
            'id' => $certificado['id'],
            'user_id' => $usuario->id,
            'activado_at' => null,
            'revocado_at' => null,
        ]);

        $model = Certificado::query()->findOrFail($certificado['id']);
        Storage::disk('local')->assertExists($model->path);
        $this->assertArrayNotHasKey('pin', $model->toArray());
        $this->assertFalse(Schema::hasColumn('certificados', 'pin'));
        $this->assertFalse(Schema::hasColumn('certificados', 'password'));
    }

    public function test_usuario_ve_certificado_pendiente_en_su_sesion_y_lo_activa_desde_el_inicio(): void
    {
        $usuario = User::factory()->create();
        $certificado = $this->emitirCertificado($usuario);

        Sanctum::actingAs($usuario);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.certificado.id', $certificado['id'])
            ->assertJsonPath('data.certificado.estado', 'pendiente_activacion');

        $this->activarCertificado($usuario, $certificado['pin']);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.certificado.estado', 'vigente');
    }

    public function test_usuario_activa_certificado_y_pkcs12_se_recifra_con_su_pin_de_firma(): void
    {
        $usuario = User::factory()->create();
        $certificado = $this->emitirCertificado($usuario);

        $this->activarCertificado($usuario, $certificado['pin']);

        $model = Certificado::query()->findOrFail($certificado['id']);
        $this->assertNotNull($model->activado_at);

        $contenido = Storage::disk('local')->get($model->path);
        $leido = [];

        $this->assertTrue(openssl_pkcs12_read($contenido, $leido, self::PIN_FIRMA));
        $this->flushOpenSslErrors();

        $this->assertFalse(openssl_pkcs12_read($contenido, $leido, $certificado['pin']));
        $this->flushOpenSslErrors();
    }

    public function test_asistente_del_titular_firma_el_volante_y_registra_evidencia(): void
    {
        [$titular, $titularUser, $asistente] = $this->crearGrupo();
        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($asistente);

        $response = $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', [
            'pin' => self::PIN_FIRMA,
        ])->assertCreated()
            ->assertJsonPath('data.firmante_user_id', $asistente->id)
            ->assertJsonPath('data.titular_id', $titular->id)
            ->assertJsonPath('data.titular.area.id', $titular->area->id)
            ->assertJsonPath('data.titular.area.nombre', $titular->area->nombre)
            ->assertJsonPath('data.serial', $certificado['serial'])
            ->assertJsonPath('data.algoritmo', 'SHA-256')
            ->assertJsonPath('data.firma_valida', true);

        $firma = FirmaElectronica::query()->where('movimiento_id', $movimiento->id)->firstOrFail();
        $this->assertSame(hash('sha256', $firma->payload), $firma->hash_volante);
        $this->assertSame(64, strlen($firma->hash_volante));
        $this->assertNotNull($firma->ip_address);
        $this->assertNotEmpty($response->json('data.fecha_firma'));
        $this->assertDatabaseHas('audit_logs', ['accion' => 'volante.firmado']);

        $this->getJson('/api/documents/'.$turno->document->folio.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.firma_electronica.serial', $certificado['serial'])
            ->assertJsonPath('data.0.firma_electronica.titular.area.id', $titular->area->id)
            ->assertJsonPath('data.0.firma_electronica.titular.area.siglas', $titular->area->siglas)
            ->assertJsonPath('data.0.firma_electronica.firma_valida', true)
            ->assertJsonPath('data.0.puede_firmar', false);
    }

    public function test_acuse_firmado_se_consulta_como_pdf_desde_movimiento_y_turno(): void
    {
        [$titular, $titularUser, $asistente] = $this->crearGrupo();
        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($asistente);

        $this->get('/api/movimientos/'.$movimiento->id.'/acuse')
            ->assertStatus(409)
            ->assertJsonPath('message', 'El volante aún no ha sido firmado electrónicamente.');
        $this->get('/api/turnos/'.$turno->id.'/acuse')
            ->assertStatus(409)
            ->assertJsonPath('message', 'El volante del turno aún no ha sido firmado electrónicamente.');

        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', [
            'pin' => self::PIN_FIRMA,
        ])->assertCreated();

        $acuseMovimiento = $this->get('/api/movimientos/'.$movimiento->id.'/acuse');
        $acuseMovimiento->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline; filename="acuse-', $acuseMovimiento->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $acuseMovimiento->getContent());

        $acuseTurno = $this->get('/api/turnos/'.$turno->id.'/acuse');
        $acuseTurno->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $acuseTurno->getContent());

        $this->getJson('/api/documents/'.$turno->document->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.firmado', true)
            ->assertJsonPath('data.0.acuse_url', route('turnos.acuse.show', $turno));

        $this->getJson('/api/documents/'.$turno->document->folio.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.acuse_url', route('movimientos.acuse.show', $movimiento));

        $this->getJson('/api/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.firmado', true)
            ->assertJsonPath('data.0.acuse_url', route('turnos.acuse.show', $turno));
    }

    public function test_acuse_firmado_requiere_permiso_y_acceso_al_turno(): void
    {
        [$titular, $titularUser, $asistente] = $this->crearGrupo();
        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($asistente);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', [
            'pin' => self::PIN_FIRMA,
        ])->assertCreated();

        $sinPermiso = User::factory()->create();

        Sanctum::actingAs($sinPermiso);
        $this->get('/api/movimientos/'.$movimiento->id.'/acuse')->assertForbidden();
        $this->get('/api/turnos/'.$turno->id.'/acuse')->assertForbidden();
    }

    public function test_segundo_asistente_ve_el_volante_firmado_y_no_puede_refirmar(): void
    {
        [$titular, $titularUser, $asistente] = $this->crearGrupo();
        $segundoAsistente = User::factory()->create([
            'titular_id' => $titular->id,
            'activo' => true,
        ]);
        $segundoAsistente->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($asistente);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertCreated();

        Sanctum::actingAs($segundoAsistente);

        $this->getJson('/api/documents/'.$turno->document->folio.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.firma_electronica.serial', $certificado['serial'])
            ->assertJsonPath('data.0.puede_firmar', false);

        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertStatus(409);

        $this->assertSame(1, FirmaElectronica::query()->where('movimiento_id', $movimiento->id)->count());
    }

    public function test_usuario_ajeno_y_titular_no_pueden_firmar_el_volante(): void
    {
        [, $titularUser] = $this->crearGrupo();
        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($this->oficialia());
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertForbidden();

        Sanctum::actingAs($titularUser);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertForbidden();

        $this->assertDatabaseCount('firmas_electronicas', 0);
    }

    public function test_certificado_revocado_no_permite_firmar_y_elimina_el_pkcs12(): void
    {
        [, $titularUser, $asistente] = $this->crearGrupo();
        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);
        $path = Certificado::query()->findOrFail($certificado['id'])->path;

        Sanctum::actingAs($this->admin());
        $this->postJson('/api/admin/certificados/'.$certificado['id'].'/revocar', [
            'motivo' => 'Compromiso de la llave privada',
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', 'revocado')
            ->assertJsonPath('data.motivo_revocacion', 'Compromiso de la llave privada');

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('certificados', [
            'id' => $certificado['id'],
            'motivo_revocacion' => 'Compromiso de la llave privada',
        ]);

        Sanctum::actingAs($asistente);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertStatus(409);

        $this->assertDatabaseCount('firmas_electronicas', 0);
    }

    public function test_administracion_de_certificados_requiere_permiso_de_admin(): void
    {
        Sanctum::actingAs($this->oficialia());
        $this->getJson('/api/admin/certificados')->assertForbidden();
        $this->postJson('/api/admin/certificados', [
            'user_id' => User::factory()->create()->id,
        ])->assertForbidden();

        Sanctum::actingAs($this->admin());
        $this->getJson('/api/admin/certificados')->assertOk();
    }

    public function test_renovar_certificado_revoca_el_anterior_y_emite_nuevo_pin(): void
    {
        $usuario = User::factory()->create();
        $anterior = $this->emitirCertificado($usuario);
        $pathAnterior = Certificado::query()->findOrFail($anterior['id'])->path;

        Sanctum::actingAs($this->admin());
        $response = $this->postJson('/api/admin/certificados/'.$anterior['id'].'/renovar', [
            'dias_vigencia' => 365,
        ])->assertCreated();

        $nuevoId = $response->json('data.id');
        $nuevoSerial = $response->json('data.serial');

        $this->assertNotSame($anterior['id'], $nuevoId);
        $this->assertNotSame($anterior['serial'], $nuevoSerial);
        $this->assertNotEmpty($response->json('pin_activacion'));

        $this->assertNotNull(Certificado::query()->findOrFail($anterior['id'])->revocado_at);
        Storage::disk('local')->assertMissing($pathAnterior);
        $this->assertDatabaseHas('certificados', [
            'id' => $nuevoId,
            'user_id' => $usuario->id,
            'activado_at' => null,
            'revocado_at' => null,
        ]);
    }

    public function test_certificado_proximo_a_vencer_expone_estado_por_vencer(): void
    {
        $usuario = User::factory()->create();
        $certificado = $this->emitirCertificado($usuario, 10);
        $this->activarCertificado($usuario, $certificado['pin']);

        Sanctum::actingAs($this->admin());
        $this->getJson('/api/admin/certificados?buscar='.urlencode($usuario->email))
            ->assertOk()
            ->assertJsonPath('data.0.id', $usuario->id)
            ->assertJsonPath('data.0.certificado.estado', 'por_vencer');
    }

    public function test_acuse_fisico_sigue_operativo_despues_de_firmar_electronicamente(): void
    {
        [, $titularUser, $asistente] = $this->crearGrupo();
        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($asistente);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertCreated();

        $pdf = UploadedFile::fake()->createWithContent(
            'acuse.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF"
        );

        Sanctum::actingAs($movimiento->usuarioOrigen);

        $this->post('/api/movimientos/'.$movimiento->id.'/acuse', ['archivo' => $pdf])
            ->assertCreated();

        $movimiento->refresh();
        $this->assertFalse($movimiento->acuse_pendiente);
        $this->assertDatabaseHas('firmas_electronicas', ['movimiento_id' => $movimiento->id]);
    }

    public function test_cualquier_asistente_activo_del_titular_puede_firmar_el_volante_pendiente(): void
    {
        [$titular, $titularUser] = $this->crearGrupo();
        $otroAsistente = User::factory()->create([
            'titular_id' => $titular->id,
            'activo' => true,
        ]);
        $otroAsistente->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        $certificado = $this->emitirCertificado($otroAsistente);
        $this->activarCertificado($otroAsistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($otroAsistente);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertCreated()
            ->assertJsonPath('data.firmante_user_id', $otroAsistente->id)
            ->assertJsonPath('data.titular_id', $titular->id);
    }

    public function test_firma_registrada_sigue_siendo_valida_despues_de_revocar_el_certificado(): void
    {
        [, $titularUser, $asistente] = $this->crearGrupo();
        $certificado = $this->emitirCertificado($asistente);
        $this->activarCertificado($asistente, $certificado['pin']);

        $turno = $this->crearTurnoPara($titularUser);
        $movimiento = $this->movimientoTurnado($turno);

        Sanctum::actingAs($asistente);
        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', ['pin' => self::PIN_FIRMA])
            ->assertCreated();

        Sanctum::actingAs($this->admin());
        $this->postJson('/api/admin/certificados/'.$certificado['id'].'/revocar', [
            'motivo' => 'Renovación anticipada',
        ])->assertOk();

        Sanctum::actingAs($asistente);
        $this->getJson('/api/movimientos/'.$movimiento->id.'/firma')
            ->assertOk()
            ->assertJsonPath('data.serial', $certificado['serial'])
            ->assertJsonPath('data.firma_valida', true);
    }

    public function test_listado_admin_muestra_rol_area_estado_serie_y_vigencia(): void
    {
        $area = Area::factory()->create(['nombre' => 'Dirección de Obras', 'siglas' => 'DO']);
        $usuario = User::factory()->create([
            'name' => 'Usuario de Certificados',
            'area_id' => $area->id,
        ]);
        $usuario->roles()->attach(Role::query()->where('slug', 'area')->firstOrFail());

        $certificado = $this->emitirCertificado($usuario);
        $this->activarCertificado($usuario, $certificado['pin']);

        Sanctum::actingAs($this->admin());
        $response = $this->getJson('/api/admin/certificados?buscar='.urlencode($usuario->email))
            ->assertOk()
            ->assertJsonPath('data.0.name', $usuario->name)
            ->assertJsonPath('data.0.email', $usuario->email)
            ->assertJsonPath('data.0.roles.0.slug', 'area')
            ->assertJsonPath('data.0.area.siglas', 'DO')
            ->assertJsonPath('data.0.certificado.serial', $certificado['serial'])
            ->assertJsonPath('data.0.certificado.estado', 'vigente');

        $this->assertNotNull($response->json('data.0.certificado.valido_desde'));
        $this->assertNotNull($response->json('data.0.certificado.valido_hasta'));
    }

    public function test_revocar_certificado_requiere_motivo(): void
    {
        $usuario = User::factory()->create();
        $certificado = $this->emitirCertificado($usuario);
        $this->activarCertificado($usuario, $certificado['pin']);

        Sanctum::actingAs($this->admin());

        $this->postJson('/api/admin/certificados/'.$certificado['id'].'/revocar')
            ->assertStatus(422)
            ->assertJsonValidationErrors('motivo');

        $this->postJson('/api/admin/certificados/'.$certificado['id'].'/revocar', [
            'motivo' => 'Baja del usuario',
        ])->assertOk();

        $this->assertDatabaseHas('certificados', [
            'id' => $certificado['id'],
            'motivo_revocacion' => 'Baja del usuario',
        ]);
    }

    private function flushOpenSslErrors(): void
    {
        while (openssl_error_string() !== false) {
        }
    }
}
