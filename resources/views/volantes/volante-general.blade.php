<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Volante general {{ $folioFormateado }}</title>
    @include('volantes.partials.estilos')
</head>
<body>
    @include('volantes.partials.pie')

    @include('volantes.partials.encabezado', [
        'tituloVolante' => 'VOLANTE GENERAL',
    ])

    <table class="datos">
        @if ($documento->tipo_correspondencia)
        <tr>
            <td class="etiqueta">Tipo de correspondencia</td>
            <td class="valor">{{ ucfirst($documento->tipo_correspondencia) }}</td>
        </tr>
        @endif
        <tr>
            <td class="etiqueta">Término / Plazo Atención</td>
            <td class="valor">{{ $documento->plazo?->format('d/m/Y') ?? 'NO APLICA' }}</td>
        </tr>
        @include('volantes.partials.documento-datos-comunes')
    </table>

    @include('volantes.partials.resumen-anexos')

    @php
        $agrupadoPorRaiz = isset($grupos);
        $gruposTurnos = $grupos ?? collect([
            ['raiz' => null, 'turnos' => $turnos],
        ]);

        if ($gruposTurnos->isEmpty()) {
            $gruposTurnos = collect([
                ['raiz' => null, 'turnos' => collect()],
            ]);
        }
    @endphp

    <div class="titulo-seccion">
        Turnos del documento ({{ $turnos->count() }})
        <span class="conteo">· más recientes al inicio</span>
    </div>

    @foreach ($gruposTurnos as $grupo)
        @if ($agrupadoPorRaiz)
        <div class="recuadro-raiz">
            <div class="titulo-raiz">
                {{ $grupo['raiz']?->nombre ?? 'Sin área jerárquica' }}
                @if ($grupo['raiz']?->siglas) ({{ $grupo['raiz']->siglas }}) @endif
                <span class="conteo">· {{ $grupo['turnos']->count() }} turno(s)</span>
            </div>
        @endif

        <table class="turnos">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 29%;">Área destino / instrucciones</th>
                    <th style="width: 10%;">Tipo</th>
                    <th style="width: 10%;">Estado</th>
                    <th style="width: 14%;">Responsable</th>
                    <th style="width: 15%;">Registrado</th>
                    <th style="width: 9%;">Plazo</th>
                    <th style="width: 8%;">Pendiente de atención</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($grupo['turnos'] as $turno)
                <tr>
                    <td style="text-align: center;">#{{ $turno->id }}</td>
                    <td>
                        <div class="area">
                            {{ $turno->areaDestino?->nombre ?? '—' }}
                            @if ($turno->areaDestino?->siglas) ({{ $turno->areaDestino->siglas }}) @endif
                        </div>
                        <div class="origen-turno">
                            {{ $turno->es_turnado_inicial ? 'Inicial' : 'Interno' }}
                        </div>
                        @if ($turno->instrucciones)
                        <div class="instrucciones">{{ $turno->instrucciones }}</div>
                        @endif
                        @if ($turno->movimientosTrazabilidad->isNotEmpty())
                        <div class="trazabilidad">
                            <div class="trazabilidad-titulo">Trazabilidad</div>
                            @foreach ($turno->movimientosTrazabilidad as $movimiento)
                            <div class="trazabilidad-item">
                                <span class="trazabilidad-evento">
                                    {{ $movimiento->tipo->value === 'reasignacion' ? 'Reasignación' : 'Cancelación' }}
                                </span>
                                · {{ $movimiento->fecha?->format('d/m/Y H:i') ?? '—' }}
                                @if ($movimiento->tipo->value === 'reasignacion' && $movimiento->responsableAnterior)
                                    · Responsable anterior: {{ $movimiento->responsableAnterior->name }}
                                @endif
                                @if ($movimiento->usuarioOrigen)
                                    · Por: {{ $movimiento->usuarioOrigen->name }}
                                @endif
                                @if ($movimiento->notas)
                                    · {{ $movimiento->tipo->value === 'cancelacion' ? 'Motivo' : 'Notas' }}: {{ $movimiento->notas }}
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $turno->tipo_asignacion->value === 'atencion' ? 'Atención' : 'Conocimiento' }}</td>
                    <td style="text-align: center;">{{ ucfirst(str_replace('_', ' ', $turno->estado->value)) }}</td>
                    <td>{{ $turno->responsable?->name ?? 'Sin asignar' }}</td>
                    <td>
                        {{ $turno->turnadoPor?->name ?? '—' }}
                        <div class="fecha">{{ $turno->created_at?->format('d/m/Y H:i') }}</div>
                    </td>
                    <td style="text-align: center;">{{ $turno->plazo?->format('d/m/Y') ?? '—' }}</td>
                    <td style="text-align: center;">
                        @if ($turno->estaAbierto())
                            <span class="check">&#10003;</span>
                        @else
                            <span style="color: #9ca3af;">—</span>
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

        @if ($agrupadoPorRaiz)
        </div>
        @endif
    @endforeach

    <div class="leyenda">✓ = turno pendiente de atención (pendiente o en trámite).</div>
    
    @include('volantes.partials.archivos-qr')

    <div class="emision-meta">
        Volante general · Emitido por {{ $emitidoPor->name }} el {{ $emitidoAt->format('d/m/Y H:i') }}
    </div>
</body>
</html>
