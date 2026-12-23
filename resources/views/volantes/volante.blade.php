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
        'tituloVolante' => $tituloVolante ?? 'VOLANTE DE TURNO',
        'subtituloVolante' => $subtituloVolante ?? 'Versión '.$version.' · '.(
            $origen->value === 'recepcion_inicial'
                ? 'Recepción inicial en '.($areaOrigen ?? 'área no identificada')
                : 'Turnado interno desde '.($areaOrigen ?? 'área no identificada').' (no constituye nueva recepción)'
        ),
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
            <td class="etiqueta">Término / Plazo Atención</td>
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
        · Estado del turno: {{ ucfirst(str_replace('_', ' ', $turno->estado->value)) }}
    </div>

    @include('volantes.partials.archivos-qr')

    @include('volantes.partials.firma-electronica', ['firmaElectronica' => $firmaElectronica ?? null])

    <div class="emision-meta">
        Volante v{{ $version }} del turno #{{ $turno->id }} · Emitido por {{ $emitidoPor->name }} el {{ $emitidoAt->format('d/m/Y H:i') }}
    </div>
</body>
</html>
