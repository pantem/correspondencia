@if (! empty($archivosQr))
<div class="movimiento archivos-digitalizados">
    <strong>Archivos digitalizados:</strong>
    <table class="archivos-qr">
        @foreach (collect($archivosQr)->chunk(4) as $fila)
        <tr>
            @foreach ($fila as $archivoQr)
            <td>
                <img src="{{ $archivoQr['qrImagen'] }}" alt="QR">
                <div class="archivo-titulo">{{ $archivoQr['titulo'] }}</div>
            </td>
            @endforeach
            @for ($i = $fila->count(); $i < 4; $i++)
            <td></td>
            @endfor
        </tr>
        @endforeach
    </table>
</div>
@endif
