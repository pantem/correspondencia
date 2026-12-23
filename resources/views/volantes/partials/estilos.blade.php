<style>
    @page {
        margin: 50mm 13mm 27mm 13mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 9pt;
        color: #1f2937;
        margin: 0;
    }

    .guinda {
        color: #7d1836;
    }

    /* Encabezado institucional fijo en cada página */
    .encabezado-fijo {
        position: fixed;
        top: -44mm;
        left: 0;
        right: 0;
    }

    /* Encabezado superior institucional */
    table.encabezado {
        width: 100%;
        border-collapse: collapse;
    }

    table.encabezado td {
        vertical-align: top;
        padding: 0;
    }

    .logo-cdmx {
        width: 160px;
        height: auto;
    }

    .institucion-bloque {
        display: inline-block;
        text-align: left;
        margin-bottom: 6px;
    }

    .institucion-titulo {
        font-size: 11.5pt;
        font-weight: bold;
        color: #111827;
        letter-spacing: 0.3px;
        line-height: 1.15;
    }

    .institucion-sub {
        font-size: 8pt;
        color: #222222;
        line-height: 1.28;
        margin-top: 2px;
    }

    .qr-superior {
        text-align: right;
    }

    .qr-superior img {
        width: 82px;
        height: 82px;
    }

    .titulo-volante {
        font-size: 13pt;
        font-weight: bold;
        color: #7d1836;
        letter-spacing: 0.3px;
        margin: 0;
        white-space: nowrap;
    }

    .titulo-volante .folio-valor {
        margin-left: 10px;
    }

    .subtitulo-volante {
        font-size: 7.5pt;
        color: #4b5563;
        margin-top: 2px;
    }

    /* Barra resumen: Folio Ventanilla / Folio INVI / Fecha */
    table.resumen-folios {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
    }

    table.resumen-folios th {
        background: #7d1836;
        color: #ffffff;
        font-size: 7.5pt;
        font-weight: bold;
        text-transform: uppercase;
        text-align: center;
        padding: 4px 6px;
        border: 1px solid #7d1836;
    }

    table.resumen-folios td {
        border: 1px solid #c9c9cf;
        text-align: center;
        padding: 5px 6px;
        font-size: 9.5pt;
        font-weight: bold;
        color: #7d1836;
    }

    /* Tabla principal de datos */
    table.datos {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    table.datos td {
        border: 1px solid #c9c9cf;
        padding: 5px 8px;
        vertical-align: middle;
        font-size: 8.5pt;
        line-height: 1.3;
    }

    table.datos td.etiqueta {
        width: 38%;
        background: #f3f4f6;
        color: #374151;
        text-align: center;
        font-size: 8pt;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    table.datos td.valor {
        width: 62%;
        background: #ffffff;
        color: #111827;
    }

    table.datos .destacado {
        color: #7d1836;
        font-weight: bold;
    }

    table.datos .instruccion-detalle {
        margin-top: 3px;
        font-weight: normal;
        color: #1f2937;
    }

    table.datos .responsable-detalle {
        margin-top: 2px;
        font-size: 8pt;
        color: #4b5563;
    }

    /* Bloques de ancho completo: Resumen y Anexos */
    table.bloque-texto {
        width: 100%;
        border-collapse: collapse;
        margin-top: 0;
    }

    table.bloque-texto.separado {
        margin-top: 8px;
    }

    table.bloque-texto th {
        background: #7d1836;
        color: #ffffff;
        font-size: 8pt;
        font-weight: bold;
        text-transform: uppercase;
        text-align: center;
        padding: 4px 8px;
        border: 1px solid #7d1836;
        letter-spacing: 0.4px;
    }

    table.bloque-texto td {
        border: 1px solid #c9c9cf;
        border-top: none;
        padding: 7px 10px;
        font-size: 8.5pt;
        line-height: 1.35;
        color: #1f2937;
    }

    table.bloque-texto td.centrado {
        text-align: center;
    }

    /* Sección de turnos (volante general) */
    .titulo-seccion {
        margin-top: 12px;
        font-size: 9pt;
        font-weight: bold;
        color: #7d1836;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .titulo-seccion .conteo {
        font-weight: normal;
        color: #4b5563;
    }

    /* Recuadro por área raíz en el volante general */
    .recuadro-raiz {
        margin-top: 8px;
        padding: 6px 7px 8px;
        border: 1px solid #d7c2c9;
        background: #fdfbfc;
    }

    .titulo-raiz {
        font-size: 8pt;
        font-weight: bold;
        color: #7d1836;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 4px;
    }

    .titulo-raiz .conteo {
        font-weight: normal;
        color: #4b5563;
        text-transform: none;
        letter-spacing: normal;
    }

    table.turnos {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
        table-layout: fixed;
    }

    table.turnos th {
        background: #7d1836;
        color: #ffffff;
        font-size: 6.8pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 5px 4px;
        text-align: center;
        border: 1px solid #7d1836;
        vertical-align: middle;
    }

    table.turnos td {
        border: 1px solid #c9c9cf;
        padding: 4px 5px;
        font-size: 7.5pt;
        vertical-align: middle;
        word-wrap: break-word;
        word-break: break-word;
        color: #1f2937;
    }

    table.turnos tr {
        page-break-inside: avoid;
    }

    table.turnos .area {
        font-weight: bold;
    }

    table.turnos .origen-turno {
        font-weight: normal;
        font-size: 7pt;
        color: #4b5563;
    }

    table.turnos .instrucciones {
        color: #4b5563;
        font-size: 7pt;
        margin-top: 2px;
    }

    table.turnos .trazabilidad {
        margin-top: 4px;
        padding-top: 3px;
        border-top: 1px dashed #d1d5db;
        font-size: 6.7pt;
        color: #4b5563;
    }

    table.turnos .trazabilidad-titulo {
        font-weight: bold;
        color: #7d1836;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }

    table.turnos .trazabilidad-item {
        margin-top: 1px;
        line-height: 1.3;
    }

    table.turnos .trazabilidad-evento {
        font-weight: bold;
        color: #374151;
    }

    table.turnos .fecha {
        color: #4b5563;
        font-size: 7pt;
    }

    .check {
        color: #16a34a;
        font-size: 11pt;
        font-weight: bold;
    }

    .vacio {
        text-align: center;
        color: #6b7280;
        padding: 10px;
    }

    .leyenda {
        margin-top: 5px;
        font-size: 7pt;
        color: #4b5563;
    }

    /* Movimiento y archivos digitalizados (volante de turno) */
    .movimiento {
        margin-top: 10px;
        background: #faf6f7;
        border-left: 3px solid #7d1836;
        border-top: 1px solid #e5e7eb;
        border-right: 1px solid #e5e7eb;
        border-bottom: 1px solid #e5e7eb;
        padding: 6px 9px;
        font-size: 8pt;
        line-height: 1.35;
    }

    .movimiento strong {
        color: #7d1836;
    }

    table.archivos-qr {
        width: 100%;
        margin-top: 6px;
        border-collapse: collapse;
        table-layout: fixed;
    }

    table.archivos-qr td {
        width: 25%;
        text-align: center;
        vertical-align: top;
        padding: 4px;
    }

    table.archivos-qr img {
        width: 75px;
        height: 75px;
    }

    table.archivos-qr .archivo-titulo {
        font-size: 7.5pt;
        margin-top: 2px;
        word-wrap: break-word;
        word-break: break-word;
    }

    table.archivos-qr .archivo-tipo {
        display: block;
        font-weight: bold;
        color: #374151;
    }

    table.archivos-qr .archivo-nombre {
        display: block;
        color: #4b5563;
    }

    .firma-electronica {
        margin-top: 8px;
        border: 1px solid #a7f3d0;
        background: #ecfdf5;
        padding: 7px 9px;
        font-size: 7.8pt;
        line-height: 1.4;
        color: #064e3b;
    }

    .firma-electronica .firma-titulo {
        color: #065f46;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 3px;
    }

    .firma-electronica .firma-hash {
        font-size: 6.8pt;
        word-wrap: break-word;
        word-break: break-all;
    }

    .emision-meta {
        margin-top: 8px;
        font-size: 7pt;
        color: #6b7280;
    }

    /* Pie institucional fijo en cada página */
    .pie-institucional {
        position: fixed;
        left: 0;
        right: 0;
        bottom: -22mm;
        height: 20mm;
        border-top: 2px solid #7d1836;
        padding-top: 5px;
    }

    table.pie-tabla {
        width: 100%;
        border-collapse: collapse;
    }

    table.pie-tabla td {
        vertical-align: middle;
        padding: 0;
    }

    .pie-domicilio {
        font-size: 7.5pt;
        line-height: 1.35;
        color: #1f2937;
    }

    .pie-logo-margarita {
        height: 46px;
        width: auto;
    }

    .pie-logo-mascota {
        height: 48px;
        width: auto;
    }
</style>
