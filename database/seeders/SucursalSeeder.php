<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use Illuminate\Database\Seeder;

class SucursalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            [
                'nombre' => 'Farmacia Central',
                'direccion' => 'Av. Principal 123, Centro',
                'telefono' => '555-0101',
                'estado' => true,
            ],
            [
                'nombre' => 'Farmacia Norte',
                'direccion' => 'Calle Norte 456, Zona Norte',
                'telefono' => '555-0102',
                'estado' => true,
            ],
        ] as $sucursal) {
            Sucursal::query()->updateOrCreate(
                ['nombre' => $sucursal['nombre']],
                $sucursal,
            );
        }
    }
}
