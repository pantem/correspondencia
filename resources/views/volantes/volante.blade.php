<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Volante {{ $folioFormateado }} · v{{ $version }}</title>
    @include('volantes.partials.estilos')
</head>
<body>
    @include('volantes.partials.pie')

    @include('volantes.partials.encabezado', [
        'tituloVolante' => 'VOLANTE DE TURNO',
        'subtituloVolante' => 'Versión '.$version.' · '.($origen->value === 'recepcion_inicial' ? 'Recepción inicial en Oficialía de Partes' : 'Turnado interno (no constituye nueva recepción)'),
    ])

    <table class="datos">
        <tr>
            <td class="etiqueta">Instrucción</td>
            <td class="valor">
                <span class="destacado">{{ $turno->tipo_asignacion->value === 'atencion' ? 'ATENCIÓN' : 'CONOCIMIENTO' }}</span>
                @if ($turno->instrucciones)
                    <div class="instruccion-detalle">{{ $turno->instrucciones }}</div>
                @endif
            </td>
        </tr>
        <tr>
            <td class="etiqueta">Turnado a</td>
            <td class="valor">
                <span class="destacado">
                    {{ $turno->areaDestino?->nombre ?? '—' }}@if ($turno->areaDestino?->siglas) ({{ $turno->areaDestino->siglas }})@endif
                </span>
                <div class="responsable-detalle">
                    Responsable: {{ $turno->responsable?->name ?? 'Sin asignar' }}
                </div>
            </td>
        </tr>
        <tr>
            <td class="etiqueta">Término</td>
            <td class="valor">{{ $turno->plazo?->format('d/m/Y') ?? $documento->plazo?->format('d/m/Y') ?? 'NO APLICA' }}</td>
        </tr>
        @include('volantes.partials.documento-datos-comunes')
    </table>

    @include('volantes.partials.resumen-anexos')

    <div class="movimiento">
        <strong>Datos del movimiento:</strong>
        @if ($movimiento)
            {{ ucfirst($movimiento->tipo->value) }} · {{ $movimiento->fecha->format('d/m/Y H:i') }} ·
            Registrado por {{ $movimiento->usuarioOrigen?->name ?? '—' }}
            @if ($movimiento->notas) — {{ $movimiento->notas }} @endif
        @else
            Turno generado directamente.
        @endif
        · Prioridad: {{ $documento->prioridad ?? '—' }}
        · Estado del turno: {{ ucfirst(str_replace('_', ' ', $turno->estado->value)) }}
    </div>

    @if (! empty($archivosQr))
    <div class="movimiento" style="margin-top: 8px;">
        <strong>Archivos digitalizados:</strong>
        <table style="width: 100%; margin-top: 6px; border-collapse: collapse;">
            <tr>
                @foreach ($archivosQr as $archivoQr)
                <td style="text-align: center; width: {{ 100 / count($archivosQr) }}%;">
                    <img src="{{ $archivoQr['qrImagen'] }}" alt="QR" style="width: 75px; height: 75px;">
                    <div style="font-size: 7.5pt; margin-top: 2px;">{{ $archivoQr['titulo'] }}</div>
                </td>
                @endforeach
            </tr>
        </table>
    </div>
    @endif

    <div class="emision-meta">
        Volante v{{ $version }} del turno #{{ $turno->id }} · Emitido por {{ $emitidoPor->name }} el {{ $emitidoAt->format('d/m/Y H:i') }}
    </div>
</body>
</html>
