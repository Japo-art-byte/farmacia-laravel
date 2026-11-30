<?php

namespace Tests\Feature;

use App\Models\FormaFarmaceutica;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FormaFarmaceuticaControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_pharmaceutical_forms(): void
    {
        $response = $this->get(route('admin.formas_farmaceuticas.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_pharmaceutical_form_list_and_crud_modals(): void
    {
        $user = User::factory()->create();
        $forma = FormaFarmaceutica::query()->create([
            'codigo' => 'tableta',
            'etiqueta' => 'Tableta',
            'descripcion' => 'Forma sólida para administración oral',
        ]);

        $response = $this->actingAs($user)->get(route('admin.formas_farmaceuticas.index'));

        $response->assertOk()
            ->assertSee('Listado de formas farmacéuticas')
            ->assertSee('Tableta')
            ->assertSee('Nombre')
            ->assertDontSee('Nueva forma farmacéutica')
            ->assertSee('editFormaFarmaceuticaModal-'.$forma->id)
            ->assertSee('deleteFormaFarmaceuticaModal-'.$forma->id);
    }

    public function test_pharmaceutical_form_is_created(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.formas_farmaceuticas.store'), [
            'codigo' => 'gel',
            'etiqueta' => 'Gel',
            'descripcion' => 'Preparación semisólida tópica',
        ]);

        $response->assertRedirect(route('admin.formas_farmaceuticas.index'))
            ->assertSessionHas('success', 'Forma farmacéutica creada correctamente.');
        $this->assertDatabaseHas('formas_farmaceuticas', [
            'codigo' => 'gel',
            'etiqueta' => 'Gel',
        ]);
    }

    public function test_pharmaceutical_form_code_must_be_unique(): void
    {
        $user = User::factory()->create();
        FormaFarmaceutica::query()->create([
            'codigo' => 'tableta',
            'etiqueta' => 'Tableta',
        ]);

        $response = $this->actingAs($user)->post(route('admin.formas_farmaceuticas.store'), [
            'codigo' => 'tableta',
            'etiqueta' => 'Comprimido',
        ]);

        $response->assertSessionHasErrors('codigo');
        $this->assertDatabaseCount('formas_farmaceuticas', 1);
    }

    public function test_pharmaceutical_form_can_be_updated(): void
    {
        $user = User::factory()->create();
        $forma = FormaFarmaceutica::query()->create([
            'codigo' => 'tableta',
            'etiqueta' => 'Tableta',
            'descripcion' => 'Descripción inicial',
        ]);

        $response = $this->actingAs($user)->put(route('admin.formas_farmaceuticas.update', $forma), [
            'etiqueta' => 'Comprimido',
        ]);

        $response->assertRedirect(route('admin.formas_farmaceuticas.index'))
            ->assertSessionHas('success', 'Forma farmacéutica actualizada correctamente.');
        $this->assertDatabaseHas('formas_farmaceuticas', [
            'id' => $forma->id,
            'codigo' => 'tableta',
            'etiqueta' => 'Comprimido',
        ]);
    }

    public function test_pharmaceutical_form_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $forma = FormaFarmaceutica::query()->create([
            'codigo' => 'crema',
            'etiqueta' => 'Crema',
        ]);

        $response = $this->actingAs($user)->delete(route('admin.formas_farmaceuticas.destroy', $forma));

        $response->assertRedirect(route('admin.formas_farmaceuticas.index'))
            ->assertSessionHas('success', 'Forma farmacéutica eliminada correctamente.');
        $this->assertDatabaseMissing('formas_farmaceuticas', ['id' => $forma->id]);
    }

    public function test_pharmaceutical_form_assigned_to_a_product_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $forma = FormaFarmaceutica::query()->create([
            'codigo' => 'crema',
            'etiqueta' => 'Crema',
        ]);
        Producto::factory()->create(['forma_farmaceutica_id' => $forma->id]);

        $response = $this->actingAs($user)->delete(route('admin.formas_farmaceuticas.destroy', $forma));

        $response->assertRedirect(route('admin.formas_farmaceuticas.index'))
            ->assertSessionHas('error', 'No se puede eliminar una forma farmacéutica que está asignada a productos.');
        $this->assertDatabaseHas('formas_farmaceuticas', ['id' => $forma->id]);
    }
}
