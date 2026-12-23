<?php

namespace Tests\Feature;

use App\Enums\OrigenVolante;
use App\Models\Area;
use App\Models\Document;
use App\Models\Movimiento;
use App\Models\Role;
use App\Models\Turno;
use App\Models\User;
use App\Models\Volante;
use App\Services\JerarquiaAreas;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VolanteTest extends TestCase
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

    private function crearDocumento(): string
    {
        Sanctum::actingAs($this->oficialia());

        return $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => now()->subDay()->toDateString(),
            'asunto' => 'Solicitud de obra',
        ])->assertCreated()->json('data.folio');
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadTurno(array $overrides = []): array
    {
        return array_merge([
            'area_id' => Area::factory()->create()->id,
            'tipo_asignacion' => 'atencion',
            'instrucciones' => 'Revisar expediente',
        ], $overrides);
    }

    private function turnar(string $folio, array $overrides = []): int
    {
        return $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [$this->payloadTurno($overrides)],
        ])->assertCreated()->json('data.0.id');
    }

    public function test_turno_genera_volante_automatico_al_turnar(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);

        $this->assertDatabaseHas('volantes', [
            'turno_id' => $turnoId,
            'version' => 1,
            'origen' => 'recepcion_inicial',
        ]);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'volante.emitido']);

        $volante = Volante::where('turno_id', $turnoId)->firstOrFail();

        Storage::disk(config('filesystems.default'))->assertExists($volante->path);
        $this->assertSame(hash('sha256', Storage::disk(config('filesystems.default'))->get($volante->path)), $volante->sha256);
    }

    public function test_listado_de_volantes_del_turno_y_del_documento(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);

        $this->getJson('/api/turnos/'.$turnoId.'/volantes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.version', 1)
            ->assertJsonPath('data.0.origen', 'recepcion_inicial')
            ->assertJsonPath('data.0.emitido_por.id', auth()->id());

        $this->getJson('/api/documents/'.$folio.'/volantes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.turno.folio', $folio);
    }

    public function test_consulta_y_pdf_del_volante_con_qr(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);
        $volante = Volante::where('turno_id', $turnoId)->firstOrFail();

        $this->getJson('/api/volantes/'.$volante->id)
            ->assertOk()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.turno.folio', $folio)
            ->assertJsonStructure(['data' => ['url_pdf', 'turno', 'emitido_por', 'emitido_at']]);

        $this->get('/api/volantes/'.$volante->id.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith(
            '%PDF',
            Storage::disk(config('filesystems.default'))->get($volante->path),
        );
    }

    public function test_nueva_version_del_volante_versiona_sin_sustituir(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);

        $this->postJson('/api/turnos/'.$turnoId.'/volantes')
            ->assertCreated()
            ->assertJsonPath('data.version', 2);

        $this->assertSame(2, Volante::where('turno_id', $turnoId)->count());
        $this->assertDatabaseHas('volantes', ['turno_id' => $turnoId, 'version' => 1]);
    }

    public function test_no_se_puede_generar_volante_de_turno_cerrado(): void
    {
        $responsable = $this->userConRol('responsable');

        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio, ['responsable_id' => $responsable->id]);

        Sanctum::actingAs($responsable);
        $this->postJson('/api/turnos/'.$turnoId.'/resolver')->assertOk();

        Sanctum::actingAs($this->oficialia());
        $this->postJson('/api/turnos/'.$turnoId.'/volantes')->assertStatus(409);
    }

    public function test_correccion_de_destinatario_registra_movimiento_y_nueva_version(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);
        $nuevaArea = Area::factory()->create();

        $this->putJson('/api/turnos/'.$turnoId, [
            'area_destino_id' => $nuevaArea->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.area_destino.id', $nuevaArea->id);

        $this->assertDatabaseHas('movimientos', ['turno_id' => $turnoId, 'tipo' => 'correccion']);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'turno.corregido']);
        $this->assertSame(2, Volante::where('turno_id', $turnoId)->count());
        $this->assertDatabaseHas('volantes', ['turno_id' => $turnoId, 'version' => 2]);
    }

    public function test_solo_editar_instrucciones_no_solicita_correccion(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);

        $this->putJson('/api/turnos/'.$turnoId, ['instrucciones' => 'Cambio menor'])->assertOk();

        $this->assertSame(0, Movimiento::where('turno_id', $turnoId)->where('tipo', 'correccion')->count());
        $this->assertSame(1, Volante::where('turno_id', $turnoId)->count());
        $this->assertDatabaseHas('audit_logs', ['accion' => 'turno.actualizado']);
    }

    public function test_generar_volante_requiere_turns_update(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);

        Sanctum::actingAs($this->userConRol('responsable'));

        $this->postJson('/api/turnos/'.$turnoId.'/volantes')->assertForbidden();
    }

    public function test_consulta_de_volante_requiere_documents_view(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $turnoId = $this->turnar($folio);
        $volante = Volante::where('turno_id', $turnoId)->firstOrFail();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/volantes/'.$volante->id)->assertForbidden();
        $this->getJson('/api/turnos/'.$turnoId.'/volantes')->assertForbidden();
    }

    public function test_volante_general_no_sustituye_los_volantes_por_turno(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $this->turnar($folio);
        $this->turnar($folio, ['tipo_asignacion' => 'conocimiento']);

        $response = $this->get('/api/documents/'.$folio.'/volantes/general/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame(2, Volante::count());
        $this->assertDatabaseHas('audit_logs', ['accion' => 'volante.general.emitido']);
    }

    public function test_volante_general_requiere_documents_view(): void
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->crearDocumento();
        $this->turnar($folio);

        Sanctum::actingAs(User::factory()->create());

        $this->get('/api/documents/'.$folio.'/volantes/general/pdf')->assertForbidden();
    }

    public function test_volante_general_incluye_turnos_reasignados_y_cancelados_con_trazabilidad(): void
    {
        $usuario = $this->oficialia();
        Sanctum::actingAs($usuario);

        $folio = $this->crearDocumento();

        $responsableAnterior = $this->userConRol('responsable');
        $responsableNuevo = $this->userConRol('responsable');

        $turnoReasignado = $this->turnar($folio, ['responsable_id' => $responsableAnterior->id]);

        $this->postJson('/api/turnos/'.$turnoReasignado.'/reasignar', [
            'responsable_id' => $responsableNuevo->id,
            'notas' => 'Cambio por disponibilidad.',
        ])->assertOk();

        $turnoCancelado = $this->turnar($folio);

        $this->postJson('/api/turnos/'.$turnoCancelado.'/cancelar', [
            'motivo' => 'Documento duplicado.',
        ])->assertOk();

        $this->get('/api/documents/'.$folio.'/volantes/general/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $documento = Document::where('folio', $folio)
            ->with(['turnos' => fn ($query) => $query
                ->with([
                    'areaDestino',
                    'responsable',
                    'turnadoPor',
                    'movimientosTrazabilidad' => fn ($movimientos) => $movimientos
                        ->with(['usuarioOrigen', 'responsableAnterior'])
                        ->orderBy('id'),
                ])
                ->latest('id'),
            ])
            ->firstOrFail();

        $this->assertCount(2, $documento->turnos);
        $this->assertTrue($documento->turnos->contains('id', $turnoReasignado));
        $this->assertTrue($documento->turnos->contains('id', $turnoCancelado));

        $html = view('volantes.volante-general', [
            'documento' => $documento,
            'folioFormateado' => str_replace('-', ' / ', $documento->folio),
            'turnos' => $documento->turnos,
            'grupos' => app(JerarquiaAreas::class)->agruparTurnosPorRaiz($documento->turnos),
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => 'data:image/png;base64,iVBORw0KGgo=',
            'archivosQr' => [],
            'logos' => ['cdmx' => 'cdmx.webp', 'margarita' => 'margarita.png', 'mascota' => 'mascota.png'],
        ])->render();

        $this->assertStringContainsString('Turnos del documento (2)', $html);
        $this->assertStringContainsString('Cancelado', $html);
        $this->assertStringContainsString('Reasignación', $html);
        $this->assertStringContainsString('Cancelación', $html);
        $this->assertStringContainsString('Responsable anterior:', $html);
        $this->assertStringContainsString($responsableAnterior->name, $html);
        $this->assertStringContainsString($responsableNuevo->name, $html);
        $this->assertStringContainsString('Cambio por disponibilidad.', $html);
        $this->assertStringContainsString('Documento duplicado.', $html);
    }

    public function test_volante_turno_renderiza_nuevo_formato_institucional_y_campos_extra(): void
    {
        $usuario = $this->oficialia();
        Sanctum::actingAs($usuario);

        $folio = $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => '2026-10-29',
            'fecha_recepcion' => '2026-10-29',
            'oficio_original' => 'INVI-099/2026',
            'folio_invi' => 'INVI-REAL-001',
            'prioridad' => 'urgente',
            'plazo' => '2026-11-15',
            'remitente' => 'FRANCISCO JAVIER ANAYA ESTRELLA',
            'cargo_remitente' => 'DIRECTOR DE OBRA',
            'asunto' => 'Retiro de responsiva estructural',
            'resumen' => 'Resumen del oficio recibido.',
            'observaciones' => 'Atender con prioridad',
            'anexos' => 'Cédula profesional',
            'datos_extra' => [
                'codigo_vivienda' => 'VIV-107',
                'modelo_atencion' => 'Multifamiliar',
                'nombre_razon_social' => 'Condominio Amsterdam 107',
            ],
        ])->assertCreated()->json('data.folio');

        $area = Area::factory()->create(['nombre' => 'Dirección de Proyectos', 'siglas' => 'DPPVS']);
        $turnoId = $this->turnar($folio, ['area_id' => $area->id]);

        $volante = Volante::where('turno_id', $turnoId)->firstOrFail();
        $this->assertStringStartsWith('%PDF', Storage::disk(config('filesystems.default'))->get($volante->path));

        $documento = Document::where('folio', $folio)->firstOrFail();
        $turno = Turno::with(['areaDestino', 'responsable', 'turnadoPor'])->findOrFail($turnoId);

        $html = view('volantes.volante', [
            'turno' => $turno,
            'documento' => $documento,
            'folioFormateado' => str_replace('-', ' / ', $documento->folio),
            'movimiento' => $turno->movimientos()->latest('id')->first(),
            'origen' => OrigenVolante::RecepcionInicial,
            'version' => 1,
            'areaOrigen' => 'Dirección de Proyectos (DPPVS)',
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => 'data:image/png;base64,iVBORw0KGgo=',
            'archivosQr' => [],
            'logos' => ['cdmx' => 'cdmx.webp', 'margarita' => 'margarita.png', 'mascota' => 'mascota.png'],
        ])->render();

        $this->assertStringContainsString('SECRETARÍA DE VIVIENDA', $html);
        $this->assertStringContainsString('DIRECCIÓN GENERAL DE LA COMISIÓN PARA LA', $html);
        $this->assertStringContainsString('VOLANTE DE TURNO:', $html);
        $this->assertStringContainsString('Recepción inicial en Dirección de Proyectos (DPPVS)', $html);
        $this->assertStringContainsString(str_replace('-', ' / ', $folio), $html);
        $this->assertStringContainsString('FOLIO VENTANILLA', $html);
        $this->assertStringContainsString('FOLIO INVI', $html);
        $this->assertStringContainsString('<td>INVI-REAL-001</td>', $html);
        $this->assertStringContainsString('INVI-099/2026', $html);
        $this->assertStringContainsString('Prioridad', $html);
        $this->assertStringContainsString('Urgente', $html);
        $this->assertStringContainsString('Término / Plazo Atención', $html);
        $this->assertStringContainsString('15/11/2026', $html);
        $this->assertStringContainsString('DPPVS', $html);
        $this->assertStringContainsString('Atender con prioridad', $html);
        $this->assertStringContainsString('VIV-107', $html);
        $this->assertStringContainsString('Multifamiliar', $html);
        $this->assertStringContainsString('Condominio Amsterdam 107', $html);
        $this->assertStringContainsString('Tlaxcoaque No. 8', $html);
        $this->assertStringNotContainsString('Tacubaya No. 8', $html);
        $this->assertStringNotContainsString('2026 | MARGARITA MAZA | 2026', $html);
        $this->assertStringNotContainsString('Turnos del documento', $html);
    }

    public function test_volante_general_renderiza_nuevo_formato_institucional_y_turnos(): void
    {
        $usuario = $this->oficialia();
        Sanctum::actingAs($usuario);

        $folio = $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => '2026-10-29',
            'folio_invi' => 'INVI-GEN-002',
            'prioridad' => 'urgente',
            'plazo' => '2026-12-01',
            'asunto' => 'Asunto general de prueba',
            'observaciones' => 'Observación general',
            'resumen' => 'Resumen general',
            'anexos' => 'Anexo único',
        ])->assertCreated()->json('data.folio');

        $this->post('/api/documents/'.$folio.'/archivos', [
            'archivo' => UploadedFile::fake()->createWithContent('expediente.pdf', "%PDF-1.4\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertCreated();

        $area = Area::factory()->create(['nombre' => 'Departamento Jurídico', 'siglas' => 'DJ']);
        $this->turnar($folio, ['area_id' => $area->id]);

        $response = $this->get('/api/documents/'.$folio.'/volantes/general/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $documento = Document::where('folio', $folio)
            ->with(['turnos' => fn ($q) => $q->with(['areaDestino', 'responsable', 'turnadoPor'])->latest('id')])
            ->firstOrFail();

        $html = view('volantes.volante-general', [
            'documento' => $documento,
            'folioFormateado' => str_replace('-', ' / ', $documento->folio),
            'turnos' => $documento->turnos,
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => 'data:image/png;base64,iVBORw0KGgo=',
            'archivosQr' => [
                ['tipo' => 'Original', 'version' => 1, 'titulo' => 'expediente.pdf', 'qrImagen' => 'data:image/png;base64,iVBORw0KGgo='],
            ],
            'logos' => ['cdmx' => 'cdmx.webp', 'margarita' => 'margarita.png', 'mascota' => 'mascota.png'],
        ])->render();

        $this->assertStringContainsString('VOLANTE GENERAL:', $html);
        $this->assertStringContainsString(str_replace('-', ' / ', $folio), $html);
        $this->assertStringContainsString('NO APLICA', $html);
        $this->assertStringContainsString('Archivos digitalizados:', $html);
        $this->assertStringContainsString('Original · v1', $html);
        $this->assertStringContainsString('expediente.pdf', $html);
        $this->assertStringContainsString('Turnos del documento (1)', $html);
        $this->assertStringContainsString('Departamento Jurídico', $html);
        $this->assertStringContainsString('Observación general', $html);
        $this->assertStringContainsString('<td>INVI-GEN-002</td>', $html);
        $this->assertStringContainsString('Prioridad', $html);
        $this->assertStringContainsString('Urgente', $html);
        $this->assertStringContainsString('Término / Plazo Atención', $html);
        $this->assertStringContainsString('01/12/2026', $html);
        $this->assertStringContainsString('Tlaxcoaque No. 8', $html);
        $this->assertStringNotContainsString('Tacubaya No. 8', $html);
        $this->assertStringNotContainsString('2026 | MARGARITA MAZA | 2026', $html);
    }
}
