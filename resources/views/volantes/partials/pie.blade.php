<div class="pie-institucional">
    <table class="pie-tabla">
        <tr>
            <td style="width: 48%;" class="pie-domicilio">
                Tlaxcoaque No. 8, Edificio “Juana de Arco”, Piso 3,<br>
                Col. Centro, Alcaldía Cuauhtémoc, C.P. 06080, Ciudad de México
            </td>
            <td style="width: 24%; text-align: center;">
                @if (! empty($logos['margarita']))
                    <img src="{{ $logos['margarita'] }}" alt="2026 Año de Margarita Maza" class="pie-logo-margarita">
                @endif
            </td>
            <td style="width: 28%; text-align: right;">
                @if (! empty($logos['mascota']))
                    <img src="{{ $logos['mascota'] }}" alt="2026 Año Mundialista" class="pie-logo-mascota">
                @endif
            </td>
        </tr>
    </table>
</div>
