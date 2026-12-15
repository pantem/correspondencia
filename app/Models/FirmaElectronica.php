<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'movimiento_id',
    'firmante_user_id',
    'titular_id',
    'certificado_id',
    'serial',
    'algoritmo',
    'hash_volante',
    'payload',
    'firma_digital',
    'fecha_firma',
    'ip_address',
    'user_agent',
])]
class FirmaElectronica extends Model
{
    protected $table = 'firmas_electronicas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_firma' => 'datetime',
        ];
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }

    public function firmante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'firmante_user_id');
    }

    public function titular(): BelongsTo
    {
        return $this->belongsTo(Titular::class);
    }

    public function certificado(): BelongsTo
    {
        return $this->belongsTo(Certificado::class);
    }
}
