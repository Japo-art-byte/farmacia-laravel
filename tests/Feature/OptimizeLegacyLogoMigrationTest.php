<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OptimizeLegacyLogoMigrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_replaces_an_oversized_logo_with_a_compact_embedded_logo(): void
    {
        $logoOriginal = 'data:image/png;base64,'.base64_encode(str_repeat('a', 25000));
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => $logoOriginal,
        ]);

        $migracion = require database_path('migrations/2026_11_30_040045_optimize_legacy_logo_data_uri.php');
        $migracion->up();

        $logoOptimizado = Ajuste::query()->value('logo');

        $this->assertIsString($logoOptimizado);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $logoOptimizado);
        $this->assertLessThan(strlen($logoOriginal), strlen($logoOptimizado));
    }
}
