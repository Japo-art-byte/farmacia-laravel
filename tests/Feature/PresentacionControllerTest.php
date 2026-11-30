<?php

namespace Tests\Feature;

use App\Models\Presentacion;
use App\Models\User;
use Database\Seeders\PresentacionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PresentacionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_presentations(): void
    {
        $response = $this->get(route('admin.presentaciones.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_presentation_list_and_crud_modals(): void
    {
        $user = User::factory()->create();
        $presentacion = Presentacion::query()->create(['nombre' => 'Caja']);

        $response = $this->actingAs($user)->get(route('admin.presentaciones.index'));

        $response->assertOk()
            ->assertSee('Listado de presentaciones')
            ->assertSee('Caja')
            ->assertSee('Nueva presentación')
            ->assertSee('editPresentacionModal-'.$presentacion->id)
            ->assertSee('deletePresentacionModal-'.$presentacion->id);
    }

    public function test_presentation_is_created_with_a_unique_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.presentaciones.store'), [
            'nombre' => 'Sachet',
        ]);

        $response->assertRedirect(route('admin.presentaciones.index'))
            ->assertSessionHas('success', 'Presentación creada correctamente.');
        $this->assertDatabaseHas('presentacions', ['nombre' => 'Sachet']);
    }

    public function test_presentation_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        Presentacion::query()->create(['nombre' => 'Caja']);

        $response = $this->actingAs($user)->post(route('admin.presentaciones.store'), [
            'nombre' => 'Caja',
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertDatabaseCount('presentacions', 1);
    }

    public function test_presentation_can_be_updated(): void
    {
        $user = User::factory()->create();
        $presentacion = Presentacion::query()->create(['nombre' => 'Caja']);

        $response = $this->actingAs($user)->put(route('admin.presentaciones.update', $presentacion), [
            'nombre' => 'Envase',
        ]);

        $response->assertRedirect(route('admin.presentaciones.index'))
            ->assertSessionHas('success', 'Presentación actualizada correctamente.');
        $this->assertDatabaseHas('presentacions', [
            'id' => $presentacion->id,
            'nombre' => 'Envase',
        ]);
    }

    public function test_presentation_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $presentacion = Presentacion::query()->create(['nombre' => 'Caja']);

        $response = $this->actingAs($user)->delete(route('admin.presentaciones.destroy', $presentacion));

        $response->assertRedirect(route('admin.presentaciones.index'))
            ->assertSessionHas('success', 'Presentación eliminada correctamente.');
        $this->assertDatabaseMissing('presentacions', ['id' => $presentacion->id]);
    }

    public function test_search_filters_presentations(): void
    {
        $user = User::factory()->create();
        Presentacion::query()->create(['nombre' => 'Caja']);
        Presentacion::query()->create(['nombre' => 'Frasco']);

        $response = $this->actingAs($user)->get(route('admin.presentaciones.index', [
            'search' => 'Fras',
        ]));

        $response->assertOk()
            ->assertSee('Frasco')
            ->assertDontSee('Caja');
    }

    public function test_presentation_seeder_creates_records_without_duplicates(): void
    {
        $this->seed(PresentacionSeeder::class);
        $this->seed(PresentacionSeeder::class);

        $this->assertDatabaseCount('presentacions', 6);
        $this->assertDatabaseHas('presentacions', ['nombre' => 'Caja']);
        $this->assertDatabaseHas('presentacions', ['nombre' => 'Ampolla']);
    }
}
