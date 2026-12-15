<div class="encabezado-fijo">
<table class="encabezado">
    <tr>
        <td style="width: 54%; vertical-align: top;">
            @if (! empty($logos['cdmx']))
                <img src="{{ $logos['cdmx'] }}" alt="Ciudad de México · Capital de la Transformación" class="logo-cdmx">
            @endif
        </td>
        <td style="width: 46%; vertical-align: top; text-align: right;" rowspan="2">
            <div class="institucion-bloque">
                <div class="institucion-titulo">SECRETARÍA DE VIVIENDA</div>
                <div class="institucion-sub">
                    DIRECCIÓN GENERAL DE LA COMISIÓN PARA LA<br>
                    RECONSTRUCCIÓN DE LA CIUDAD DE MÉXICO
                </div>
            </div>
            <div class="qr-superior">
                <img src="{{ $qrImagen }}" alt="QR">
            </div>
        </td>
    </tr>
    <tr>
        <td style="vertical-align: bottom; padding-bottom: 3px;">
            <div class="titulo-volante">
                {{ $tituloVolante }}:<span class="folio-valor">{{ $folioFormateado }}</span>
            </div>
            @if (! empty($subtituloVolante))
                <div class="subtitulo-volante">{{ $subtituloVolante }}</div>
            @endif
        </td>
    </tr>
</table>
</div>

<table class="resumen-folios">
    <thead>
        <tr>
            <th style="width: 42%;">FOLIO VENTANILLA <span style="font-weight: normal; text-transform: none;">(consecutivo de cada área)</span></th>
            <th style="width: 29%;">FOLIO INVI</th>
            <th style="width: 29%;">FECHA</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $folioFormateado }}</td>
            <td>{{ $documento->folio_invi ?: $documento->oficio_original ?: 'NO APLICA' }}</td>
            <td>{{ $documento->fecha_recepcion?->format('d/m/Y') ?? $documento->fecha_documento?->format('d/m/Y') ?? '—' }}</td>
        </tr>
    </tbody>
</table>
