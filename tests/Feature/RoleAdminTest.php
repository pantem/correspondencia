<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail());

        return $user;
    }

    private function oficialia(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'oficialia')->firstOrFail());

        return $user;
    }

    public function test_admin_crea_perfil_con_permisos(): void
    {
        $permisos = Permission::query()
            ->whereIn('slug', ['documents.view', 'documents.upload'])
            ->pluck('id')
            ->all();

        Sanctum::actingAs($this->admin());

        $this->postJson('/api/admin/roles', [
            'name' => 'Enlace de área',
            'slug' => 'enlace',
            'permission_ids' => $permisos,
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'enlace')
            ->assertJsonCount(2, 'data.permissions');

        $role = Role::query()->where('slug', 'enlace')->firstOrFail();
        $this->assertCount(2, $role->permissions);
        $this->assertNotNull(AuditLog::query()->where('accion', 'role.creado')->first());
    }

    public function test_admin_actualiza_permisos_de_perfil(): void
    {
        $role = Role::factory()->create(['name' => 'Perfil Viejo', 'slug' => 'perfil-viejo']);
        $permiso = Permission::query()->where('slug', 'audit.view')->firstOrFail();

        Sanctum::actingAs($this->admin());

        $this->putJson('/api/admin/roles/'.$role->id, [
            'name' => 'Perfil Nuevo',
            'permission_ids' => [$permiso->id],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Perfil Nuevo')
            ->assertJsonCount(1, 'data.permissions');

        $role->refresh();
        $this->assertSame('Perfil Nuevo', $role->name);
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permiso->id,
        ]);

        $log = AuditLog::query()->where('accion', 'role.actualizado')->first();
        $this->assertSame('Perfil Viejo', $log->old_values['name']);
        $this->assertSame('Perfil Nuevo', $log->new_values['name']);
    }

    public function test_no_se_puede_eliminar_perfil_base(): void
    {
        $role = Role::query()->where('slug', 'admin')->firstOrFail();

        Sanctum::actingAs($this->admin());

        $this->deleteJson('/api/admin/roles/'.$role->id)->assertStatus(422);

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_no_se_puede_eliminar_perfil_con_usuarios(): void
    {
        $role = Role::factory()->create(['slug' => 'temporal']);
        User::factory()->create()->roles()->attach($role);

        Sanctum::actingAs($this->admin());

        $this->deleteJson('/api/admin/roles/'.$role->id)->assertStatus(422);

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_admin_elimina_perfil_personalizado(): void
    {
        $role = Role::factory()->create(['slug' => 'temporal']);

        Sanctum::actingAs($this->admin());

        $this->deleteJson('/api/admin/roles/'.$role->id)->assertNoContent();

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertNotNull(AuditLog::query()->where('accion', 'role.eliminado')->first());
    }

    public function test_no_admin_no_puede_gestionar_perfiles(): void
    {
        Sanctum::actingAs($this->oficialia());

        $this->getJson('/api/admin/roles')->assertForbidden();
        $this->postJson('/api/admin/roles', [
            'name' => 'Hack',
            'slug' => 'hack',
        ])->assertForbidden();
    }

    public function test_slug_duplicado_es_rechazado(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/admin/roles', [
            'name' => 'Duplicado',
            'slug' => 'admin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }
}
