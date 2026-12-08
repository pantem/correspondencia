<?php

namespace Database\Factories;

use App\Enums\RecepcionCopia;
use App\Models\CopiaConocimiento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CopiaConocimiento>
 */
class CopiaConocimientoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'folio' => sprintf('%04d-%d', fake()->unique()->numberBetween(1, 9999), now()->year),
            'procedencia' => 'Ciudad de México',
            'recepcion_por' => RecepcionCopia::CorreoFisico,
            'fecha' => now()->subDays(fake()->numberBetween(1, 30))->toDateString(),
            'dependencia' => fake()->company(),
            'remitente' => fake()->name(),
            'cargo' => fake()->jobTitle(),
            'numero_oficio' => 'OF-'.fake()->unique()->numberBetween(1, 99999),
            'asunto' => fake()->sentence(6),
            'codigo_vivienda' => null,
            'resumen' => fake()->paragraph(),
            'original_name' => 'copia.pdf',
            'path' => 'copias-conocimiento/demo/copia.pdf',
            'sha256' => hash('sha256', 'copia'),
            'size' => 1024,
            'mime_type' => 'application/pdf',
            'user_id' => User::factory(),
        ];
    }
}
