<?php

namespace Database\Seeders;

use App\Models\InspeccionTecnica;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class InspeccionTecnicaSeeder extends Seeder
{
    /**
     * @return array<string, array{resultado: string, descripcion: string, hallazgos: string, recomendaciones: string}>
     */
    private function inspecciones(): array
    {
        return [
            'MED-001' => [
                'resultado' => 'aprobado',
                'descripcion' => 'Revisión de empaque, lote y concentración.',
                'hallazgos' => 'Empaque íntegro, lote legible y concentración 500 mg verificada.',
                'recomendaciones' => 'Conservar en lugar fresco y seco.',
            ],
            'MED-003' => [
                'resultado' => 'observado',
                'descripcion' => 'Revisión de cápsulas y ficha técnica.',
                'hallazgos' => 'Se recomienda verificar la fecha de vencimiento del siguiente lote.',
                'recomendaciones' => 'Revisar lote entrante antes de publicarlo.',
            ],
            'SUP-001' => [
                'resultado' => 'aprobado',
                'descripcion' => 'Revisión de frasco de tabletas efervescentes.',
                'hallazgos' => 'Sello de seguridad intacto y 1000 mg confirmados.',
                'recomendaciones' => 'Mantener el frasco cerrado después de cada uso.',
            ],
            'DER-001' => [
                'resultado' => 'aprobado',
                'descripcion' => 'Revisión de tubo, cierre y concentración tópica.',
                'hallazgos' => 'Tubo sin fugas y concentración 5 % verificada.',
                'recomendaciones' => 'No exponer a temperaturas altas.',
            ],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->inspecciones() as $codigo => $datos) {
            $producto = Producto::query()->where('codigo_producto', $codigo)->first();

            if ($producto === null) {
                continue;
            }

            InspeccionTecnica::query()->updateOrCreate([
                'producto_id' => $producto->id,
                'inspector' => 'Control de calidad farmacia',
            ], [
                'fecha' => now()->toDateString(),
                'resultado' => $datos['resultado'],
                'descripcion' => $datos['descripcion'],
                'hallazgos' => $datos['hallazgos'],
                'recomendaciones' => $datos['recomendaciones'],
            ]);
        }
    }
}
