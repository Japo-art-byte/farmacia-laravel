<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use Database\Seeders\AjusteSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AjusteSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_a_default_pharmacy_settings_record_and_can_run_again(): void
    {
        $this->seed(AjusteSeeder::class);
        $this->seed(AjusteSeeder::class);

        $this->assertDatabaseCount('ajustes', 1);
        $this->assertDatabaseHas('ajustes', [
            'nombre' => 'Farmacia Central',
            'descripcion' => 'Farmacia de confianza para el cuidado de tu salud.',
            'direccion' => 'Av. Principal 123, Centro',
            'telefono' => '5551234567',
            'email' => 'contacto@farmaciacentral.test',
            'divisa' => 'PEN',
            'web' => 'https://farmaciacentral.test',
        ]);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', Ajuste::query()->firstOrFail()->logo);
    }

    public function test_seeder_does_not_overwrite_existing_pharmacy_settings(): void
    {
        Ajuste::query()->create([
            'nombre' => 'Mi farmacia',
            'descripcion' => 'Configuración existente',
            'direccion' => 'Otra dirección',
            'telefono' => '5550000000',
            'email' => 'mi-farmacia@example.test',
            'divisa' => 'USD',
            'logo' => null,
            'web' => null,
        ]);

        $this->seed(AjusteSeeder::class);

        $this->assertDatabaseCount('ajustes', 1);
        $this->assertDatabaseHas('ajustes', [
            'nombre' => 'Mi farmacia',
            'email' => 'mi-farmacia@example.test',
            'divisa' => 'USD',
        ]);
    }

    public function test_seeder_replaces_a_legacy_logo_path_with_an_embedded_logo(): void
    {
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Av. Principal 123, Centro',
            'telefono' => '5551234567',
            'email' => 'contacto@farmaciacentral.test',
            'divisa' => 'PEN',
            'logo' => 'ajustes/logo-antiguo.jpg',
        ]);

        $this->seed(AjusteSeeder::class);

        $ajuste = Ajuste::query()->firstOrFail();

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $ajuste->logo);
        $this->assertSame('Farmacia Central', $ajuste->nombre);
    }
}
