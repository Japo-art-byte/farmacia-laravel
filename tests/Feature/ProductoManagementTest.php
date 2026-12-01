<?php

namespace Tests\Feature;

use App\Models\DenominacionComunInternacional;
use App\Models\InspeccionTecnica;
use App\Models\Producto;
use App\Models\Sinonimia;
use App\Models\User;
use Database\Seeders\ProductoImagenSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductoManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authenticated_user_can_create_update_and_delete_a_product(): void
    {
        $user = User::factory()->create();
        $categoryId = DB::table('categorias')->insertGetId(['nombre' => 'Medicamentos']);

        $this->actingAs($user)
            ->post(route('admin.productos.store'), [
                'categoria_id' => $categoryId,
                'codigo_producto' => 'MED-100',
                'codigo_barra' => '7501001001001',
                'concentracion' => '500 mg',
                'unidad_medida' => 'tableta',
                'imagen_credito' => 'Imagen de farmacia local',
                'usa_receta' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $producto = Producto::query()->where('codigo_producto', 'MED-100')->firstOrFail();

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'categoria_id' => $categoryId,
            'codigo_producto' => 'MED-100',
            'imagen_credito' => 'Imagen de farmacia local',
            'usa_receta' => true,
        ]);

        $this->actingAs($user)
            ->put(route('admin.productos.update', $producto), [
                'categoria_id' => $categoryId,
                'codigo_producto' => 'MED-101',
                'codigo_barra' => '7501001001002',
                'concentracion' => '250 mg',
                'unidad_medida' => 'capsula',
                'imagen_credito' => 'Crédito actualizado',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'codigo_producto' => 'MED-101',
            'concentracion' => '250 mg',
            'imagen_credito' => 'Crédito actualizado',
            'usa_receta' => false,
        ]);

        $this->actingAs($user)
            ->delete(route('admin.productos.destroy', $producto))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
    }

    public function test_store_requires_a_unique_product_code(): void
    {
        $user = User::factory()->create();
        DB::table('productos')->insert([
            'codigo_producto' => 'MED-DUP',
        ]);

        $this->actingAs($user)
            ->from(route('admin.productos.index'))
            ->post(route('admin.productos.store'), [
                'codigo_producto' => 'MED-DUP',
            ])
            ->assertRedirect(route('admin.productos.index'))
            ->assertSessionHasErrors('codigo_producto');

        $this->assertDatabaseCount('productos', 1);
    }

    public function test_product_can_be_created_with_a_jpg_image(): void
    {
        $user = User::factory()->create();
        $imagen = UploadedFile::fake()->image('producto.jpg', 800, 600);

        $response = $this->actingAs($user)->post(route('admin.productos.store'), [
            'codigo_producto' => 'MED-JPG',
            'nombre_comercial' => 'Paracetamol',
            'nombre_generico' => 'Acetaminofén',
            'imagen' => $imagen,
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $producto = Producto::query()->where('codigo_producto', 'MED-JPG')->firstOrFail();
        $this->assertNotNull($producto->imagen);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $producto->imagen);
        $this->assertFalse($producto->imagen_generada);
    }

    public function test_product_generates_an_image_when_none_is_uploaded(): void
    {
        $user = User::factory()->create();
        $formaId = DB::table('formas_farmaceuticas')->insertGetId(['codigo' => 'CAP', 'etiqueta' => 'Cápsula']);

        $response = $this->actingAs($user)->post(route('admin.productos.store'), [
            'codigo_producto' => 'MED-GEN',
            'nombre_comercial' => 'Vitamina C',
            'concentracion' => '500 mg',
            'unidad_medida' => 'mg',
            'forma_farmaceutica_id' => $formaId,
            'extras' => 'Sabor naranja',
        ]);

        $response->assertRedirect()->assertSessionHas('success');

        $producto = Producto::query()->where('codigo_producto', 'MED-GEN')->firstOrFail();
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $producto->imagen);
        $this->assertTrue($producto->imagen_generada);
        $this->assertSame('Sabor naranja', $producto->extras);

        InspeccionTecnica::factory()->for($producto)->create([
            'fecha' => '2026-11-28',
            'resultado' => 'aprobado',
            'descripcion' => null,
            'hallazgos' => 'Lote revisado sin hallazgos',
            'recomendaciones' => null,
        ]);
        $producto->regenerarImagenGenerada();

        $svg = base64_decode(substr($producto->imagen, strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('Vitamina C', $svg);
        $this->assertStringContainsString('Sabor naranja', $svg);
        $this->assertStringContainsString('Lote revisado sin hallazgos', $svg);
        $this->assertNotFalse(simplexml_load_string($svg));
    }

    public function test_image_seeder_generates_missing_product_images(): void
    {
        DB::table('productos')->insert(['codigo_producto' => 'MED-SEED']);

        $this->seed(ProductoImagenSeeder::class);

        $producto = Producto::query()->where('codigo_producto', 'MED-SEED')->firstOrFail();
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $producto->imagen);
        $this->assertTrue($producto->imagen_generada);
    }

    public function test_product_index_shows_a_clickable_image_with_a_detail_modal(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create([
            'codigo_producto' => 'MED-VISOR',
            'imagen' => Producto::generarImagen([
                'codigo' => 'MED-VISOR',
                'comercial' => 'Producto visible',
            ]),
            'imagen_generada' => true,
        ]);

        $this->actingAs($user)
            ->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee('data-bs-target="#verProductoModal-'.$producto->id.'"', false)
            ->assertSee('id="verProductoModal-'.$producto->id.'"', false)
            ->assertSee('Visualizar producto MED-VISOR')
            ->assertSee('Ver inspecciones');
    }

    public function test_product_form_uses_generic_name_and_offers_existing_product_details(): void
    {
        $user = User::factory()->create();
        $categoryId = DB::table('categorias')->insertGetId(['nombre' => 'Medicamentos']);
        $laboratoryId = DB::table('laboratorios')->insertGetId(['nombre' => 'Laboratorio de prueba']);
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Generic demo']);
        $sinonimia = Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Generic brand',
        ]);
        DenominacionComunInternacional::query()->create(['nombre' => 'Generic catalog item']);

        Producto::factory()->create([
            'codigo_producto' => 'MED-AUTOCOMPLETE',
            'sinonimia_id' => $sinonimia->id,
            'nombre_comercial' => 'Current product name',
            'nombre_generico' => 'Generic demo',
            'categoria_id' => $categoryId,
            'laboratorio_id' => $laboratoryId,
            'extras' => 'Mint flavor',
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee('Nombre genérico')
            ->assertSee('Generic demo')
            ->assertDontSee('Nombre genérico farmacéutico');

        $this->assertStringContainsString('"label":"Generic demo"', $response->getContent());
        $this->assertStringContainsString('"nombre_comercial":"Current product name"', $response->getContent());
        $this->assertStringContainsString('"sinonimia_id":'.$sinonimia->id, $response->getContent());
        $this->assertStringContainsString('"categoria_id":'.$categoryId, $response->getContent());
        $this->assertStringContainsString('"laboratorio_id":'.$laboratoryId, $response->getContent());
        $this->assertStringContainsString('"extras":"Mint flavor"', $response->getContent());
        $this->assertStringContainsString('"label":"Generic catalog item"', $response->getContent());
        $this->assertStringContainsString('aria-controls="create-nombre-comercial-options"', $response->getContent());
        $this->assertStringContainsString('aria-controls="create-nombre-generico-options"', $response->getContent());
        $this->assertStringNotContainsString('<datalist', $response->getContent());
    }

    public function test_product_rejects_a_non_jpg_image(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.productos.store'), [
            'codigo_producto' => 'MED-PNG',
            'imagen' => UploadedFile::fake()->image('producto.png', 800, 600),
        ]);

        $response->assertSessionHasErrors('imagen');
        $this->assertDatabaseMissing('productos', ['codigo_producto' => 'MED-PNG']);
    }

    public function test_product_can_be_updated_with_a_new_jpg_image(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create([
            'codigo_producto' => 'MED-UPD',
            'imagen' => 'assets/images/productos/MED-001.jpg',
            'imagen_generada' => true,
        ]);

        $response = $this->actingAs($user)->put(route('admin.productos.update', $producto), [
            'codigo_producto' => 'MED-UPD',
            'imagen' => UploadedFile::fake()->image('nueva-imagen.jpg', 640, 480),
        ]);

        $response->assertRedirect()->assertSessionHas('success');

        $producto->refresh();
        $this->assertStringStartsWith('data:image/jpeg;base64,', $producto->imagen);
        $this->assertFalse($producto->imagen_generada);
    }

    public function test_product_index_renders_images_without_embedding_the_image_payload(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create([
            'codigo_producto' => 'MED-LIST',
            'imagen' => 'data:image/jpeg;base64,'.base64_encode(str_repeat('x', 4096)),
            'imagen_generada' => false,
        ]);

        $this->actingAs($user)
            ->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee('data-src="'.route('admin.productos.imagen', ['productoId' => $producto->id]).'"', false)
            ->assertSee('imagen-producto-diferida', false)
            ->assertDontSee('data:image/jpeg;base64,', false)
            ->assertSee('Visualizar producto MED-LIST');
    }

    public function test_product_image_endpoint_returns_the_stored_jpeg_bytes(): void
    {
        $user = User::factory()->create();
        $archivo = UploadedFile::fake()->image('producto.jpg', 320, 240);
        $contenido = $archivo->getContent();
        $producto = Producto::factory()->create([
            'imagen' => 'data:image/jpeg;base64,'.base64_encode($contenido),
        ]);

        $response = $this->actingAs($user)->get(route('admin.productos.imagen', [
            'productoId' => $producto->id,
        ]));

        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertSame($contenido, $response->getContent());
    }

    public function test_product_image_endpoint_redirects_asset_image_paths(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create([
            'imagen' => 'assets/images/productos/MED-001.jpg',
        ]);

        $this->actingAs($user)
            ->get(route('admin.productos.imagen', ['productoId' => $producto->id]))
            ->assertRedirect(asset('assets/images/productos/MED-001.jpg'));
    }

    public function test_failed_product_image_save_shows_a_simple_error_and_creates_nothing(): void
    {
        $user = User::factory()->create();

        DB::statement("CREATE TRIGGER fallo_guardado_imagen BEFORE INSERT ON productos BEGIN SELECT RAISE(ABORT, 'fallo'); END");

        $response = $this->actingAs($user)
            ->from(route('admin.productos.index'))
            ->post(route('admin.productos.store'), [
                'codigo_producto' => 'MED-FALLO',
                'imagen' => UploadedFile::fake()->image('producto.jpg', 120, 120),
            ]);

        $response->assertRedirect(route('admin.productos.index'))
            ->assertSessionHas('error', 'No se pudo guardar la imagen del producto.');
        $this->assertDatabaseMissing('productos', ['codigo_producto' => 'MED-FALLO']);
    }
}
