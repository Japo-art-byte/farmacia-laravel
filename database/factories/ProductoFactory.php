<?php

namespace Database\Factories;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo_producto' => 'MED-'.fake()->unique()->numerify('####'),
            'nombre_comercial' => fake()->words(2, true),
            'nombre_generico' => fake()->word(),
            'concentracion' => fake()->randomElement(['500 mg', '10 mg', '5 %', '1000 IU']),
            'unidad_medida' => fake()->randomElement(['mg', '%', 'IU']),
            'usa_receta' => false,
            'imagen' => null,
            'imagen_generada' => false,
        ];
    }
}
