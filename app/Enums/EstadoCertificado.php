<?php

namespace App\Enums;

enum EstadoCertificado: string
{
    case PendienteActivacion = 'pendiente_activacion';
    case Vigente = 'vigente';
    case PorVencer = 'por_vencer';
    case Vencido = 'vencido';
    case Revocado = 'revocado';
}
