<?php

namespace App\Actions;

use App\Enums\CanalRecepcion;
use App\Enums\EstadoDocumento;
use App\Enums\RecepcionCopia;
use App\Enums\SentidoCorrespondencia;
use App\Enums\TipoArchivo;
use App\Enums\TipoAsignacion;
use App\Models\CopiaConocimiento;
use App\Models\Document;
use App\Models\TipoCorrespondencia;
use App\Models\Turno;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TurnarCopiaConocimiento
{
    public function __construct(
        private TurnarDocumento $turnarDocumento,
        private AuditService $auditoria,
    ) {}

    /**
     * Turna una copia de conocimiento, siempre y solo como conocimiento,
     * hacia un titular destino. Al primer turnado se crea y vincula un
     * documento interno con folio propio de copia, sin consumir la
     * numeración general de documentos atendibles, para reutilizar
     * volante, historial, acuse digitalizado y firma electrónica.
     *
     * @param  array{area_id?: int|null, responsable_id: int, instrucciones?: string|null}  $datos
     * @return Collection<int, Turno>
     */
    public function handle(CopiaConocimiento $copia, array $datos, User $usuario, ?Request $request = null): Collection
    {
        $documento = DB::transaction(function () use ($copia, $usuario, $request): Document {
            $bloqueada = CopiaConocimiento::query()->lockForUpdate()->findOrFail($copia->id);

            $documento = $bloqueada->document()->first()
                ?? $this->crearDocumentoVinculado($bloqueada, $usuario, $request);

            $bloqueada->forceFill(['document_id' => $documento->id])->save();

            return $documento;
        });

        $responsable = User::query()
            ->with('titularComoResponsable')
            ->findOrFail((int) $datos['responsable_id']);

        $areaId = isset($datos['area_id']) && $datos['area_id'] !== null && $datos['area_id'] !== ''
            ? (int) $datos['area_id']
            : (int) ($responsable->area_id ?? $responsable->titularComoResponsable?->area_id);

        $turnos = $this->turnarDocumento->handle($documento, [[
            'area_id' => $areaId,
            'tipo_asignacion' => TipoAsignacion::Conocimiento->value,
            'instrucciones' => $datos['instrucciones'] ?? null,
            'responsable_id' => $responsable->id,
        ]], $usuario, $request);

        $this->auditoria->registrar(
            $usuario,
            'copia.turnada',
            $copia->fresh(),
            null,
            [
                'document_id' => $documento->id,
                'folio' => $documento->folio,
                'turno_ids' => $turnos->pluck('id')->all(),
                'responsable_id' => $responsable->id,
                'tipo_asignacion' => TipoAsignacion::Conocimiento->value,
            ],
            $request,
        );

        return $turnos;
    }

    private function crearDocumentoVinculado(CopiaConocimiento $copia, User $usuario, ?Request $request): Document
    {
        $datosExtra = array_filter([
            'codigo_vivienda' => $copia->codigo_vivienda,
            'procedencia' => $copia->procedencia,
            'recepcion_por' => $copia->recepcion_por?->value ?? $copia->recepcion_por,
            'copia_conocimiento_id' => $copia->id,
            'copia_folio' => $copia->folio,
        ], fn (mixed $valor): bool => $valor !== null && $valor !== '');

        $documento = Document::create([
            'folio' => $this->folioParaDocumento($copia),
            'anio' => $copia->fecha?->year ?? now()->year,
            'sentido' => SentidoCorrespondencia::Recibida->value,
            'tipo_correspondencia' => $this->tipoCorrespondenciaPorDefecto(),
            'fecha_documento' => $copia->fecha?->toDateString(),
            'fecha_recepcion' => $copia->fecha?->toDateString(),
            'oficio_original' => $copia->numero_oficio,
            'folio_invi' => $copia->folio,
            'remitente' => $copia->remitente,
            'dependencia' => $copia->dependencia,
            'cargo_remitente' => $copia->cargo,
            'asunto' => $copia->asunto,
            'resumen' => $copia->resumen,
            'canal_recepcion' => $copia->recepcion_por === RecepcionCopia::CorreoElectronico
                ? CanalRecepcion::Correo->value
                : CanalRecepcion::Fisico->value,
            'prioridad' => 'normal',
            'estado' => EstadoDocumento::Registrado->value,
            'datos_extra' => $datosExtra !== [] ? $datosExtra : null,
            'user_id' => $usuario->id,
        ]);

        $this->auditoria->registrar(
            $usuario,
            'documento.creado',
            $documento,
            null,
            $documento->toArray(),
            $request,
        );

        $documento->archivos()->create([
            'tipo' => TipoArchivo::Original,
            'version' => 1,
            'original_name' => $copia->original_name,
            'path' => $copia->path,
            'sha256' => $copia->sha256,
            'size' => $copia->size,
            'mime_type' => $copia->mime_type,
            'uploaded_by' => $copia->user_id,
        ]);

        return $documento;
    }

    private function folioParaDocumento(CopiaConocimiento $copia): string
    {
        $base = preg_replace('/[^A-Za-z0-9-]+/', '-', $copia->folio) ?: 'copia';
        $base = trim($base, '-');
        $baseFolio = 'CC-'.($base !== '' ? $base : 'copia');
        $folio = $baseFolio;
        $sufijo = 2;

        while (Document::query()->where('folio', $folio)->exists()) {
            $folio = $baseFolio.'-'.$sufijo++;
        }

        return $folio;
    }

    private function tipoCorrespondenciaPorDefecto(): string
    {
        return TipoCorrespondencia::query()
            ->where('activo', true)
            ->where('nombre', 'oficio')
            ->value('nombre')
            ?? TipoCorrespondencia::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->value('nombre')
            ?? 'oficio';
    }
}
