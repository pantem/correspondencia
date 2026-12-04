<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Volante general {{ $documento->folio }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10pt;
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
        .titulo-seccion {
            margin-top: 16px;
            padding-bottom: 4px;
            border-bottom: 1.5px solid #8b1538;
            font-size: 11pt;
            font-weight: bold;
            color: #8b1538;
        }
        .titulo-seccion .conteo { font-size: 9pt; font-weight: normal; color: #666; }
        table.turnos { width: 100%; border-collapse: collapse; margin-top: 8px; table-layout: fixed; }
        table.turnos th {
            background: #8b1538;
            color: #ffffff;
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 5px 4px;
            text-align: left;
        }
        table.turnos td {
            border: 1px solid #e4d9de;
            padding: 5px 4px;
            font-size: 8pt;
            vertical-align: top;
            word-wrap: break-word;
            word-break: break-word;
        }
        table.turnos tr { page-break-inside: avoid; }
        table.turnos .area { font-weight: bold; }
        table.turnos .instrucciones { color: #666; font-size: 7.5pt; margin-top: 2px; }
        table.turnos .fecha { color: #666; font-size: 7.5pt; }
        .check { color: #16a34a; font-size: 13pt; font-weight: bold; }
        .vacio { text-align: center; color: #666; padding: 12px; }
        .leyenda { margin-top: 6px; font-size: 7.5pt; color: #666; }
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
        <p class="sub">Sistema de Correspondencia · Volante general de turnado</p>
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
                <td style="text-align:right;">
                    <table style="margin-left:auto;"><tr>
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
                <td class="ancho">
                    <span class="etiqueta">Tipo de correspondencia</span>
                    {{ $documento->tipo_correspondencia }}
                </td>
                <td class="ancho">
                    <span class="etiqueta">Prioridad</span>
                    {{ $documento->prioridad ?? '—' }}
                </td>
            </tr>
            @endif
            <tr>
                <td class="ancho">
                    <span class="etiqueta">Fecha del documento</span>
                    {{ $documento->fecha_documento?->format('d/m/Y') ?? '—' }}
                </td>
                <td class="ancho">
                    <span class="etiqueta">Fecha de recepción</span>
                    {{ $documento->fecha_recepcion?->format('d/m/Y') ?? '—' }}
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="etiqueta">Remitente</span>
                    {{ $documento->remitente ?? '—' }}
                    @if ($documento->dependencia) · {{ $documento->dependencia }} @endif
                    @if ($documento->cargo_remitente) · {{ $documento->cargo_remitente }} @endif
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="etiqueta">Asunto</span>
                    {{ $documento->asunto }}
                </td>
            </tr>
        </table>

        <div class="titulo-seccion">
            Turnos del documento
            <span class="conteo">({{ $turnos->count() }}) · más recientes al inicio</span>
        </div>

        <table class="turnos">
            <thead>
                <tr>
                    <th style="width:5%;">#</th>
                    <th style="width:30%;">Área destino / instrucciones</th>
                    <th style="width:10%;">Tipo</th>
                    <th style="width:10%;">Estado</th>
                    <th style="width:15%;">Responsable</th>
                    <th style="width:15%;">Registrado</th>
                    <th style="width:8%;">Plazo</th>
                    <th style="width:7%;">Pendiente de atención</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($turnos as $turno)
                <tr>
                    <td>#{{ $turno->id }}</td>
                    <td>
                        <div class="area">
                            {{ $turno->areaDestino?->nombre ?? '—' }}
                            @if ($turno->areaDestino?->siglas) ({{ $turno->areaDestino->siglas }}) @endif
                            <span style="font-weight:normal; font-size:7.5pt; color:#888;">
                                · {{ $turno->es_turnado_inicial ? 'inicial' : 'interno' }}
                            </span>
                        </div>
                        @if ($turno->instrucciones)
                        <div class="instrucciones">{{ $turno->instrucciones }}</div>
                        @endif
                    </td>
                    <td>{{ $turno->tipo_asignacion->value === 'atencion' ? 'Atención' : 'Conocimiento' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $turno->estado->value)) }}</td>
                    <td>{{ $turno->responsable?->name ?? 'Sin asignar' }}</td>
                    <td>
                        {{ $turno->turnadoPor?->name ?? '—' }}
                        <div class="fecha">{{ $turno->created_at?->format('d/m/Y H:i') }}</div>
                    </td>
                    <td>{{ $turno->plazo?->format('d/m/Y') ?? '—' }}</td>
                    <td style="text-align:center;">
                        @if ($turno->estaAbierto())
                            <span class="check">&#10003;</span>
                        @else
                            <span style="color:#999;">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="vacio">El documento aún no tiene turnos registrados.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="leyenda">✓ = turno pendiente de atención (pendiente o en trámite).</div>

        <div class="pie">
            <div class="fila"><strong>Volante general</strong> · Folio {{ $documento->folio }}-{{ $documento->anio }}</div>
            <div class="fila">Emitido por {{ $emitidoPor->name }} el {{ $emitidoAt->format('d/m/Y H:i') }}</div>
            <div class="fila">Documento generado electrónicamente por el Sistema de Correspondencia de la Comisión para la Reconstrucción.</div>
            <div class="nota">Este volante general concentra el historial de turnado del documento y no sustituye los volantes emitidos por cada turno.</div>
        </div>
    </div>
</body>
</html>
