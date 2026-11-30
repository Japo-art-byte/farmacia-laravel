<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Medicamentos',
            'Cuidado personal',
            'Vitaminas y suplementos',
            'Primeros auxilios',
            'Dispositivos médicos',
            'Dermocosmética',
            'Productos naturales',
            'Higiene bucal',
        ] as $nombre) {
            Categoria::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
