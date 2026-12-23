<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CopiaConocimiento;
use App\Models\Document;
use App\Models\FolioContador;
use App\Models\Movimiento;
use App\Models\Role;
use App\Models\Titular;
use App\Models\Turno;
use App\Models\User;
use App\Models\Volante;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CopiaConocimientoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userConRol(string $rol): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $rol)->firstOrFail());

        return $user;
    }

    private function oficialia(): User
    {
        return $this->userConRol('oficialia');
    }

    private function admin(): User
    {
        return $this->userConRol('admin');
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

        $asistente = User::factory()->create(['titular_id' => $titular->id, 'activo' => true]);
        $asistente->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        return [$titular, $titularUser, $asistente];
    }

    private function crearCopia(): CopiaConocimiento
    {
        Sanctum::actingAs($this->oficialia());

        $this->post('/api/copias-conocimiento', $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated();

        return CopiaConocimiento::query()->firstOrFail();
    }

    /**
     * @return array{pin: string, serial: string}
     */
    private function emitirCertificado(User $usuario): array
    {
        Sanctum::actingAs($this->admin());

        $response = $this->postJson('/api/admin/certificados', [
            'user_id' => $usuario->id,
            'dias_vigencia' => 365,
        ])->assertCreated();

        return [
            'pin' => $response->json('pin_activacion'),
            'serial' => $response->json('data.serial'),
        ];
    }

    private function activarCertificado(User $usuario, string $pinActivacion): void
    {
        Sanctum::actingAs($usuario);

        $this->postJson('/api/certificados/activar', [
            'pin_activacion' => $pinActivacion,
            'pin_firma' => 'Firma-123456',
            'pin_firma_confirmation' => 'Firma-123456',
        ])->assertOk();
    }

    private function pdf(string $nombre = 'copia.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nombre,
            "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF",
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'folio' => '0001-2027',
            'procedencia' => 'Ciudad de México',
            'recepcion_por' => 'correo_fisico',
            'fecha' => now()->toDateString(),
            'dependencia' => 'Secretaría de Obras',
            'remitente' => 'Juan Pérez',
            'cargo' => 'Director de Obra',
            'numero_oficio' => 'SG/1234/2026',
            'asunto' => 'Copia informativa de obra',
            'codigo_vivienda' => 'CV-000123',
            'resumen' => 'Resumen de la copia de conocimiento.',
            'documento' => $this->pdf(),
        ], $overrides);
    }

    public function test_registra_copia_de_conocimiento_con_pdf(): void
    {
        Storage::fake('local');

        Sanctum::actingAs($this->oficialia());

        $response = $this->post('/api/copias-conocimiento', $this->payload(), ['Accept' => 'application/json']);

        $response
            ->assertCreated()
            ->assertJsonPath('data.folio', '0001-2027')
            ->assertJsonPath('data.recepcion_por', 'correo_fisico')
            ->assertJsonPath('data.original_name', 'copia.pdf');

        $this->assertDatabaseHas('copias_conocimiento', [
            'folio' => '0001-2027',
            'procedencia' => 'Ciudad de México',
            'remitente' => 'Juan Pérez',
        ]);

        $copia = CopiaConocimiento::query()->firstOrFail();

        Storage::disk('local')->assertExists($copia->path);
        $this->assertSame(64, strlen($copia->sha256));
        $this->assertDatabaseHas('audit_logs', ['accion' => 'copia.creada']);
    }

    public function test_valida_campos_obligatorios(): void
    {
        Sanctum::actingAs($this->oficialia());

        $this->postJson('/api/copias-conocimiento', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'folio',
                'procedencia',
                'recepcion_por',
                'fecha',
                'dependencia',
                'remitente',
                'cargo',
                'asunto',
                'documento',
            ]);
    }

    public function test_rechaza_folio_duplicado(): void
    {
        CopiaConocimiento::factory()->create(['folio' => '0001-2027']);

        Sanctum::actingAs($this->oficialia());

        $this->post('/api/copias-conocimiento', $this->payload(), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['folio']);
    }

    public function test_rechaza_procedencia_inexistente(): void
    {
        Sanctum::actingAs($this->oficialia());

        $this->post('/api/copias-conocimiento', $this->payload(['procedencia' => 'Inexistente']), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['procedencia']);
    }

    public function test_rechaza_archivo_que_no_es_pdf(): void
    {
        Sanctum::actingAs($this->oficialia());

        $this->post('/api/copias-conocimiento', $this->payload([
            'documento' => UploadedFile::fake()->create('notas.txt', 10, 'text/plain'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['documento']);
    }

    public function test_listado_pagina_de_10(): void
    {
        CopiaConocimiento::factory()->count(12)->create();

        Sanctum::actingAs($this->oficialia());

        $this->getJson('/api/copias-conocimiento')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_listado_se_ordena_por_fecha_descendente(): void
    {
        $antigua = CopiaConocimiento::factory()->create(['fecha' => now()->subMonth()->toDateString()]);
        $reciente = CopiaConocimiento::factory()->create(['fecha' => now()->toDateString()]);

        Sanctum::actingAs($this->oficialia());

        $this->getJson('/api/copias-conocimiento')
            ->assertOk()
            ->assertJsonPath('data.0.id', $reciente->id)
            ->assertJsonPath('data.1.id', $antigua->id);
    }

    public function test_busca_por_folio_asunto_o_remitente(): void
    {
        $buscada = CopiaConocimiento::factory()->create([
            'folio' => '0042-2027',
            'asunto' => 'Obra hidraulica urgente',
            'remitente' => 'Rosa Martínez',
        ]);
        CopiaConocimiento::factory()->create([
            'asunto' => 'Informe contable',
            'remitente' => 'Pedro López',
        ]);

        Sanctum::actingAs($this->oficialia());

        $this->getJson('/api/copias-conocimiento?buscar=0042')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $buscada->id);

        $this->getJson('/api/copias-conocimiento?buscar=hidraulica')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/copias-conocimiento?buscar=Rosa')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_visualiza_y_descarga_el_pdf(): void
    {
        Storage::fake('local');

        $copia = CopiaConocimiento::factory()->create([
            'path' => 'copias-conocimiento/0001-2027/copia.pdf',
            'original_name' => 'copia.pdf',
        ]);
        Storage::disk('local')->put($copia->path, "%PDF-1.4\n%%EOF");

        Sanctum::actingAs($this->oficialia());

        $inline = $this->get('/api/copias-conocimiento/'.$copia->id.'/archivo');
        $inline->assertOk();
        $this->assertStringContainsString('inline', (string) $inline->headers->get('content-disposition'));

        $descarga = $this->get('/api/copias-conocimiento/'.$copia->id.'/descargar');
        $descarga->assertOk();
        $this->assertStringContainsString('attachment', (string) $descarga->headers->get('content-disposition'));
    }

    public function test_archivo_inexistente_devuelve_404(): void
    {
        Storage::fake('local');

        $copia = CopiaConocimiento::factory()->create();

        Sanctum::actingAs($this->oficialia());

        $this->get('/api/copias-conocimiento/'.$copia->id.'/archivo')->assertNotFound();
    }

    public function test_requiere_autenticacion(): void
    {
        $this->getJson('/api/copias-conocimiento')->assertUnauthorized();
    }

    public function test_usuario_sin_permiso_no_puede_registrar(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/copias-conocimiento', $this->payload(), ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_admin_administra_las_procedencias(): void
    {
        Sanctum::actingAs($this->admin());

        $id = $this->postJson('/api/admin/procedencias', ['nombre' => 'Nueva procedencia'])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Nueva procedencia')
            ->json('data.id');

        $this->getJson('/api/admin/procedencias')
            ->assertOk()
            ->assertJsonFragment(['nombre' => 'Nueva procedencia']);

        $this->deleteJson('/api/admin/procedencias/'.$id)->assertNoContent();

        $this->assertDatabaseMissing('procedencias', ['id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'procedencia.eliminada']);
    }

    public function test_no_admin_no_puede_administrar_procedencias(): void
    {
        Sanctum::actingAs($this->oficialia());

        $this->postJson('/api/admin/procedencias', ['nombre' => 'No permitida'])->assertForbidden();
    }

    public function test_admin_turna_copia_solo_como_conocimiento_a_un_titular(): void
    {
        Storage::fake('local');

        [, $titularUser] = $this->crearGrupo();
        $copia = $this->crearCopia();

        Sanctum::actingAs($this->admin());

        $response = $this->postJson('/api/copias-conocimiento/'.$copia->id.'/turnos', [
            'responsable_id' => $titularUser->id,
            'tipo_asignacion' => 'atencion',
            'instrucciones' => 'Para conocimiento del titular.',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.0.tipo_asignacion', 'conocimiento')
            ->assertJsonPath('data.0.responsable.id', $titularUser->id);

        $copia->refresh();

        $this->assertNotNull($copia->document_id);
        $this->assertDatabaseHas('documents', [
            'id' => $copia->document_id,
            'folio' => 'CC-'.$copia->folio,
            'folio_invi' => $copia->folio,
        ]);
        $this->assertSame(
            0,
            (int) (FolioContador::query()->where('anio', now()->year)->value('ultimo_folio') ?? 0),
        );
        $this->assertDatabaseHas('turnos', [
            'document_id' => $copia->document_id,
            'tipo_asignacion' => 'conocimiento',
            'responsable_id' => $titularUser->id,
        ]);
        $this->assertDatabaseHas('movimientos', [
            'tipo' => 'turnado',
            'acuse_pendiente' => true,
        ]);
        $this->assertSame(1, Volante::query()
            ->where('turno_id', Turno::query()->where('document_id', $copia->document_id)->firstOrFail()->id)
            ->count());
        $this->assertDatabaseHas('audit_logs', ['accion' => 'copia.turnada']);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonMissing(['folio_invi' => $copia->folio]);

        $this->getJson('/api/turnos')
            ->assertOk()
            ->assertJsonMissing(['id' => (int) $response->json('data.0.id')]);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.documentos', 0)
            ->assertJsonPath('data.kpis.turnos_pendientes', 0)
            ->assertJsonPath('data.kpis.acuses_pendientes', 0);

        Sanctum::actingAs($this->oficialia());

        $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => now()->toDateString(),
            'asunto' => 'Documento atendible posterior a la copia',
        ])
            ->assertCreated()
            ->assertJsonPath('data.folio', sprintf('0001-%d', now()->year));
    }

    public function test_solo_admin_con_permiso_turnar_puede_turnar_una_copia(): void
    {
        Storage::fake('local');

        [, $titularUser, $asistente] = $this->crearGrupo();
        $copia = $this->crearCopia();

        Sanctum::actingAs($this->oficialia());
        $this->postJson('/api/copias-conocimiento/'.$copia->id.'/turnos', [
            'responsable_id' => $titularUser->id,
        ])->assertForbidden();

        Sanctum::actingAs($asistente);
        $this->postJson('/api/copias-conocimiento/'.$copia->id.'/turnos', [
            'responsable_id' => $titularUser->id,
        ])->assertForbidden();

        $this->assertSame(0, Turno::query()->count());
    }

    public function test_solo_quien_realiza_el_turno_sube_el_acuse_y_el_asistente_firma_en_ambos_historiales(): void
    {
        Storage::fake('local');

        [$titular, $titularUser, $firmante] = $this->crearGrupo();
        $otroAsistente = User::factory()->create(['titular_id' => $titular->id, 'activo' => true]);
        $otroAsistente->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        $certificado = $this->emitirCertificado($firmante);
        $this->activarCertificado($firmante, $certificado['pin']);

        $copia = $this->crearCopia();

        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $this->postJson('/api/copias-conocimiento/'.$copia->id.'/turnos', [
            'responsable_id' => $titularUser->id,
        ])->assertCreated();

        $copia->refresh();
        $documento = Document::query()->findOrFail($copia->document_id);
        $movimiento = Movimiento::query()->where('tipo', 'turnado')->firstOrFail();

        Sanctum::actingAs($otroAsistente);

        $this->getJson('/api/copias-conocimiento')
            ->assertOk()
            ->assertJsonPath('data.0.id', $copia->id)
            ->assertJsonPath('data.0.turnada', true)
            ->assertJsonPath('data.0.acuse_pendiente', true)
            ->assertJsonPath('data.0.firmada', false);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/copias-conocimiento/'.$copia->id.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.id', $movimiento->id)
            ->assertJsonPath('data.0.acuse_pendiente', true)
            ->assertJsonPath('data.0.puede_firmar', true)
            ->assertJsonPath('data.0.puede_subir_acuse', false);

        $this->post('/api/movimientos/'.$movimiento->id.'/acuse', [
            'archivo' => UploadedFile::fake()->createWithContent(
                'acuse.pdf',
                "%PDF-1.4\n%%EOF",
            ),
        ])->assertForbidden();

        Sanctum::actingAs($admin);

        $this->post('/api/movimientos/'.$movimiento->id.'/acuse', [
            'archivo' => UploadedFile::fake()->createWithContent(
                'acuse.pdf',
                "%PDF-1.4\n%%EOF",
            ),
        ])->assertCreated();

        Sanctum::actingAs($firmante);

        $this->postJson('/api/movimientos/'.$movimiento->id.'/firma', [
            'pin' => 'Firma-123456',
        ])->assertCreated()
            ->assertJsonPath('data.serial', $certificado['serial']);

        Sanctum::actingAs($titularUser);

        $this->getJson('/api/copias-conocimiento')
            ->assertOk()
            ->assertJsonPath('data.0.acuse_pendiente', false)
            ->assertJsonPath('data.0.firmada', true);

        $this->getJson('/api/copias-conocimiento/'.$copia->id.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.acuse_pendiente', false)
            ->assertJsonPath('data.0.firma_electronica.serial', $certificado['serial'])
            ->assertJsonPath('data.0.puede_firmar', false);

        $this->getJson('/api/documents/'.$documento->folio.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.firma_electronica.serial', $certificado['serial'])
            ->assertJsonPath('data.0.puede_firmar', false);
    }

    public function test_copia_turnada_no_puede_turnarse_despues_como_atencion(): void
    {
        Storage::fake('local');

        [, $titularUser] = $this->crearGrupo();
        $copia = $this->crearCopia();

        Sanctum::actingAs($this->admin());
        $this->postJson('/api/copias-conocimiento/'.$copia->id.'/turnos', [
            'responsable_id' => $titularUser->id,
        ])->assertCreated();

        $documento = Document::query()->findOrFail($copia->refresh()->document_id);
        $area = Area::factory()->create();

        $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [[
                'area_id' => $area->id,
                'tipo_asignacion' => 'atencion',
                'responsable_id' => $titularUser->id,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['turnos.0.tipo_asignacion']);

        $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [[
                'area_id' => $area->id,
                'tipo_asignacion' => 'conocimiento',
                'responsable_id' => $titularUser->id,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.0.tipo_asignacion', 'conocimiento');
    }

    public function test_admin_ve_y_genera_el_volante_de_la_copia_turnada(): void
    {
        Storage::fake('local');

        [, $titularUser, $asistente] = $this->crearGrupo();
        $copia = $this->crearCopia();

        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $this->postJson('/api/copias-conocimiento/'.$copia->id.'/turnos', [
            'responsable_id' => $titularUser->id,
        ])->assertCreated();

        $turno = Turno::query()->firstOrFail();
        $volante = Volante::query()->where('turno_id', $turno->id)->firstOrFail();

        $historial = $this->getJson('/api/copias-conocimiento/'.$copia->id.'/historial')
            ->assertOk()
            ->assertJsonPath('data.0.volantes.0.id', $volante->id)
            ->assertJsonPath('data.0.volantes.0.version', 1)
            ->assertJsonPath('data.0.volantes.0.emitido_por.id', $admin->id);

        $this->assertNotEmpty($historial->json('data.0.volantes.0.url_pdf'));

        $this->get('/api/volantes/'.$volante->id.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->postJson('/api/turnos/'.$turno->id.'/volantes')
            ->assertCreated()
            ->assertJsonPath('data.version', 2);

        $documentoFolio = $copia->refresh()->document->folio;

        $this->get('/api/documents/'.$documentoFolio.'/volantes/general/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        Sanctum::actingAs($asistente);

        $this->get('/api/volantes/'.$volante->id.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get('/api/documents/'.$documentoFolio.'/volantes/general/pdf')->assertForbidden();

        $this->postJson('/api/turnos/'.$turno->id.'/volantes')->assertForbidden();
    }
}
