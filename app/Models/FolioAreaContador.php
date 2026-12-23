<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['area_id', 'ultimo_folio'])]
class FolioAreaContador extends Model
{
    protected $table = 'folios_area_contador';

    protected $primaryKey = 'area_id';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area_id' => 'integer',
            'ultimo_folio' => 'integer',
        ];
    }
}
