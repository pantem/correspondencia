<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarAsistentesRequest;
use App\Http\Requests\StoreTitularRequest;
use App\Http\Requests\UpdateTitularRequest;
use App\Http\Resources\TitularResource;
use App\Models\Titular;
use App\Models\User;
use App\Services\AlcanceAsistentes;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TitularController extends Controller
{
    public function __construct(
        private AuditService $auditoria,
        private AlcanceAsistentes $alcance,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Titular::query()
            ->with([
                'area:id,nombre,siglas',
                'cargo:id,nombre',
                'user:id,name,email',
                'asistentes:id,name,email,area_id,titular_id',
            ])
            ->orderBy('nombre');

        if (! $request->boolean('todos')) {
            $query->where('activo', true);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->integer('area_id'));
        }

        return TitularResource::collection($query->get());
    }

    public function store(StoreTitularRequest $request): TitularResource
    {
        $titular = Titular::create($request->validated());

        $this->desvincularComoAsistente($titular->user_id);
        $this->alcance->limpiarCache();

        $this->auditoria->registrar($request->user(), 'titular.creado', $titular, null, $titular->toArray(), $request);

        return new TitularResource($titular->load($this->relaciones()));
    }

    public function update(UpdateTitularRequest $request, Titular $titular): TitularResource
    {
        $old = $titular->toArray();

        $titular->update($request->validated());

        $this->desvincularComoAsistente($titular->user_id);
        $this->alcance->limpiarCache();

        $this->auditoria->registrar($request->user(), 'titular.actualizado', $titular, $old, $titular->toArray(), $request);

        return new TitularResource($titular->fresh()->load($this->relaciones()));
    }

    public function asistentes(ActualizarAsistentesRequest $request, Titular $titular): TitularResource
    {
        $ids = collect($request->validated('user_ids'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $conflicto = Titular::query()
            ->whereIn('user_id', $ids)
            ->where('id', '!=', $titular->id)
            ->exists();

        if ($conflicto) {
            throw ValidationException::withMessages([
                'user_ids' => 'Uno de los usuarios seleccionados ya es titular de otra área.',
            ]);
        }

        $old = $titular->asistentes()->pluck('id')->all();

        DB::transaction(function () use ($titular, $ids): void {
            $actuales = User::query()->where('titular_id', $titular->id);

            if ($ids->isNotEmpty()) {
                $actuales->whereNotIn('id', $ids);
            }

            $actuales->update(['titular_id' => null]);

            if ($ids->isNotEmpty()) {
                User::query()->whereIn('id', $ids)->update(['titular_id' => $titular->id]);
            }
        });

        $this->alcance->limpiarCache();

        $this->auditoria->registrar(
            $request->user(),
            'titular.asistentes.actualizados',
            $titular,
            ['asistentes' => $old],
            ['asistentes' => $titular->asistentes()->pluck('id')->all()],
            $request,
        );

        return new TitularResource($titular->fresh()->load($this->relaciones()));
    }

    /**
     * @return list<string>
     */
    private function relaciones(): array
    {
        return [
            'area:id,nombre,siglas',
            'cargo:id,nombre',
            'user:id,name,email',
            'asistentes:id,name,email,area_id,titular_id',
        ];
    }

    private function desvincularComoAsistente(?int $userId): void
    {
        if ($userId === null) {
            return;
        }

        User::query()->whereKey($userId)->update(['titular_id' => null]);
    }
}
