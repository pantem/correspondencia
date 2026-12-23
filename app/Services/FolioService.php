<?php

namespace App\Services;

use App\Models\Area;
use App\Models\FolioAreaContador;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FolioService
{
    /**
     * Asigna el siguiente folio consecutivo del área (RF-06–RF-08).
     *
     * Formato SIGLAS-0001. Cada área mantiene su propio consecutivo, por lo
     * que el número puede repetirse entre áreas distintas. El bloqueo
     * SELECT ... FOR UPDATE evita folios duplicados dentro de la misma área.
     */
    public function siguiente(?Area $area): string
    {
        return DB::transaction(function () use ($area): string {
            $contador = $this->bloquearContador($area?->id ?? 0);

            $contador->ultimo_folio++;
            $contador->save();

            return sprintf('%s-%04d', $this->prefijo($area), $contador->ultimo_folio);
        });
    }

    private function prefijo(?Area $area): string
    {
        if ($area === null) {
            return 'GEN';
        }

        $siglas = Str::upper(Str::slug((string) $area->siglas, '-'));

        return $siglas !== '' ? $siglas : 'AREA'.$area->id;
    }

    private function bloquearContador(int $areaId): FolioAreaContador
    {
        $contador = FolioAreaContador::query()
            ->where('area_id', $areaId)
            ->lockForUpdate()
            ->first();

        if ($contador !== null) {
            return $contador;
        }

        try {
            FolioAreaContador::create(['area_id' => $areaId, 'ultimo_folio' => 0]);
        } catch (UniqueConstraintViolationException) {
            // Otro proceso creó el contador concurrentemente; se bloquea la fila existente.
        }

        return FolioAreaContador::query()
            ->where('area_id', $areaId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
