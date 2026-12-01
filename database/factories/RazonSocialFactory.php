<?php

namespace Database\Factories;

use App\Models\RazonSocial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RazonSocial>
 */
class RazonSocialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->company(),
            'activo' => true,
        ];
    }
}
