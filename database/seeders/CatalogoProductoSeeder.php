<?php

namespace Database\Seeders;

use App\Models\DenominacionComunInternacional;
use App\Models\FormaFarmaceutica;
use App\Models\Presentacion;
use App\Models\Sinonimia;
use Illuminate\Database\Seeder;

class CatalogoProductoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['codigo' => 'tableta', 'etiqueta' => 'Tableta', 'descripcion' => 'Forma sólida para administración oral'],
            ['codigo' => 'capsula', 'etiqueta' => 'Cápsula', 'descripcion' => 'Forma sólida contenida en cápsula'],
            ['codigo' => 'jarabe', 'etiqueta' => 'Jarabe', 'descripcion' => 'Preparación líquida oral'],
            ['codigo' => 'inyectable', 'etiqueta' => 'Inyectable', 'descripcion' => 'Preparación para administración por vía inyectable'],
            ['codigo' => 'crema', 'etiqueta' => 'Crema', 'descripcion' => 'Preparación semisólida tópica'],
            ['codigo' => 'sobre', 'etiqueta' => 'Sobre', 'descripcion' => 'Forma individual en polvo o granulado'],
        ] as $forma) {
            FormaFarmaceutica::query()->updateOrCreate(
                ['codigo' => $forma['codigo']],
                $forma,
            );
        }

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

        $catalogo = [
            'Paracetamol' => ['Acetaminofén', 'Paracetamol'],
            'Ibuprofeno' => ['Ibuprofeno'],
            'Amoxicilina' => ['Amoxicilina'],
            'Loratadina' => ['Loratadina'],
            'Omeprazol' => ['Omeprazol'],
            'Metformina' => ['Metformina'],
            'Vitamina C' => ['Ácido ascórbico', 'Vitamina C'],
            'Vitamina D3' => ['Colecalciferol', 'Vitamina D3'],
        ];

        foreach ($catalogo as $denominacion => $sinonimias) {
            $dci = DenominacionComunInternacional::query()->firstOrCreate(['nombre' => $denominacion]);

            foreach ($sinonimias as $sinonimia) {
                Sinonimia::query()->firstOrCreate([
                    'denominacion_comun_internacional_id' => $dci->getKey(),
                    'nombre' => $sinonimia,
                ]);
            }
        }
    }
}
