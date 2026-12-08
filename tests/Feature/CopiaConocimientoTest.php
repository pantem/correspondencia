<?php

namespace Tests\Feature;

use App\Models\CopiaConocimiento;
use App\Models\Role;
use App\Models\User;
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
}
