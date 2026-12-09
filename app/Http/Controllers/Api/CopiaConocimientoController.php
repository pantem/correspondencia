<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCopiaConocimientoRequest;
use App\Http\Resources\CopiaConocimientoResource;
use App\Models\CopiaConocimiento;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CopiaConocimientoController extends Controller
{
    public function __construct(private AuditService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->denegarAsistentes($request);

        $query = CopiaConocimiento::query()
            ->with('user:id,name')
            ->latest('fecha')
            ->latest('id');

        if ($busqueda = trim($request->string('buscar')->toString())) {
            $query->where(function ($consulta) use ($busqueda): void {
                $consulta->where('folio', 'like', "%{$busqueda}%")
                    ->orWhere('asunto', 'like', "%{$busqueda}%")
                    ->orWhere('remitente', 'like', "%{$busqueda}%")
                    ->orWhere('dependencia', 'like', "%{$busqueda}%");
            });
        }

        return CopiaConocimientoResource::collection(
            $query->paginate(10)->withQueryString()
        );
    }

    public function store(StoreCopiaConocimientoRequest $request): CopiaConocimientoResource
    {
        $this->denegarAsistentes($request);

        $archivo = $request->file('documento');
        $folio = $request->string('folio')->toString();
        $ruta = $archivo->store('copias-conocimiento/'.$folio, config('filesystems.default'));

        $copia = CopiaConocimiento::create([
            ...$request->safe()->except('documento'),
            'original_name' => $archivo->getClientOriginalName(),
            'path' => $ruta,
            'sha256' => hash_file('sha256', $archivo->getRealPath()),
            'size' => $archivo->getSize(),
            'mime_type' => $archivo->getMimeType(),
            'user_id' => $request->user()->id,
        ]);

        $this->auditoria->registrar(
            $request->user(),
            'copia.creada',
            $copia,
            null,
            $copia->toArray(),
            $request,
        );

        return new CopiaConocimientoResource($copia->load('user:id,name'));
    }

    public function show(Request $request, CopiaConocimiento $copia): CopiaConocimientoResource
    {
        $this->denegarAsistentes($request);

        return new CopiaConocimientoResource($copia->load('user:id,name'));
    }

    public function archivo(Request $request, CopiaConocimiento $copia): StreamedResponse
    {
        $this->denegarAsistentes($request);

        return $this->respuestaArchivo($copia, 'inline');
    }

    public function descargar(Request $request, CopiaConocimiento $copia): StreamedResponse
    {
        $this->denegarAsistentes($request);

        return $this->respuestaArchivo($copia, 'attachment');
    }

    private function denegarAsistentes(Request $request): void
    {
        abort_if(
            $request->user()?->titular_id !== null,
            403,
            'Las copias de conocimiento no están disponibles para asistentes.'
        );
    }

    private function respuestaArchivo(CopiaConocimiento $copia, string $disposicion): StreamedResponse
    {
        $disk = Storage::disk(config('filesystems.default'));

        abort_unless($disk->exists($copia->path), 404);

        return $disk->response($copia->path, $copia->original_name, [
            'Content-Disposition' => $disposicion.'; filename="'.$copia->original_name.'"',
        ]);
    }
}
