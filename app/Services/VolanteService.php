<?php

namespace App\Services;

use App\Enums\OrigenVolante;
use App\Enums\TipoArchivo;
use App\Models\Archivo;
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
use Illuminate\Support\Facades\URL;

class VolanteService
{
    public function __construct(
        private AuditService $auditoria,
        private JerarquiaAreas $jerarquia,
    ) {}

    /**
     * Genera el volante PDF de un turno a partir de los datos registrados
     * (RF-30…RF-37): conserva el folio principal (RF-31), incluye QR y todos
     * los datos del RF-32, versiona por turno (RF-36) y marca el origen
     * recepción inicial vs turnado interno (RF-37).
     */
    public function generar(Turno $turno, User $usuario, ?Movimiento $movimiento = null, ?Request $request = null): Volante
    {
        $turno->loadMissing([
            'document:id,folio,sentido,tipo_correspondencia,asunto,fecha_documento,fecha_recepcion,oficio_original,folio_invi,remitente,dependencia,cargo_remitente,resumen,observaciones,anexos,canal_recepcion,prioridad,plazo,estado,area_id,user_id,anio,datos_extra',
            'document.archivos',
            'document.area:id,nombre,siglas',
            'areaDestino:id,nombre,siglas',
            'responsable:id,name',
            'turnadoPor:id,name,area_id,titular_id',
        ]);

        $movimiento ??= $turno->movimientos()->latest('id')->first();

        $version = ((int) Volante::where('turno_id', $turno->id)->max('version')) + 1;
        $origen = $turno->es_turnado_inicial
            ? OrigenVolante::RecepcionInicial
            : OrigenVolante::TurnadoInterno;

        $qrImagen = $this->generarQrBase64(url('/documentos/'.$turno->document->folio), 130, 4);

        $archivosQr = $this->archivosQr($turno->document->archivos);

        $html = view('volantes.volante', [
            'turno' => $turno,
            'documento' => $turno->document,
            'folioFormateado' => $this->formatearFolio($turno->document->folio),
            'movimiento' => $movimiento,
            'origen' => $origen,
            'version' => $version,
            'areaOrigen' => $this->areaOrigen($turno->turnadoPor ?? $movimiento?->usuarioOrigen),
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => $qrImagen,
            'archivosQr' => $archivosQr,
            'logos' => $this->cargarLogos(),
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
     * PDF del volante de turno firmado electrónicamente, que se consulta como
     * acuse de recibo. Se genera al vuelo a partir del volante vigente y de la
     * evidencia de firma para no alterar el volante original almacenado.
     */
    public function generarAcuseFirmado(Movimiento $movimiento): string
    {
        $movimiento->loadMissing([
            'usuarioOrigen:id,name',
            'firmaElectronica.firmante:id,name',
            'firmaElectronica.titular:id,nombre,area_id',
            'firmaElectronica.titular.area:id,nombre,siglas',
            'volantes.emisor:id,name',
        ]);

        abort_if(
            $movimiento->firmaElectronica === null,
            409,
            'El volante aún no ha sido firmado electrónicamente.',
        );

        $turno = $movimiento->turno()->with([
            'document:id,folio,sentido,tipo_correspondencia,asunto,fecha_documento,fecha_recepcion,oficio_original,folio_invi,remitente,dependencia,cargo_remitente,resumen,observaciones,anexos,canal_recepcion,prioridad,plazo,estado,area_id,user_id,anio,datos_extra',
            'document.archivos',
            'document.area:id,nombre,siglas',
            'areaDestino:id,nombre,siglas',
            'responsable:id,name',
            'turnadoPor:id,name',
        ])->findOrFail($movimiento->turno_id);

        $movimiento->setRelation('turno', $turno);

        $volante = $movimiento->volantes->sortByDesc('version')->first()
            ?? $turno->volantes()->with('emisor:id,name')->orderByDesc('version')->first();

        abort_if(
            $volante === null,
            409,
            'El turno no cuenta con un volante para generar el acuse.',
        );

        $origen = $volante->origen;
        $version = $volante->version;
        $emitidoPor = $volante->emisor ?? $movimiento->usuarioOrigen;
        $emitidoAt = $volante->emitido_at ?? now();

        $qrImagen = $this->generarQrBase64(route('movimientos.acuse.show', $movimiento), 130, 4);

        $archivosQr = $this->archivosQr($turno->document->archivos);

        $html = view('volantes.volante', [
            'turno' => $turno,
            'documento' => $turno->document,
            'folioFormateado' => $this->formatearFolio($turno->document->folio),
            'movimiento' => $movimiento,
            'origen' => $origen,
            'version' => $version,
            'emitidoPor' => $emitidoPor,
            'emitidoAt' => $emitidoAt,
            'qrImagen' => $qrImagen,
            'archivosQr' => $archivosQr,
            'logos' => $this->cargarLogos(),
            'tituloVolante' => 'ACUSE DE RECIBO',
            'subtituloVolante' => 'Volante de turno v'.$version.' firmado electrónicamente',
            'firmaElectronica' => $movimiento->firmaElectronica,
        ])->render();

        return Pdf::loadHtml($html)->setPaper('letter')->output();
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
            'archivos',
            'turnos' => fn ($query) => $query
                ->with([
                    'areaDestino:id,nombre,siglas',
                    'responsable:id,name',
                    'turnadoPor:id,name',
                    'movimientosTrazabilidad' => fn ($movimientos) => $movimientos
                        ->with(['usuarioOrigen:id,name', 'responsableAnterior:id,name'])
                        ->orderBy('id'),
                ])
                ->latest('id'),
        ]);

        $qrImagen = $this->generarQrBase64(url('/documentos/'.$document->folio), 130, 4);

        $grupos = $this->jerarquia->agruparTurnosPorRaiz($document->turnos);

        $archivosQr = $this->archivosQr($document->archivos);

        $html = view('volantes.volante-general', [
            'documento' => $document,
            'folioFormateado' => $this->formatearFolio($document->folio),
            'turnos' => $document->turnos,
            'grupos' => $grupos,
            'emitidoPor' => $usuario,
            'emitidoAt' => now(),
            'qrImagen' => $qrImagen,
            'archivosQr' => $archivosQr,
            'logos' => $this->cargarLogos(),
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

    /**
     * @param  iterable<int, Archivo>  $archivos
     * @return array<int, array{tipo: string, version: int, titulo: string, qrImagen: string}>
     */
    private function archivosQr(iterable $archivos): array
    {
        return collect($archivos)->map(function (Archivo $archivo): array {
            return [
                'tipo' => $this->etiquetaTipoArchivo($archivo->tipo),
                'version' => $archivo->version,
                'titulo' => $archivo->original_name,
                'qrImagen' => $this->generarQrBase64(
                    URL::signedRoute('archivos.publicos.show', ['archivo' => $archivo->id]),
                    90,
                    2,
                ),
            ];
        })->all();
    }

    private function etiquetaTipoArchivo(TipoArchivo $tipo): string
    {
        return match ($tipo) {
            TipoArchivo::Original => 'Original',
            TipoArchivo::Acuse => 'Acuse',
            TipoArchivo::Evidencia => 'Evidencia',
            TipoArchivo::Resolucion => 'Resolución',
        };
    }

    private function generarQrBase64(string $data, int $size = 130, int $margin = 4): string
    {
        $qr = (new Builder(
            writer: new PngWriter,
            data: $data,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: $margin,
        ))->build();

        return 'data:image/png;base64,'.base64_encode($qr->getString());
    }

    private function formatearFolio(string $folio): string
    {
        return str_replace('-', ' / ', $folio);
    }

    private function areaOrigen(?User $usuario): string
    {
        if ($usuario === null) {
            return 'área no identificada';
        }

        $usuario->loadMissing([
            'area:id,nombre,siglas',
            'titular:id,nombre,area_id',
            'titular.area:id,nombre,siglas',
            'titularComoResponsable:id,nombre,area_id',
            'titularComoResponsable.area:id,nombre,siglas',
        ]);

        $area = $usuario->area
            ?? $usuario->titular?->area
            ?? $usuario->titularComoResponsable?->area;

        if ($area === null) {
            return 'área no identificada';
        }

        return $area->siglas
            ? $area->nombre.' ('.$area->siglas.')'
            : $area->nombre;
    }

    /**
     * Carga los logotipos institucionales como data URIs para DomPDF.
     *
     * @return array{cdmx: string, margarita: string, mascota: string}
     */
    private function cargarLogos(): array
    {
        return [
            'cdmx' => $this->imagenDataUri(public_path('images/logos/logo_cdmx_comision.png'), 'image/png'),
            'margarita' => $this->imagenDataUri(public_path('images/logos/margarita_maza.png'), 'image/png'),
            'mascota' => $this->imagenDataUri(public_path('images/logos/mascota_mundial.png'), 'image/png'),
        ];
    }

    private function imagenDataUri(string $ruta, string $mime): string
    {
        if (! is_file($ruta)) {
            return '';
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            return '';
        }

        return 'data:'.$mime.';base64,'.base64_encode($contenido);
    }
}
