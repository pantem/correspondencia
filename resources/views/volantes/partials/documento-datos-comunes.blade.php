<tr>
    <td class="etiqueta">Remitente</td>
    <td class="valor">
        {{ $documento->remitente ?: 'NO APLICA' }}
        @if ($documento->dependencia) · {{ $documento->dependencia }} @endif
    </td>
</tr>
<tr>
    <td class="etiqueta">Cargo del remitente</td>
    <td class="valor">{{ $documento->cargo_remitente ?: 'NO APLICA' }}</td>
</tr>
<tr>
    <td class="etiqueta">Número de oficio</td>
    <td class="valor">{{ $documento->oficio_original ?: 'S/N' }}</td>
</tr>
<tr>
    <td class="etiqueta">Prioridad</td>
    <td class="valor">{{ ucfirst($documento->prioridad ?? '—') }}</td>
</tr>
<tr>
    <td class="etiqueta">Asunto</td>
    <td class="valor"><strong>{{ $documento->asunto }}</strong></td>
</tr>
@if ($documento->observaciones)
<tr>
    <td class="etiqueta">Observaciones</td>
    <td class="valor">{{ $documento->observaciones }}</td>
</tr>
@endif
@if (! empty($documento->datos_extra['codigo_vivienda']))
<tr>
    <td class="etiqueta">Código de vivienda</td>
    <td class="valor">{{ $documento->datos_extra['codigo_vivienda'] }}</td>
</tr>
@endif
@if (! empty($documento->datos_extra['modelo_atencion']))
<tr>
    <td class="etiqueta">Modelo de atención</td>
    <td class="valor">{{ $documento->datos_extra['modelo_atencion'] }}</td>
</tr>
@endif
@if (! empty($documento->datos_extra['nombre_razon_social']))
<tr>
    <td class="etiqueta">Nombre o Razón Social</td>
    <td class="valor">{{ $documento->datos_extra['nombre_razon_social'] }}</td>
</tr>
@endif
