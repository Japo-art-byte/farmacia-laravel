<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductoSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_productos_table_uses_the_normalized_catalog_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('productos', [
            'id',
            'categoria_id',
            'codigo_producto',
            'codigo_barra',
            'sinonimia_id',
            'forma_farmaceutica_id',
            'presentacion_id',
            'concentracion',
            'accion_terapeutica',
            'unidad_medida',
            'usa_receta',
            'laboratorio_id',
            'imagen',
            'imagen_credito',
            'imagen_generada',
            'extras',
        ]));

        $this->assertTrue(Schema::hasColumn('productos', 'nombre_comercial'));
        $this->assertTrue(Schema::hasColumn('productos', 'nombre_generico'));
        $this->assertFalse(Schema::hasColumn('productos', 'presentacion'));
        $this->assertFalse(Schema::hasColumn('productos', 'inspeccion_tecnica'));
        $this->assertFalse(Schema::hasColumn('productos', 'forma_farmaceutica'));
        $this->assertFalse(Schema::hasColumn('productos', 'laboratorio'));
    }

    public function test_forma_farmaceutica_catalog_uses_the_canonical_table_name(): void
    {
        $this->assertTrue(Schema::hasTable('formas_farmaceuticas'));
        $this->assertFalse(Schema::hasTable('forma_farmaceuticas'));
    }

    public function test_product_can_reference_its_category_synonym_form_and_laboratory(): void
    {
        $categoryId = DB::table('categorias')->insertGetId(['nombre' => 'Medicamentos']);
        $laboratoryId = DB::table('laboratorios')->insertGetId(['nombre' => 'Laboratorio de prueba']);
        $denominationId = DB::table('denominaciones_comunes_internacionales')->insertGetId([
            'nombre' => 'Paracetamol',
        ]);
        $synonymId = DB::table('sinonimias')->insertGetId([
            'denominacion_comun_internacional_id' => $denominationId,
            'nombre' => 'Acetaminofén',
        ]);
        $formId = DB::table('formas_farmaceuticas')->insertGetId([
            'codigo' => 'tableta',
            'etiqueta' => 'Tableta',
        ]);

        $productId = DB::table('productos')->insertGetId([
            'categoria_id' => $categoryId,
            'codigo_producto' => 'MED-001',
            'sinonimia_id' => $synonymId,
            'forma_farmaceutica_id' => $formId,
            'usa_receta' => false,
            'laboratorio_id' => $laboratoryId,
        ]);

        $this->assertDatabaseHas('productos', [
            'id' => $productId,
            'categoria_id' => $categoryId,
            'sinonimia_id' => $synonymId,
            'forma_farmaceutica_id' => $formId,
            'laboratorio_id' => $laboratoryId,
        ]);
    }

    public function test_product_rejects_a_nonexistent_catalog_reference(): void
    {
        $this->expectException(QueryException::class);

        DB::table('productos')->insert([
            'codigo_producto' => 'MED-INVALID',
            'sinonimia_id' => 999,
        ]);
    }
}
