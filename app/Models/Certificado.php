<?php

namespace App\Models;

use App\Enums\EstadoCertificado;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'serial',
    'subject',
    'fingerprint',
    'algoritmo',
    'certificado_pem',
    'path',
    'valido_desde',
    'valido_hasta',
    'activado_at',
    'revocado_at',
    'motivo_revocacion',
    'emitido_por',
])]
class Certificado extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valido_desde' => 'datetime',
            'valido_hasta' => 'datetime',
            'activado_at' => 'datetime',
            'revocado_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emitidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitido_por');
    }

    /**
     * @return HasMany<FirmaElectronica>
     */
    public function firmas(): HasMany
    {
        return $this->hasMany(FirmaElectronica::class);
    }

    public function estado(): EstadoCertificado
    {
        if ($this->revocado_at !== null) {
            return EstadoCertificado::Revocado;
        }

        if ($this->valido_hasta->isPast()) {
            return EstadoCertificado::Vencido;
        }

        if ($this->activado_at === null) {
            return EstadoCertificado::PendienteActivacion;
        }

        $diasAviso = (int) config('certificados.dias_aviso_vencimiento', 30);

        if ($this->valido_hasta->lte(now()->addDays($diasAviso))) {
            return EstadoCertificado::PorVencer;
        }

        return EstadoCertificado::Vigente;
    }

    public function estaActivo(): bool
    {
        return in_array($this->estado(), [EstadoCertificado::Vigente, EstadoCertificado::PorVencer], true);
    }

    public function diasParaVencer(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->valido_hasta->startOfDay(), false);
    }
}
