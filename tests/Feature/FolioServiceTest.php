<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Document;
use App\Models\User;
use App\Services\FolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolioServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_formato_de_folio_es_siglas_del_area_mas_cuatro_digitos(): void
    {
        $area = Area::factory()->create(['siglas' => 'OP']);

        $folio = app(FolioService::class)->siguiente($area);

        $this->assertSame('OP-0001', $folio);
        $this->assertMatchesRegularExpression('/^OP-\d{4}$/', $folio);
    }

    public function test_consecutivo_se_incrementa_por_area(): void
    {
        $area = Area::factory()->create(['siglas' => 'OP']);
        $servicio = app(FolioService::class);

        $this->assertSame('OP-0001', $servicio->siguiente($area));
        $this->assertSame('OP-0002', $servicio->siguiente($area));
        $this->assertSame('OP-0003', $servicio->siguiente($area));
    }

    public function test_cada_area_tiene_su_propio_consecutivo(): void
    {
        $areaA = Area::factory()->create(['siglas' => 'OP']);
        $areaB = Area::factory()->create(['siglas' => 'DG']);
        $servicio = app(FolioService::class);

        $this->assertSame('OP-0001', $servicio->siguiente($areaA));
        $this->assertSame('DG-0001', $servicio->siguiente($areaB));
        $this->assertSame('OP-0002', $servicio->siguiente($areaA));
        $this->assertSame('DG-0002', $servicio->siguiente($areaB));
    }

    public function test_area_sin_siglas_usa_area_y_su_id(): void
    {
        $area = Area::factory()->create(['siglas' => null]);

        $this->assertSame('AREA'.$area->id.'-0001', app(FolioService::class)->siguiente($area));
    }

    public function test_sin_area_usa_el_contador_general(): void
    {
        $servicio = app(FolioService::class);

        $this->assertSame('GEN-0001', $servicio->siguiente(null));
        $this->assertSame('GEN-0002', $servicio->siguiente(null));
    }

    public function test_el_folio_nunca_se_reutiliza_en_la_misma_area(): void
    {
        $area = Area::factory()->create(['siglas' => 'OP']);
        $servicio = app(FolioService::class);

        $folios = collect(range(1, 25))->map(fn () => $servicio->siguiente($area));

        $this->assertSame(25, $folios->unique()->count());
        $this->assertSame('OP-0025', $folios->last());
    }

    public function test_el_documento_conserva_su_folio_tras_actualizaciones(): void
    {
        $user = User::factory()->create();

        $documento = Document::factory()->create([
            'user_id' => $user->id,
            'folio' => 'OP-0007',
            'anio' => 2027,
        ]);

        $documento->update(['asunto' => 'Asunto nuevo']);

        $this->assertSame('OP-0007', $documento->fresh()->folio);
    }
}
