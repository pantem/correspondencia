<?php

namespace Database\Factories;

use App\Models\Procedencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Procedencia>
 */
class ProcedenciaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->bothify('Procedencia ###'),
            'activo' => true,
        ];
    }

    public function inactiva(): static
    {
        return $this->state(fn (): array => [
            'activo' => false,
        ]);
    }
}
