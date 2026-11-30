<?php

namespace Tests\Feature;

use App\Models\Laboratorio;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\LaboratorioSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LaboratorioControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_laboratories(): void
    {
        $response = $this->get(route('admin.laboratorio.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_laboratory_list_and_bootstrap_icons(): void
    {
        $user = User::factory()->create();
        $laboratorio = Laboratorio::query()->create(['nombre' => 'Andina Farma (ejemplo)']);

        $response = $this->actingAs($user)->get(route('admin.laboratorio.index'));

        $response->assertOk()
            ->assertSee('Listado de laboratorios registrados')
            ->assertSee($laboratorio->nombre)
            ->assertSee('Nuevo laboratorio')
            ->assertSee('editLaboratorioModal-'.$laboratorio->id)
            ->assertSee('deleteLaboratorioModal-'.$laboratorio->id)
            ->assertSee('bi-box-seam', false)
            ->assertSee('bi-pencil-square', false)
            ->assertSee('bi-trash-fill', false);
    }

    public function test_laboratory_is_created_with_a_unique_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.laboratorio.store'), [
            'nombre' => 'Laboratorio Central',
        ]);

        $response->assertRedirect(route('admin.laboratorio.index'))
            ->assertSessionHas('success', 'Laboratorio creado correctamente.');
        $this->assertDatabaseHas('laboratorios', ['nombre' => 'Laboratorio Central']);
    }

    public function test_laboratory_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        Laboratorio::query()->create(['nombre' => 'Laboratorio Central']);

        $response = $this->actingAs($user)->post(route('admin.laboratorio.store'), [
            'nombre' => 'Laboratorio Central',
        ]);

        $response->assertSessionHasErrors([
            'nombre' => 'El campo nombre de laboratorio ya está en uso.',
        ]);
        $this->assertDatabaseCount('laboratorios', 1);
    }

    public function test_laboratory_can_be_updated(): void
    {
        $user = User::factory()->create();
        $laboratorio = Laboratorio::query()->create(['nombre' => 'Laboratorio Central']);

        $response = $this->actingAs($user)->put(route('admin.laboratorio.update', $laboratorio), [
            'nombre' => 'Laboratorio del Norte',
        ]);

        $response->assertRedirect(route('admin.laboratorio.index'))
            ->assertSessionHas('success', 'Laboratorio actualizado correctamente.');
        $this->assertDatabaseHas('laboratorios', [
            'id' => $laboratorio->id,
            'nombre' => 'Laboratorio del Norte',
        ]);
    }

    public function test_laboratory_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $laboratorio = Laboratorio::query()->create(['nombre' => 'Laboratorio Central']);

        $response = $this->actingAs($user)->delete(route('admin.laboratorio.destroy', $laboratorio));

        $response->assertRedirect(route('admin.laboratorio.index'))
            ->assertSessionHas('success', 'Laboratorio eliminado correctamente.');
        $this->assertDatabaseMissing('laboratorios', ['id' => $laboratorio->id]);
    }

    public function test_laboratory_assigned_to_a_product_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $laboratorio = Laboratorio::query()->create(['nombre' => 'Laboratorio Central']);
        Producto::factory()->create(['laboratorio_id' => $laboratorio->id]);

        $response = $this->actingAs($user)->delete(route('admin.laboratorio.destroy', $laboratorio));

        $response->assertRedirect(route('admin.laboratorio.index'))
            ->assertSessionHas('error', 'No se puede eliminar un laboratorio que está asignado a productos.');
        $this->assertDatabaseHas('laboratorios', ['id' => $laboratorio->id]);
    }

    public function test_laboratory_seeder_creates_eight_records_without_duplicates(): void
    {
        $this->seed(LaboratorioSeeder::class);
        $this->seed(LaboratorioSeeder::class);

        $this->assertDatabaseCount('laboratorios', 8);
        $this->assertDatabaseHas('laboratorios', ['nombre' => 'Bayer']);
        $this->assertDatabaseHas('laboratorios', ['nombre' => 'Pfizer']);
    }
}
