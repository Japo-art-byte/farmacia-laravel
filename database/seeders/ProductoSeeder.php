<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $productos = [
            ['MED-001', 'MED-750100100001', 'Paracetamol', 'Tylenol', 'Tableta', 'Caja', 'Medicamentos', 'Genfar', '500 mg', 'Analgesia y antipirético', 'mg', false, 'assets/images/productos/MED-001.jpg', 'Foto: Colin from Los Angeles, USA · CC BY-SA 2.0 · Wikimedia Commons'],
            ['MED-002', 'MED-750100100002', 'Ibuprofeno', 'Advil', 'Tableta', 'Blíster', 'Medicamentos', 'Bayer', '400 mg', 'Antiinflamatorio', 'mg', false, 'assets/images/productos/MED-002.jpg', 'Foto: Geographer · CC BY 2.5 · Wikimedia Commons'],
            ['MED-003', 'MED-750100100003', 'Amoxicilina', 'Amoxil', 'Cápsula', 'Caja', 'Medicamentos', 'Abbott', '500 mg', 'Antibiótico', 'mg', true, 'assets/images/productos/MED-003.jpg', 'Foto: Henrysz · CC BY 4.0 · Wikimedia Commons'],
            ['MED-004', 'MED-750100100004', 'Loratadina', 'Claritin', 'Tableta', 'Caja', 'Medicamentos', 'Sanofi', '10 mg', 'Antihistamínico', 'mg', false, 'assets/images/productos/MED-004.jpg', 'Foto: LordQlbert · CC BY-SA 4.0 · Wikimedia Commons'],
            ['MED-005', 'MED-750100100005', 'Omeprazol', 'Prilosec', 'Cápsula', 'Caja', 'Medicamentos', 'MK', '20 mg', 'Inhibidor de bomba de protones', 'mg', false, 'assets/images/productos/MED-005.jpg', 'Foto: Siufaiho · Dominio público · Wikimedia Commons'],
            ['MED-006', 'MED-750100100006', 'Metformina', 'Glucophage', 'Tableta', 'Blíster', 'Medicamentos', 'La Santé', '850 mg', 'Antidiabético', 'mg', true, 'assets/images/productos/MED-006.jpg', 'Foto: HualinXMN · CC BY-SA 4.0 · Wikimedia Commons'],
            ['SUP-001', 'SUP-750100100007', 'Vitamina C', 'Redoxon', 'Tableta', 'Frasco', 'Vitaminas y suplementos', 'Abbott', '1000 mg', 'Suplemento antioxidante', 'mg', false, 'assets/images/productos/SUP-001.jpg', 'Foto: Institut universitaire d’histoire de la médecine et de la santé publique · CC BY-SA 4.0 · Wikimedia Commons'],
            ['SUP-002', 'SUP-750100100008', 'Vitamina D3', 'Nature Made D3', 'Cápsula', 'Frasco', 'Vitaminas y suplementos', 'Pfizer', '1000 IU', 'Suplemento para salud ósea', 'IU', false, 'assets/images/productos/SUP-002.jpg', 'Foto: Donald Trung Quoc Don · CC BY-SA 4.0 · Wikimedia Commons'],
            ['DER-001', 'DER-750100100009', 'Ibuprofeno', 'Nurofen', 'Crema', 'Tubo', 'Dermocosmética', 'Bago', '5 %', 'Alivio tópico inflamatorio', '%', false, 'assets/images/productos/DER-001.jpg', 'Foto: Maksym Kozlenko · Dominio público · Wikimedia Commons'],
            ['INF-001', 'INF-750100100010', 'Paracetamol', 'Tempra', 'Jarabe', 'Frasco', 'Primeros auxilios', 'Genfar', '120 mg/5 ml', 'Analgesia y antipirético pediátrico', 'mg/5 ml', false, 'assets/images/productos/INF-001.jpg', 'Foto: Wellcome Collection · CC BY 4.0 · Wikimedia Commons'],
            ['INF-002', 'INF-750100100011', 'Paracetamol', 'Perfalgan', 'Inyectable', 'Ampolla', 'Medicamentos', 'Pfizer', '300 mg/2 ml', 'Analgesia y antipirético', 'mg/2 ml', true, 'assets/images/productos/INF-002.jpg', 'Foto: Jacek Halicki · CC BY-SA 4.0 · Wikimedia Commons'],
            ['NAT-001', 'NAT-750100100012', 'Vitamina C', 'Emergen-C', 'Sobre', 'Sobre', 'Productos naturales', 'Sanofi', '500 mg', 'Suplemento nutricional', 'mg', false, 'assets/images/productos/NAT-001.jpg', 'Foto: goblinbox · CC BY 2.0 · Flickr'],
        ];

        $sinonimias = Sinonimia::query()->with('denominacionComunInternacional')->get()->keyBy('nombre');
        $formas = FormaFarmaceutica::query()->pluck('id', 'etiqueta')->all();
        $presentaciones = Presentacion::query()->pluck('id', 'nombre')->all();
        $categorias = Categoria::query()->pluck('id', 'nombre')->all();
        $laboratorios = Laboratorio::query()->pluck('id', 'nombre')->all();
        $ahora = Carbon::now();
        $registros = [];

        foreach ($productos as [
            $codigo,
            $codigoBarra,
            $sinonimia,
            $nombreComercial,
            $forma,
            $presentacion,
            $categoria,
            $laboratorio,
            $concentracion,
            $accionTerapeutica,
            $unidadMedida,
            $usaReceta,
            $imagen,
            $imagenCredito,
        ]) {
            if (! isset(
                $sinonimias[$sinonimia],
                $formas[$forma],
                $presentaciones[$presentacion],
                $categorias[$categoria],
                $laboratorios[$laboratorio]
            )) {
                continue;
            }

            $registros[] = [
                'codigo_producto' => $codigo,
                'codigo_barra' => $codigoBarra,
                'sinonimia_id' => $sinonimias[$sinonimia]->getKey(),
                'nombre_comercial' => $nombreComercial,
                'nombre_generico' => $sinonimias[$sinonimia]->denominacionComunInternacional?->nombre,
                'forma_farmaceutica_id' => $formas[$forma],
                'presentacion_id' => $presentaciones[$presentacion],
                'categoria_id' => $categorias[$categoria],
                'laboratorio_id' => $laboratorios[$laboratorio],
                'concentracion' => $concentracion,
                'accion_terapeutica' => $accionTerapeutica,
                'unidad_medida' => $unidadMedida,
                'usa_receta' => $usaReceta,
                'imagen' => $imagen,
                'imagen_credito' => $imagenCredito,
                'imagen_generada' => false,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        if ($registros === []) {
            return;
        }

        Producto::query()->upsert(
            $registros,
            ['codigo_producto'],
            [
                'codigo_barra',
                'sinonimia_id',
                'nombre_comercial',
                'nombre_generico',
                'forma_farmaceutica_id',
                'presentacion_id',
                'categoria_id',
                'laboratorio_id',
                'concentracion',
                'accion_terapeutica',
                'unidad_medida',
                'usa_receta',
                'updated_at',
            ],
        );
    }
}
