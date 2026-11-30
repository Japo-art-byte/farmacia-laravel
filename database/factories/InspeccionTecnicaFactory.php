<?php

namespace Database\Factories;

use App\Models\InspeccionTecnica;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InspeccionTecnica>
 */
class InspeccionTecnicaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'producto_id' => Producto::factory(),
            'fecha' => fake()->date(),
            'inspector' => fake()->name(),
            'resultado' => fake()->randomElement(array_keys(InspeccionTecnica::RESULTADOS)),
            'descripcion' => fake()->sentence(),
            'hallazgos' => fake()->optional()->sentence(),
            'recomendaciones' => fake()->optional()->sentence(),
        ];
    }
}
