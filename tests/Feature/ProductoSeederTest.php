<?php

namespace Tests\Feature;

use App\Models\Producto;
use Database\Seeders\CatalogoProductoSeeder;
use Database\Seeders\CategoriaSeeder;
use Database\Seeders\LaboratorioSeeder;
use Database\Seeders\PresentacionSeeder;
use Database\Seeders\ProductoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProductoSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_assigns_downloaded_product_images(): void
    {
        $codigos = [
            'MED-001', 'MED-002', 'MED-003', 'MED-004', 'MED-005', 'MED-006',
            'SUP-001', 'SUP-002', 'DER-001', 'INF-001', 'INF-002', 'NAT-001',
        ];

        $this->seed([
            CatalogoProductoSeeder::class,
            CategoriaSeeder::class,
            LaboratorioSeeder::class,
            PresentacionSeeder::class,
            ProductoSeeder::class,
            ProductoSeeder::class,
        ]);

        $this->assertDatabaseCount('productos', count($codigos));

        foreach ($codigos as $codigo) {
            $producto = Producto::query()->where('codigo_producto', $codigo)->firstOrFail();

            $this->assertSame('assets/images/productos/'.$codigo.'.jpg', $producto->imagen);
            $this->assertFalse($producto->imagen_generada);
            $this->assertNotEmpty($producto->imagen_credito);
            $this->assertFileExists(public_path($producto->imagen));
        }
    }

    public function test_seeder_preserves_images_uploaded_by_users(): void
    {
        $this->seed([
            CatalogoProductoSeeder::class,
            CategoriaSeeder::class,
            LaboratorioSeeder::class,
            PresentacionSeeder::class,
            ProductoSeeder::class,
        ]);

        $producto = Producto::query()->where('codigo_producto', 'MED-001')->firstOrFail();
        $producto->update([
            'imagen' => 'data:image/jpeg;base64,YWJj',
            'imagen_credito' => 'Imagen subida por el usuario',
            'imagen_generada' => false,
        ]);

        $this->seed(ProductoSeeder::class);

        $producto->refresh();
        $this->assertSame('data:image/jpeg;base64,YWJj', $producto->imagen);
        $this->assertSame('Imagen subida por el usuario', $producto->imagen_credito);
    }
}
