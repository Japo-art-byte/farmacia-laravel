<?php

namespace Database\Factories;

use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empleado>
 */
class EmpleadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usuario_id' => User::factory(),
            'sucursal_id' => Sucursal::factory(),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'tipo_doc' => fake()->randomElement(['CI', 'DNI', 'RUC', 'PASAPORTE', 'OTRO']),
            'numero_doc' => fake()->unique()->numerify('##########'),
            'telefono' => fake()->phoneNumber(),
            'direccion' => fake()->address(),
            'profesion' => fake()->jobTitle(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-65 years', '-18 years')->format('Y-m-d'),
            'genero' => fake()->randomElement(['M', 'F']),
            'avatar' => null,
            'estado' => 'activo',
        ];
    }
}
