<?php

namespace Database\Seeders;

use App\Models\Laboratorio;
use Illuminate\Database\Seeder;

class LaboratorioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Bayer',
            'Pfizer',
            'Abbott',
            'Sanofi',
            'Genfar',
            'La Santé',
            'Bago',
            'MK',
        ] as $nombre) {
            Laboratorio::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
