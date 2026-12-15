<?php

namespace App\Models;

use App\Enums\RecepcionCopia;
use Database\Factories\CopiaConocimientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'folio',
    'procedencia',
    'recepcion_por',
    'fecha',
    'dependencia',
    'remitente',
    'cargo',
    'numero_oficio',
    'asunto',
    'codigo_vivienda',
    'resumen',
    'original_name',
    'path',
    'sha256',
    'size',
    'mime_type',
    'user_id',
    'document_id',
])]
class CopiaConocimiento extends Model
{
    /** @use HasFactory<CopiaConocimientoFactory> */
    use HasFactory;

    protected $table = 'copias_conocimiento';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'recepcion_por' => RecepcionCopia::class,
            'size' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }
}
