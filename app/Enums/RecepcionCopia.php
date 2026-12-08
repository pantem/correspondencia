<?php

namespace App\Enums;

enum RecepcionCopia: string
{
    case CorreoFisico = 'correo_fisico';
    case CorreoElectronico = 'correo_electronico';
}
