<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Volante {{ $documento->folio }} · v{{ $version }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5pt;
            color: #2b2b2b;
            margin: 0;
        }
        .banda {
            background: #8b1538;
            color: #ffffff;
            padding: 14px 18px;
        }
        .banda h1 {
            font-size: 15pt;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .banda .sub {
            font-size: 9.5pt;
            color: #f3d9e2;
            margin: 3px 0 0;
        }
        .marca {
            border-bottom: 3px solid #c9961a;
            height: 6px;
        }
        .cuerpo { padding: 16px 18px 8px; }
        table.layout { width: 100%; border-collapse: collapse; }
        table.layout td { vertical-align: top; padding: 0; }
        .folio-caja {
            border: 1.5px solid #8b1538;
            padding: 8px 12px;
            text-align: center;
            width: 210px;
        }
        .folio-caja .etiqueta {
            font-size: 8pt;
            color: #8b1538;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .folio-caja .folio {
            font-size: 20pt;
            font-weight: bold;
            color: #8b1538;
        }
        .qr-caja { text-align: center; width: 150px; }
        .qr-caja img { width: 130px; height: 130px; }
        .qr-caja .pie { font-size: 7pt; color: #666; margin-top: 2px; }
        .sello-origen {
            margin-top: 14px;
            padding: 7px 10px;
            font-size: 9.5pt;
            font-weight: bold;
            text-align: center;
        }
        .sello-origen.inicial { background: #fbf0f4; border: 1.5px solid #8b1538; color: #8b1538; }
        .sello-origen.interno { background: #fdf6e3; border: 1.5px dashed #c9961a; color: #7a5c05; }
        .datos { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .datos td { border: 1px solid #e4d9de; padding: 6px 8px; vertical-align: top; }
        .datos .etiqueta {
            display: block;
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #8b1538;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .datos .ancho { width: 50%; }
        .completo { width: 100%; }
        .movimiento {
            margin-top: 12px;
            background: #fbf7f3;
            border-left: 4px solid #c9961a;
            padding: 8px 10px;
            font-size: 9pt;
        }
        .movimiento strong { color: #3f1220; }
        .pie {
            margin-top: 16px;
            border-top: 1px solid #e4d9de;
            padding-top: 8px;
            font-size: 8pt;
            color: #666;
        }
        .pie .fila { margin-bottom: 2px; }
        .nota {
            margin-top: 6px;
            font-size: 7.5pt;
            color: #888;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="banda">
        <h1>COMISIÓN PARA LA RECONSTRUCCIÓN</h1>
        <p class="sub">Sistema de Correspondencia · Volante de turno · Versión {{ $version }}</p>
    </div>
    <div class="marca"></div>

    <div class="cuerpo">
        <table class="layout">
            <tr>
                <td>
                    <div class="folio-caja">
                        <div class="etiqueta">Folio principal</div>
                        <div class="folio">{{ $documento->folio }}</div>
                    </div>
                </td>
                <td style="text-align:center;">
                    <table style="margin:0 auto;"><tr>
                        <td style="padding-right:10px;">
                            <div class="sello-origen {{ $origen->value === 'recepcion_inicial' ? 'inicial' : 'interno' }}" style="margin-top:6px; width:250px;">
                                @if ($origen->value === 'recepcion_inicial')
                                    RECEPCIÓN INICIAL EN OFICIALÍA DE PARTES
                                @else
                                    TURNADO INTERNO<br><span style="font-weight:normal; font-size:8pt;">No constituye una nueva recepción en Oficialía de Partes</span>
                                @endif
                            </div>
                        </td>
                        <td class="qr-caja">
                            <img src="{{ $qrImagen }}" alt="QR">
                            <div class="pie">Consulte el estado con este folio</div>
                        </td>
                    </tr></table>
                </td>
            </tr>
        </table>

        <table class="datos">
            @if ($documento->tipo_correspondencia)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Tipo de correspondencia</span>
                    {{ $documento->tipo_correspondencia }}
                </td>
            </tr>
            @endif
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Fecha del documento</span>
                    {{ $documento->fecha_documento?->format('d/m/Y') ?? '—' }}
                </td>
            </tr>
            @if ($documento->fecha_recepcion)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Fecha de recepción</span>
                    {{ $documento->fecha_recepcion->format('d/m/Y') }}
                </td>
            </tr>
            @endif
            @if ($documento->oficio_original)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Oficio original</span>
                    {{ $documento->oficio_original }}
                </td>
            </tr>
            @endif
            @if ($documento->remitente || $documento->dependencia || $documento->cargo_remitente)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Remitente</span>
                    {{ $documento->remitente ?? '' }}
                    @if ($documento->dependencia) · {{ $documento->dependencia }} @endif
                    @if ($documento->cargo_remitente) · {{ $documento->cargo_remitente }} @endif
                </td>
            </tr>
            @endif
            @if ($documento->canal_recepcion)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Canal de recepción</span>
                    {{ $documento->canal_recepcion }}
                </td>
            </tr>
            @endif
            @if ($documento->prioridad)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Prioridad</span>
                    {{ $documento->prioridad }}
                </td>
            </tr>
            @endif
            @if ($documento->plazo)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Plazo</span>
                    {{ $documento->plazo->format('d/m/Y') }}
                </td>
            </tr>
            @endif
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Asunto</span>
                    {{ $documento->asunto }}
                </td>
            </tr>
            @if ($documento->resumen)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Resumen</span>
                    {{ $documento->resumen }}
                </td>
            </tr>
            @endif
            @if ($documento->observaciones)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Observaciones</span>
                    {{ $documento->observaciones }}
                </td>
            </tr>
            @endif
            @if ($documento->anexos)
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Anexos</span>
                    {{ $documento->anexos }}
                </td>
            </tr>
            @endif
            @if (! empty($documento->datos_extra['codigo_vivienda']))
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Código de vivienda</span>
                    {{ $documento->datos_extra['codigo_vivienda'] }}
                </td>
            </tr>
            @endif
            @if (! empty($documento->datos_extra['modelo_atencion']))
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Modelo de atención</span>
                    {{ $documento->datos_extra['modelo_atencion'] }}
                </td>
            </tr>
            @endif
            @if (! empty($documento->datos_extra['nombre_razon_social']))
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Nombre o Razón Social</span>
                    {{ $documento->datos_extra['nombre_razon_social'] }}
                </td>
            </tr>
            @endif
            <tr>
                <td class="ancho">
                    <span class="etiqueta">Destinatario (área destino)</span>
                    {{ $turno->areaDestino?->nombre ?? '—' }}
                    @if ($turno->areaDestino?->siglas) ({{ $turno->areaDestino->siglas }}) @endif
                </td>
                <td class="ancho">
                    <span class="etiqueta">Responsable vigente</span>
                    {{ $turno->responsable?->name ?? 'Sin asignar' }}
                </td>
            </tr>
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Tipo de asignación</span>
                    {{ $turno->tipo_asignacion->value === 'atencion' ? 'Atención (requiere respuesta)' : 'Conocimiento (no exige respuesta)' }}
                </td>
            </tr>
            <tr>
                <td class="completo" colspan="2">
                    <span class="etiqueta">Instrucciones</span>
                    {{ $turno->instrucciones ?: '—' }}
                </td>
            </tr>
        </table>

        <div class="movimiento">
            <strong>Datos del movimiento:</strong>
            @if ($movimiento)
                {{ ucfirst($movimiento->tipo->value) }} · {{ $movimiento->fecha->format('d/m/Y H:i') }} ·
                Registrado por {{ $movimiento->usuarioOrigen?->name ?? '—' }}
                @if ($movimiento->notas) — {{ $movimiento->notas }} @endif
            @else
                Turno generado directamente.
            @endif
            · Prioridad: {{ $documento->prioridad }}
            · Estado del turno: {{ str_replace('_', ' ', $turno->estado->value) }}
        </div>

        @if (! empty($archivosQr))
        <div class="movimiento" style="margin-top:12px;">
            <strong>Archivos digitalizados:</strong>
            <table style="width:100%; margin-top:6px;">
                <tr>
                    @foreach ($archivosQr as $archivoQr)
                    <td style="text-align:center; width:{{ 100 / count($archivosQr) }}%;">
                        <img src="{{ $archivoQr['qrImagen'] }}" alt="QR" style="width:80px;height:80px;">
                        <div style="font-size:8pt; margin-top:2px;">{{ $archivoQr['titulo'] }}</div>
                    </td>
                    @endforeach
                </tr>
            </table>
        </div>
        @endif

        <div class="pie">
            <div class="fila"><strong>Volante v{{ $version }}</strong> del turno #{{ $turno->id }} · Folio {{ $documento->folio }}-{{ $documento->anio }}</div>
            <div class="fila">Emitido por {{ $emitidoPor->name }} el {{ $emitidoAt->format('d/m/Y H:i') }}</div>
            <div class="fila">Documento generado electrónicamente por el Sistema de Correspondencia de la Comisión para la Reconstrucción.</div>
            <div class="nota">Este volante ampara el turno descrito. Turnados internos no representan una recepción nueva en Oficialía de Partes.</div>
        </div>
    </div>
</body>
</html>
