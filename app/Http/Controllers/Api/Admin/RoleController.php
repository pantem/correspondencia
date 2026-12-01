<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\PermissionResource;
use App\Http\Resources\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RoleController extends Controller
{
    /**
     * Perfiles base del sistema: no se pueden eliminar ni cambiar su slug.
     *
     * @var array<int, string>
     */
    private const PROTECTED_SLUGS = ['admin', 'oficialia', 'area', 'responsable'];

    public function __construct(private AuditService $auditoria) {}

    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection(
            Role::query()
                ->with('permissions:id,name,slug')
                ->withCount('users')
                ->orderBy('name')
                ->get()
        );
    }

    public function permissions(): AnonymousResourceCollection
    {
        return PermissionResource::collection(Permission::query()->orderBy('name')->get());
    }

    public function store(StoreRoleRequest $request): RoleResource
    {
        $role = Role::create($request->safe()->only(['name', 'slug']));

        $role->permissions()->sync($request->input('permission_ids', []));

        $this->auditoria->registrar($request->user(), 'role.creado', $role, null, $role->load('permissions')->toArray(), $request);

        return new RoleResource($role->load('permissions:id,name,slug')->loadCount('users'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RoleResource
    {
        $old = $role->load('permissions')->toArray();

        $data = $request->safe()->only(['name']);

        if (! in_array($role->slug, self::PROTECTED_SLUGS, true) && $request->filled('slug')) {
            $data['slug'] = $request->string('slug')->toString();
        }

        $role->update($data);

        if ($request->has('permission_ids')) {
            $role->permissions()->sync($request->input('permission_ids', []));
        }

        $this->auditoria->registrar($request->user(), 'role.actualizado', $role, $old, $role->load('permissions')->toArray(), $request);

        return new RoleResource($role->fresh()->load('permissions:id,name,slug')->loadCount('users'));
    }

    public function destroy(Request $request, Role $role): Response
    {
        if (in_array($role->slug, self::PROTECTED_SLUGS, true)) {
            abort(422, 'No se puede eliminar un perfil base del sistema.');
        }

        if ($role->users()->exists()) {
            abort(422, 'No se puede eliminar un perfil con usuarios asignados.');
        }

        $old = $role->load('permissions')->toArray();

        $role->permissions()->detach();
        $role->delete();

        $this->auditoria->registrar($request->user(), 'role.eliminado', $role, $old, null, $request);

        return response()->noContent();
    }
}
