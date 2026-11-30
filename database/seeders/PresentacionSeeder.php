<?php

namespace Database\Seeders;

use App\Models\Presentacion;
use Illuminate\Database\Seeder;

class PresentacionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Caja',
            'Frasco',
            'Blíster',
            'Tubo',
            'Ampolla',
            'Sobre',
        ] as $nombre) {
            Presentacion::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
