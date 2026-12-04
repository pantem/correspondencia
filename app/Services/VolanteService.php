<?php

namespace App\Services;

use App\Enums\OrigenVolante;
use App\Models\Document;
use App\Models\Movimiento;
use App\Models\Turno;
use App\Models\User;
use App\Models\Volante;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VolanteService
{
    public function __construct(private AuditService $auditoria) {}

    /**
     * Genera el volante PDF de un turno a partir de los datos registrados
     * (RF-30…RF-37): conserva el folio principal (RF-31), incluye QR y todos
     * los datos del RF-32, versiona por turno (RF-36) y marca el origen
     * recepción inicial vs turnado interno (RF-37).
     */
    public function generar(Turno $turno, User $usuario, ?Movimiento $movimiento = null, ?Request $request = null): Volante
    {
        $turno->loadMissing([
            'document:id,folio,sentido,tipo_correspondencia,asunto,fecha_documento,fecha_recepcion,oficio_original,remitente,dependencia,cargo_remitente,resumen,observaciones,anexos,canal_recepcion,prioridad,plazo,estado,area_id,user_id,anio,datos_extra',
            'document.archivos',
            'document.area:id,nombre,siglas',
            'areaDestino:id,nombre,siglas',
            'responsable:id,name',
            'turnadoPor:id,name',
        ]);

        $movimiento ??= $turno->movimientos()->latest('id')->first();

        $version = ((int) Volante::where('turno_id', $turno->id)->max('version')) + 1;
        $origen = $turno->es_turnado_inicial
            ? OrigenVolante::RecepcionInicial
            : OrigenVolante::TurnadoInterno;

        $qr = (new Builder(
            writer: new PngWriter,
            data: url('/documentos/'.$turno->document->folio),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 130,
            margin: 4,
        ))->build();

        $archivosQr = $turno->document->archivos->map(function ($archivo) use ($turno) {
            $qrArchivo = (new Builder(
                writer: new PngWriter,
                data: route('documents.archivos.show', ['document' => $turno->document, 'archivo' => $archivo]),
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: 90,
                margin: 2,
            ))->build();

            return [
                'titulo' => $archivo->original_name,
                'qrImagen' => 'data:image/png;base64,'.base64_encode($qrArchivo->getString()),
            ];
        })->all();

        $html = view('volantes.volante', [
            'turno' => $turno,
            'documento' => $turno->document,
            'movimiento' => $movimiento,
            'origen' => $origen,
            'version' => $version,
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => 'data:image/png;base64,'.base64_encode($qr->getString()),
            'archivosQr' => $archivosQr,
        ])->render();

        $contenido = Pdf::loadHtml($html)->setPaper('letter')->output();

        $ruta = 'volantes/turno-'.$turno->id.'/volante-'.$version.'.pdf';
        Storage::disk(config('filesystems.default'))->put($ruta, $contenido);

        $volante = Volante::create([
            'turno_id' => $turno->id,
            'movimiento_id' => $movimiento?->id,
            'version' => $version,
            'origen' => $origen,
            'path' => $ruta,
            'sha256' => hash('sha256', $contenido),
            'emitido_por' => $usuario->id,
            'emitido_at' => now(),
        ]);

        $this->auditoria->registrar(
            $usuario,
            'volante.emitido',
            $volante,
            null,
            $volante->toArray(),
            $request,
        );

        return $volante;
    }

    /**
     * Genera el PDF de un volante general con todos los turnos del documento,
     * los más recientes al inicio y marcando los pendientes de atención. Es una
     * vista adicional que no sustituye los volantes por turno (RF-35).
     */
    public function generarGeneral(Document $document, User $usuario, ?Request $request = null): string
    {
        $document->load([
            'area:id,nombre,siglas',
            'turnos' => fn ($query) => $query
                ->with(['areaDestino:id,nombre,siglas', 'responsable:id,name', 'turnadoPor:id,name'])
                ->latest('id'),
        ]);

        $qr = (new Builder(
            writer: new PngWriter,
            data: url('/documentos/'.$document->folio),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 130,
            margin: 4,
        ))->build();

        $html = view('volantes.volante-general', [
            'documento' => $document,
            'turnos' => $document->turnos,
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => 'data:image/png;base64,'.base64_encode($qr->getString()),
        ])->render();

        $this->auditoria->registrar(
            $usuario,
            'volante.general.emitido',
            $document,
            null,
            ['turnos' => $document->turnos->count()],
            $request,
        );

        return Pdf::loadHtml($html)->setPaper('letter')->output();
    }
}
