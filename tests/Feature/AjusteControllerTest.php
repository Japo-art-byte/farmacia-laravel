<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AjusteControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_adjustments(): void
    {
        $response = $this->get(route('admin.ajustes.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_adjustment_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.ajustes.index'));

        $response->assertOk()
            ->assertSee('Ajustes de la farmacia')
            ->assertSee('href="'.route('admin.ajustes.index').'"', false)
            ->assertSee('bi-gear-fill', false)
            ->assertSee('name="nombre"', false)
            ->assertSee('name="logo"', false)
            ->assertSee('<select', false)
            ->assertSee('value="MXN"', false)
            ->assertSee('Mexican Peso');
    }

    public function test_adjustments_form_falls_back_when_the_currency_file_is_missing(): void
    {
        $ruta = public_path('assets/divisas.json');
        $respaldo = public_path('assets/divisas.json.respaldo');
        rename($ruta, $respaldo);
        $user = User::factory()->create();

        try {
            $response = $this->actingAs($user)->get(route('admin.ajustes.index'));

            $response->assertOk()
                ->assertSee('value="MXN"', false)
                ->assertSee('Mexican Peso');
        } finally {
            rename($respaldo, $ruta);
        }
    }

    public function test_missing_logo_uses_placeholder_instead_of_broken_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => 'ajustes/logo-inexistente.jpg',
        ]);

        $response = $this->actingAs($user)->get(route('admin.ajustes.index'));

        $response->assertOk()
            ->assertSee('id="logo-preview"', false)
            ->assertSee('id="logo-placeholder"', false)
            ->assertDontSee('src="'.asset('storage/ajustes/logo-inexistente.jpg').'"', false);
    }

    public function test_valid_adjustments_and_logo_are_saved(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), [
            'nombre' => 'Farmacia Central',
            'descripcion' => 'Atención todos los días',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'web' => 'https://farmacia.test',
            'logo' => UploadedFile::fake()->image('logo.jpg', 120, 80),
        ]);

        $response->assertRedirect(route('admin.ajustes.index'))
            ->assertSessionHas('success', 'Ajustes guardados correctamente.')
            ->assertSessionHas('ajuste_guardado', true);

        $this->assertDatabaseHas('ajustes', [
            'nombre' => 'Farmacia Central',
            'descripcion' => 'Atención todos los días',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'web' => 'https://farmacia.test',
        ]);

        $ajuste = Ajuste::query()->firstOrFail();

        $this->assertNotNull($ajuste->logo);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $ajuste->logo);
        $this->assertDatabaseCount('ajustes', 1);

        $formResponse = $this->get(route('admin.ajustes.index'));

        $formResponse->assertOk()
            ->assertDontSee('value="Farmacia Central"', false)
            ->assertDontSee('Atención todos los días')
            ->assertDontSee('Calle Principal 123')
            ->assertDontSee('contacto@farmacia.test')
            ->assertDontSee('https://farmacia.test')
            ->assertSee('value="" disabled selected', false);

        $subsequentResponse = $this->get(route('admin.ajustes.index'));

        $subsequentResponse->assertOk()
            ->assertSee('value="Farmacia Central"', false)
            ->assertSee('Atención todos los días')
            ->assertSee('Calle Principal 123')
            ->assertSee('contacto@farmacia.test')
            ->assertSee('https://farmacia.test')
            ->assertSee('src="'.route('admin.ajustes.logo', ['v' => $ajuste->updated_at->getTimestamp()]).'"', false)
            ->assertDontSee($ajuste->logo, false);
    }

    public function test_uploaded_logo_replaces_the_existing_logo_without_creating_a_second_adjustment(): void
    {
        $user = User::factory()->create();
        $logoAnterior = 'data:image/jpeg;base64,'.base64_encode('logo-anterior');
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => $logoAnterior,
        ]);

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), [
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => UploadedFile::fake()->image('logo-nuevo.jpg', 320, 180),
        ]);

        $response->assertRedirect(route('admin.ajustes.index'))
            ->assertSessionHas('success', 'Ajustes guardados correctamente.');

        $logoActualizado = Ajuste::query()->firstOrFail()->logo;
        $this->assertNotSame($logoAnterior, $logoActualizado);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $logoActualizado);
        $this->assertDatabaseCount('ajustes', 1);

        $imageResponse = $this->get(route('admin.ajustes.logo'));
        $imageResponse->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $imageInfo = getimagesizefromstring($imageResponse->getContent());
        $this->assertIsArray($imageInfo);
        $this->assertSame('image/jpeg', $imageInfo['mime']);
    }

    public function test_logo_endpoint_serves_the_embedded_image(): void
    {
        $user = User::factory()->create();
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => 'data:image/jpeg;base64,'.base64_encode('contenido-jpeg'),
        ]);

        $response = $this->actingAs($user)->get(route('admin.ajustes.logo'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertSee('contenido-jpeg', false);
    }

    public function test_logo_endpoint_serves_a_placeholder_for_a_legacy_file_path(): void
    {
        $user = User::factory()->create();
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => 'ajustes/logo-antiguo.jpg',
        ]);

        $response = $this->actingAs($user)->get(route('admin.ajustes.logo'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertSee('<svg', false);
    }

    public function test_logo_endpoint_returns_not_found_when_there_is_no_logo(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.ajustes.logo'));

        $response->assertNotFound();
    }

    public function test_logo_rejects_formats_other_than_jpg(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), [
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => UploadedFile::fake()->image('logo.png', 120, 80),
        ]);

        $response->assertSessionHasErrors('logo');
        $this->assertDatabaseCount('ajustes', 0);
    }

    public function test_logo_column_accepts_a_large_embedded_image(): void
    {
        $logo = 'data:image/jpeg;base64,'.str_repeat('A', 70000);

        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => $logo,
        ]);

        $this->assertSame($logo, Ajuste::query()->firstOrFail()->logo);
    }

    public function test_failed_logo_save_shows_a_simple_error_and_keeps_the_previous_logo(): void
    {
        $user = User::factory()->create();
        $logoAnterior = 'data:image/jpeg;base64,'.base64_encode('logo-anterior');
        Ajuste::query()->create([
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'logo' => $logoAnterior,
        ]);

        DB::statement("CREATE TRIGGER fallo_guardado_logo BEFORE UPDATE ON ajustes BEGIN SELECT RAISE(ABORT, 'fallo'); END");

        $response = $this->actingAs($user)
            ->from(route('admin.ajustes.index'))
            ->post(route('admin.ajustes.store'), [
                'nombre' => 'Farmacia Central',
                'direccion' => 'Calle Principal 123',
                'telefono' => '5551234567',
                'email' => 'contacto@farmacia.test',
                'divisa' => 'MXN',
                'logo' => UploadedFile::fake()->image('logo-nuevo.jpg', 120, 80),
            ]);

        $response->assertRedirect(route('admin.ajustes.index'))
            ->assertSessionHas('error', 'No se pudo guardar el logo.');
        $this->assertSame($logoAnterior, Ajuste::query()->firstOrFail()->logo);
    }

    public function test_invalid_adjustments_are_not_saved(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), []);

        $response->assertSessionHasErrors([
            'nombre' => 'El campo nombre es obligatorio.',
            'direccion',
            'telefono',
            'email',
            'divisa',
        ]);
        $this->assertDatabaseCount('ajustes', 0);
    }

    public function test_divisa_must_be_listed_in_the_currency_file(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), [
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'INVALID',
        ]);

        $response->assertSessionHasErrors('divisa');
        $this->assertDatabaseCount('ajustes', 0);
    }
}
