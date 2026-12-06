@if ($documento->resumen)
<table class="bloque-texto">
    <thead>
        <tr>
            <th>Resumen</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $documento->resumen }}</td>
        </tr>
    </tbody>
</table>
@endif

@if ($documento->anexos)
<table class="bloque-texto">
    <thead>
        <tr>
            <th>Anexos</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="centrado">{{ $documento->anexos }}</td>
        </tr>
    </tbody>
</table>
@endif
