<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Document;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Titular;
use App\Models\Turno;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AsistentesTitularTest extends TestCase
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

        $asistente = User::factory()->create(['titular_id' => $titular->id]);
        $asistente->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        return [$titular, $titularUser, $asistente];
    }

    private function crearDocumento(string $asunto = 'Solicitud de apoyo'): Document
    {
        Sanctum::actingAs($this->oficialia());

        $folio = $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => now()->subDay()->toDateString(),
            'asunto' => $asunto,
        ])->assertCreated()->json('data.folio');

        return Document::query()->where('folio', $folio)->firstOrFail();
    }

    private function crearTurnoPara(User $responsable, ?Document $documento = null): Turno
    {
        $documento ??= $this->crearDocumento();

        Sanctum::actingAs($this->oficialia());

        $turnoId = $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [[
                'area_id' => $responsable->area_id ?? Area::factory()->create()->id,
                'tipo_asignacion' => 'atencion',
                'responsable_id' => $responsable->id,
            ]],
        ])->assertCreated()->json('data.0.id');

        return Turno::query()->findOrFail($turnoId);
    }

    public function test_asistente_con_permiso_de_registro_puede_ver_el_documento_que_crea(): void
    {
        [, , $asistente] = $this->crearGrupo();

        $asistente->roles()->firstOrFail()->permissions()->attach(
            Permission::query()->where('slug', 'documents.create')->firstOrFail(),
        );

        Sanctum::actingAs($asistente);

        $folio = $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => now()->subDay()->toDateString(),
            'asunto' => 'Documento registrado por asistente',
        ])->assertCreated()->json('data.folio');

        $this->getJson('/api/documents/'.$folio)
            ->assertOk()
            ->assertJsonPath('data.folio', $folio);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonFragment(['folio' => $folio]);
    }

    public function test_asistente_ve_los_turnos_que_realiza(): void
    {
        [, , $asistente] = $this->crearGrupo();
        $documento = $this->crearDocumento();
        $documento->update(['user_id' => $asistente->id]);

        $otraArea = Area::factory()->create();
        $otroResponsable = User::factory()->create(['area_id' => $otraArea->id]);

        $turno = Turno::create([
            'document_id' => $documento->id,
            'area_destino_id' => $otraArea->id,
            'tipo_asignacion' => 'atencion',
            'estado' => 'pendiente',
            'responsable_id' => $otroResponsable->id,
            'turnado_por_id' => $asistente->id,
            'es_turnado_inicial' => true,
        ]);
        $turno->movimientos()->create([
            'tipo' => 'turnado',
            'usuario_origen_id' => $asistente->id,
            'fecha' => now(),
            'acuse_pendiente' => true,
        ]);

        Sanctum::actingAs($asistente);

        $this->getJson('/api/turnos')
            ->assertOk()
            ->assertJsonFragment(['id' => $turno->id]);

        $this->getJson('/api/turnos/'.$turno->id)
            ->assertOk()
            ->assertJsonPath('data.id', $turno->id);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonFragment(['id' => $turno->id]);
    }

    public function test_asistente_ve_el_volante_del_turno_que_realiza(): void
    {
        Storage::fake('local');

        [, $titularUser, $asistente] = $this->crearGrupo();
        $documento = $this->crearDocumento();
        $turno = $this->crearTurnoPara($titularUser, $documento);

        $otraArea = Area::factory()->create();
        $otroResponsable = User::factory()->create(['area_id' => $otraArea->id]);

        $turno->update([
            'turnado_por_id' => $asistente->id,
            'responsable_id' => $otroResponsable->id,
            'area_destino_id' => $otraArea->id,
        ]);
        $documento->update(['user_id' => $asistente->id]);

        $volante = $turno->volantes()->firstOrFail();

        Sanctum::actingAs($asistente);

        $this->getJson('/api/documents/'.$documento->folio.'/volantes')
            ->assertOk()
            ->assertJsonFragment(['id' => $volante->id]);

        $this->getJson('/api/turnos/'.$turno->id.'/volantes')
            ->assertOk()
            ->assertJsonFragment(['id' => $volante->id]);
    }

    public function test_asistente_puede_consultar_los_catalogos_del_registro(): void
    {
        [, , $asistente] = $this->crearGrupo();

        Sanctum::actingAs($asistente);

        $this->getJson('/api/admin/tipos-correspondencia')->assertOk();
        $this->getJson('/api/admin/razones-sociales')->assertOk();
        $this->getJson('/api/admin/prioridades')->assertOk();
    }

    public function test_admin_vincula_usuario_y_asistentes_del_titular(): void
    {
        $titular = Titular::factory()->create();
        $titularUser = User::factory()->create();
        $asistente = User::factory()->create();

        Sanctum::actingAs($this->admin());

        $this->putJson('/api/admin/titulares/'.$titular->id, [
            'user_id' => $titularUser->id,
        ])->assertOk()->assertJsonPath('data.user_id', $titularUser->id);

        $this->putJson('/api/admin/titulares/'.$titular->id.'/asistentes', [
            'user_ids' => [$asistente->id],
        ])->assertOk()
            ->assertJsonPath('data.asistentes.0.id', $asistente->id);

        $this->assertDatabaseHas('titulares', [
            'id' => $titular->id,
            'user_id' => $titularUser->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $asistente->id,
            'titular_id' => $titular->id,
        ]);
    }

    public function test_no_se_puede_asignar_como_asistente_a_usuario_con_area_o_titular(): void
    {
        $titular = Titular::factory()->create();
        $conArea = User::factory()->create(['area_id' => Area::factory()->create()->id]);

        $otroTitular = Titular::factory()->create();
        $otroTitularUser = User::factory()->create();
        $otroTitular->update(['user_id' => $otroTitularUser->id]);

        Sanctum::actingAs($this->admin());

        $this->putJson('/api/admin/titulares/'.$titular->id.'/asistentes', [
            'user_ids' => [$conArea->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['user_ids.0']);

        $this->putJson('/api/admin/titulares/'.$titular->id.'/asistentes', [
            'user_ids' => [$otroTitularUser->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['user_ids']);
    }

    public function test_asignar_asistentes_requiere_admin_catalogos(): void
    {
        $titular = Titular::factory()->create();
        $asistente = User::factory()->create();

        Sanctum::actingAs($this->oficialia());

        $this->putJson('/api/admin/titulares/'.$titular->id.'/asistentes', [
            'user_ids' => [$asistente->id],
        ])->assertForbidden();
    }

    public function test_asistente_resuelve_turnos_de_todo_su_grupo(): void
    {
        [$titular, $titularUser, $asistente] = $this->crearGrupo();

        $companero = User::factory()->create(['titular_id' => $titular->id]);
        $companero->roles()->attach(Role::query()->where('slug', 'asistente')->firstOrFail());

        $turnoTitular = $this->crearTurnoPara($titularUser);
        $turnoCompanero = $this->crearTurnoPara($companero);

        Sanctum::actingAs($asistente);

        $this->postJson('/api/turnos/'.$turnoTitular->id.'/resolver')->assertOk();
        $this->postJson('/api/turnos/'.$turnoCompanero->id.'/resolver')->assertOk();

        [, , $asistenteAjeno] = $this->crearGrupo();

        $turnoAjeno = $this->crearTurnoPara($titularUser);

        Sanctum::actingAs($asistenteAjeno);

        $this->postJson('/api/turnos/'.$turnoAjeno->id.'/resolver')->assertForbidden();
    }

    public function test_titular_resuelve_turno_asignado_a_su_asistente(): void
    {
        [, $titularUser, $asistente] = $this->crearGrupo();

        $turno = $this->crearTurnoPara($asistente);

        Sanctum::actingAs($titularUser);

        $this->postJson('/api/turnos/'.$turno->id.'/resolver')->assertOk();
    }

    public function test_grupo_que_turna_un_documento_ya_no_puede_resolverlo(): void
    {
        Storage::fake('local');

        [, $titularA, $asistenteA] = $this->crearGrupo();
        [$titularB, $titularBUser, $asistenteB] = $this->crearGrupo();

        Role::query()->where('slug', 'responsable')->firstOrFail()
            ->permissions()->attach(Permission::query()->where('slug', 'documents.turn')->firstOrFail());

        $documento = $this->crearDocumento();
        $turnoA = $this->crearTurnoPara($titularA, $documento);

        Sanctum::actingAs($titularA);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.puede_resolver', true);

        $turnoBId = $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [[
                'area_id' => $titularB->area_id,
                'tipo_asignacion' => 'atencion',
                'responsable_id' => $titularBUser->id,
            ]],
        ])->assertCreated()->json('data.0.id');

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', false)
            ->assertJsonPath('data.1.id', $turnoBId)
            ->assertJsonPath('data.1.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();
        $this->postJson('/api/turnos/'.$turnoBId.'/resolver')->assertForbidden();

        Sanctum::actingAs($asistenteA);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();

        Sanctum::actingAs($asistenteB);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $turnoBId)
            ->assertJsonPath('data.0.puede_resolver', true);

        $this->postJson('/api/turnos/'.$turnoBId.'/resolver')
            ->assertOk()
            ->assertJsonPath('data.estado', 'resuelto');
    }

    public function test_asistente_que_turna_tampoco_puede_resolver(): void
    {
        Storage::fake('local');

        [, $titularA, $asistenteA] = $this->crearGrupo();
        [$titularB, $titularBUser] = $this->crearGrupo();

        Role::query()->where('slug', 'asistente')->firstOrFail()
            ->permissions()->attach(Permission::query()->where('slug', 'documents.turn')->firstOrFail());

        $documento = $this->crearDocumento();
        $turnoA = $this->crearTurnoPara($asistenteA, $documento);

        Sanctum::actingAs($asistenteA);

        $turnoBId = $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [[
                'area_id' => $titularB->area_id,
                'tipo_asignacion' => 'atencion',
                'responsable_id' => $titularBUser->id,
            ]],
        ])->assertCreated()->json('data.0.id');

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', false)
            ->assertJsonPath('data.1.id', $turnoBId)
            ->assertJsonPath('data.1.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();
        $this->postJson('/api/turnos/'.$turnoBId.'/resolver')->assertForbidden();

        Sanctum::actingAs($titularA);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();

        Sanctum::actingAs($titularBUser);
        $this->postJson('/api/turnos/'.$turnoBId.'/resolver')->assertOk();
    }

    public function test_turno_legado_sin_padre_oculta_resolver_al_grupo_que_turno(): void
    {
        Storage::fake('local');

        [, $titularA, $asistenteA] = $this->crearGrupo();
        [, $titularBUser, $asistenteB] = $this->crearGrupo();

        $documento = $this->crearDocumento();
        $turnoA = $this->crearTurnoPara($titularA, $documento);
        $turnoB = $this->crearTurnoPara($titularBUser, $documento);

        $turnoB->update([
            'turno_padre_id' => null,
            'turnado_por_id' => $asistenteA->id,
        ]);

        Sanctum::actingAs($titularA);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', false)
            ->assertJsonPath('data.1.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();
        $this->postJson('/api/turnos/'.$turnoB->id.'/resolver')->assertForbidden();

        Sanctum::actingAs($asistenteA);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();

        Sanctum::actingAs($asistenteB);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $turnoB->id)
            ->assertJsonPath('data.0.puede_resolver', true);

        $this->postJson('/api/turnos/'.$turnoB->id.'/resolver')->assertOk();
    }

    public function test_asistente_con_permiso_de_registro_turna_interno_con_turno_padre(): void
    {
        Storage::fake('local');

        [, $titularA, $asistenteA] = $this->crearGrupo();
        [$titularB, $titularBUser] = $this->crearGrupo();

        Role::query()->where('slug', 'asistente')->firstOrFail()
            ->permissions()->attach(
                Permission::query()
                    ->whereIn('slug', ['documents.create', 'documents.turn'])
                    ->pluck('id')
                    ->all(),
            );

        $documento = $this->crearDocumento();
        $turnoA = $this->crearTurnoPara($titularA, $documento);

        Sanctum::actingAs($asistenteA);

        $turnoBId = $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [[
                'area_id' => $titularB->area_id,
                'tipo_asignacion' => 'atencion',
                'responsable_id' => $titularBUser->id,
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('data.0.turno_padre_id', $turnoA->id)
            ->json('data.0.id');

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', false)
            ->assertJsonPath('data.1.id', $turnoBId)
            ->assertJsonPath('data.1.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();

        Sanctum::actingAs($titularA);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.puede_resolver', false);

        $this->postJson('/api/turnos/'.$turnoA->id.'/resolver')->assertForbidden();

        Sanctum::actingAs($titularBUser);
        $this->postJson('/api/turnos/'.$turnoBId.'/resolver')->assertOk();
    }

    public function test_turno_sin_responsable_lo_resuelve_el_grupo_del_area_destino(): void
    {
        Storage::fake('local');

        [$titularB, $titularBUser, $asistenteB] = $this->crearGrupo();
        $documento = $this->crearDocumento();

        Sanctum::actingAs($this->oficialia());

        $respuesta = $this->postJson('/api/documents/'.$documento->folio.'/turnos', [
            'turnos' => [
                ['area_id' => $titularB->area_id, 'tipo_asignacion' => 'atencion'],
                ['area_id' => $titularB->area_id, 'tipo_asignacion' => 'atencion'],
                ['area_id' => $titularB->area_id, 'tipo_asignacion' => 'atencion'],
            ],
        ])->assertCreated();

        $ids = collect($respuesta->json('data'))->pluck('id')->all();

        Sanctum::actingAs($asistenteB);

        $this->getJson('/api/documents/'.$documento->folio.'/turnos')
            ->assertOk()
            ->assertJsonPath('data.0.puede_resolver', true);

        $this->postJson('/api/turnos/'.$ids[0].'/resolver')->assertOk();

        Sanctum::actingAs($titularBUser);
        $this->postJson('/api/turnos/'.$ids[1].'/resolver')->assertOk();

        Sanctum::actingAs($this->userConRol('area'));
        $this->postJson('/api/turnos/'.$ids[2].'/resolver')->assertForbidden();
    }

    public function test_asistente_solo_ve_documentos_turnos_volantes_e_historial_de_su_grupo(): void
    {
        [$titularA, $titularUserA, $asistenteA] = $this->crearGrupo();
        [, $titularUserB] = $this->crearGrupo();

        $documentoA = $this->crearDocumento('Documento del grupo A');

        $turnoA = $this->crearTurnoPara($titularUserA, $documentoA);
        $turnoB = $this->crearTurnoPara($titularUserB, $documentoA);

        $documentoB = $this->crearDocumento('Documento del grupo B');
        $this->crearTurnoPara($titularUserB, $documentoB);

        Sanctum::actingAs($asistenteA);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.folio', $documentoA->folio);

        $this->getJson('/api/documents/'.$documentoA->folio)->assertOk();
        $this->getJson('/api/documents/'.$documentoB->folio)->assertForbidden();

        $this->getJson('/api/documents/'.$documentoA->folio.'/turnos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $turnoA->id)
            ->assertJsonPath('data.0.puede_resolver', true);

        $this->getJson('/api/documents/'.$documentoA->folio.'/historial')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.turno.id', $turnoA->id);

        $this->getJson('/api/documents/'.$documentoA->folio.'/volantes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.turno_id', $turnoA->id);

        $this->getJson('/api/turnos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $turnoA->id);

        $this->getJson('/api/turnos/'.$turnoB->id)->assertForbidden();

        $this->getJson('/api/copias-conocimiento')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/documents/'.$documentoA->folio.'/volantes/general/pdf')->assertForbidden();
    }

    public function test_asistente_no_puede_reasignar_cancelar_ni_registrar_seguimiento(): void
    {
        [, $titularUser, $asistente] = $this->crearGrupo();
        $otro = User::factory()->create();

        $turno = $this->crearTurnoPara($titularUser);

        Sanctum::actingAs($asistente);

        $this->postJson('/api/turnos/'.$turno->id.'/seguimiento', [
            'notas' => 'Intento de seguimiento.',
        ])->assertForbidden();

        $this->postJson('/api/turnos/'.$turno->id.'/reasignar', [
            'responsable_id' => $otro->id,
        ])->assertForbidden();

        $this->postJson('/api/turnos/'.$turno->id.'/cancelar', [
            'motivo' => 'Intento de cancelación.',
        ])->assertForbidden();
    }
}
