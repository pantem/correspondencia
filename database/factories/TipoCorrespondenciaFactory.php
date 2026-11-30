<?php

namespace Database\Factories;

use App\Models\TipoCorrespondencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TipoCorrespondencia>
 */
class TipoCorrespondenciaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->word(),
            'activo' => true,
        ];
    }
}
