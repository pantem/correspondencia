<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Document;
use App\Models\Role;
use App\Models\Turno;
use App\Models\User;
use App\Services\JerarquiaAreas;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JerarquiaTurnadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function usuarioConRol(string $rol, ?int $areaId = null): User
    {
        $user = User::factory()->create(['area_id' => $areaId]);
        $user->roles()->attach(Role::query()->where('slug', $rol)->firstOrFail());

        return $user;
    }

    private function crearDocumento(User $oficialia): string
    {
        Sanctum::actingAs($oficialia);

        return $this->postJson('/api/documents', [
            'tipo_correspondencia' => 'oficio',
            'fecha_documento' => now()->subDay()->toDateString(),
            'asunto' => 'Solicitud de obra',
        ])->assertCreated()->json('data.folio');
    }

    private function turnar(User $oficialia, string $folio, Area $area, ?User $responsable = null): int
    {
        Sanctum::actingAs($oficialia);

        return $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [[
                'area_id' => $area->id,
                'tipo_asignacion' => 'atencion',
                'responsable_id' => $responsable?->id,
            ]],
        ])->assertCreated()->json('data.0.id');
    }

    /**
     * @return array{raizA: Area, raizB: Area, areaA: Area, areaB: Area}
     */
    private function arbolDosRamas(): array
    {
        $raizA = Area::factory()->create(['nombre' => 'Dirección A']);
        $raizB = Area::factory()->create(['nombre' => 'Dirección B']);
        $areaA = Area::factory()->create(['nombre' => 'Área A1', 'parent_id' => $raizA->id]);
        $areaB = Area::factory()->create(['nombre' => 'Área B1', 'parent_id' => $raizB->id]);

        return compact('raizA', 'raizB', 'areaA', 'areaB');
    }

    public function test_area_subordinada_solo_puede_turnar_dentro_de_su_rama(): void
    {
        ['raizA' => $raizA, 'areaA' => $areaA, 'areaB' => $areaB] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');
        $operativo = $this->usuarioConRol('area', $areaA->id);

        $folio = $this->crearDocumento($oficialia);
        $this->turnar($oficialia, $folio, $areaA, $operativo);

        Sanctum::actingAs($operativo);

        $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [['area_id' => $areaB->id, 'tipo_asignacion' => 'atencion']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['turnos.0.area_id']);

        $this->assertSame(1, Turno::count());

        $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [['area_id' => $raizA->id, 'tipo_asignacion' => 'atencion']],
        ])->assertCreated();

        $this->assertSame(2, Turno::count());
    }

    public function test_area_raiz_puede_turnar_a_cualquier_rama(): void
    {
        ['raizA' => $raizA, 'areaB' => $areaB] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');
        $jefe = $this->usuarioConRol('area', $raizA->id);

        $folio = $this->crearDocumento($oficialia);
        $this->turnar($oficialia, $folio, $raizA, $jefe);

        Sanctum::actingAs($jefe);

        $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [['area_id' => $areaB->id, 'tipo_asignacion' => 'conocimiento']],
        ])->assertCreated();

        $this->assertSame(2, Turno::count());
    }

    public function test_oficialia_puede_turnar_a_cualquier_rama(): void
    {
        ['areaA' => $areaA, 'areaB' => $areaB] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');

        $folio = $this->crearDocumento($oficialia);

        $this->postJson('/api/documents/'.$folio.'/turnos', [
            'turnos' => [
                ['area_id' => $areaA->id, 'tipo_asignacion' => 'atencion'],
                ['area_id' => $areaB->id, 'tipo_asignacion' => 'conocimiento'],
            ],
        ])->assertCreated()->assertJsonCount(2, 'data');
    }

    public function test_correccion_no_puede_cambiar_a_otra_rama(): void
    {
        ['raizA' => $raizA, 'areaA' => $areaA, 'areaB' => $areaB] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');
        $operativo = $this->usuarioConRol('area', $areaA->id);

        $folio = $this->crearDocumento($oficialia);
        $turnoId = $this->turnar($oficialia, $folio, $areaA);

        Sanctum::actingAs($operativo);

        $this->putJson('/api/turnos/'.$turnoId, ['area_destino_id' => $areaB->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['area_destino_id']);

        $this->putJson('/api/turnos/'.$turnoId, ['area_destino_id' => $raizA->id])
            ->assertOk()
            ->assertJsonPath('data.area_destino.id', $raizA->id);
    }

    public function test_admin_no_puede_crear_ciclos_en_la_jerarquia(): void
    {
        $admin = $this->usuarioConRol('admin');
        Sanctum::actingAs($admin);

        $raiz = Area::factory()->create(['nombre' => 'Dirección Principal']);
        $hija = $this->postJson('/api/admin/areas', [
            'nombre' => 'Subdirección',
            'parent_id' => $raiz->id,
        ])->assertCreated()->assertJsonPath('data.parent_id', $raiz->id)->json('data.id');

        $nieta = $this->postJson('/api/admin/areas', [
            'nombre' => 'Departamento',
            'parent_id' => $hija,
        ])->assertCreated()->json('data.id');

        $this->putJson('/api/admin/areas/'.$raiz->id, ['parent_id' => $raiz->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id']);

        $this->putJson('/api/admin/areas/'.$raiz->id, ['parent_id' => $nieta])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_endpoint_de_areas_turnado_filtra_por_rama(): void
    {
        ['raizA' => $raizA, 'raizB' => $raizB, 'areaA' => $areaA, 'areaB' => $areaB] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');
        $operativo = $this->usuarioConRol('area', $areaA->id);

        $folio = $this->crearDocumento($oficialia);
        $turnoId = $this->turnar($oficialia, $folio, $areaA, $operativo);

        Sanctum::actingAs($operativo);

        $response = $this->getJson('/api/documents/'.$folio.'/areas-turnado')->assertOk();
        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($areaA->id));
        $this->assertTrue($ids->contains($raizA->id));
        $this->assertFalse($ids->contains($areaB->id));
        $this->assertFalse($ids->contains($raizB->id));

        $correccion = $this->getJson('/api/turnos/'.$turnoId.'/areas-turnado')->assertOk();
        $idsCorreccion = collect($correccion->json('data'))->pluck('id');

        $this->assertTrue($idsCorreccion->contains($areaA->id));
        $this->assertFalse($idsCorreccion->contains($areaB->id));
    }

    public function test_endpoint_de_areas_turnado_requiere_turno_activo(): void
    {
        ['areaA' => $areaA] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');
        $operativo = $this->usuarioConRol('area', $areaA->id);

        $folio = $this->crearDocumento($oficialia);

        Sanctum::actingAs($operativo);

        $this->getJson('/api/documents/'.$folio.'/areas-turnado')->assertForbidden();
    }

    public function test_volante_general_agrupa_turnos_por_area_raiz(): void
    {
        ['raizA' => $raizA, 'raizB' => $raizB, 'areaA' => $areaA, 'areaB' => $areaB] = $this->arbolDosRamas();
        $oficialia = $this->usuarioConRol('oficialia');

        $folio = $this->crearDocumento($oficialia);
        $this->turnar($oficialia, $folio, $areaA);
        $this->turnar($oficialia, $folio, $areaB);

        $this->get('/api/documents/'.$folio.'/volantes/general/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $documento = Document::query()
            ->where('folio', $folio)
            ->with(['turnos' => fn ($query) => $query->with(['areaDestino', 'responsable', 'turnadoPor'])->latest('id')])
            ->firstOrFail();

        $grupos = app(JerarquiaAreas::class)->agruparTurnosPorRaiz($documento->turnos);

        $this->assertCount(2, $grupos);
        $this->assertSame(
            collect([$raizA->id, $raizB->id])->sort()->values()->all(),
            $grupos->map(fn (array $grupo): ?int => $grupo['raiz']?->id)->sort()->values()->all(),
        );

        $html = view('volantes.volante-general', [
            'documento' => $documento,
            'folioFormateado' => str_replace('-', ' / ', $documento->folio),
            'turnos' => $documento->turnos,
            'grupos' => $grupos,
            'emitidoPor' => $oficialia,
            'emitidoAt' => now(),
            'qrImagen' => 'data:image/png;base64,iVBORw0KGgo=',
            'archivosQr' => [],
            'logos' => ['cdmx' => '', 'margarita' => '', 'mascota' => ''],
        ])->render();

        $this->assertStringContainsString('recuadro-raiz', $html);
        $this->assertStringContainsString('Dirección A', $html);
        $this->assertStringContainsString('Dirección B', $html);
        $this->assertStringContainsString('Turnos del documento (2)', $html);
    }
}
