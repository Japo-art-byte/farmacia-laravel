<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CategoriaControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_categories(): void
    {
        $response = $this->get(route('admin.categorias.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_category_list_and_crud_modals(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::factory()->create(['nombre' => 'Medicamentos']);

        $response = $this->actingAs($user)->get(route('admin.categorias.index'));

        $response->assertOk()
            ->assertSee('Listado de categorías registradas')
            ->assertSee('Medicamentos')
            ->assertSee('Nueva categoría')
            ->assertSee('editCategoriaModal-'.$categoria->id)
            ->assertSee('deleteCategoriaModal-'.$categoria->id)
            ->assertSee('class="input-group-text"', false)
            ->assertSee('name="nombre"', false);
    }

    public function test_category_is_created_with_a_unique_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.categorias.store'), [
            'nombre' => 'Cuidado personal',
        ]);

        $response->assertRedirect(route('admin.categorias.index'))
            ->assertSessionHas('success', 'Categoría creada correctamente.');
        $this->assertDatabaseHas('categorias', ['nombre' => 'Cuidado personal']);
    }

    public function test_category_name_is_required_and_unique(): void
    {
        $user = User::factory()->create();
        Categoria::factory()->create(['nombre' => 'Medicamentos']);

        $emptyNameResponse = $this->actingAs($user)->post(route('admin.categorias.store'), [
            'nombre' => '',
        ]);
        $emptyNameResponse->assertSessionHasErrors('nombre');

        $duplicateNameResponse = $this->post(route('admin.categorias.store'), [
            'nombre' => 'Medicamentos',
        ]);
        $duplicateNameResponse->assertSessionHasErrors([
            'nombre' => 'El campo nombre de categoría ya está en uso.',
        ]);
        $this->assertDatabaseCount('categorias', 1);
    }

    public function test_category_name_cannot_exceed_150_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.categorias.store'), [
            'nombre' => str_repeat('a', 151),
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertDatabaseCount('categorias', 0);
    }

    public function test_category_can_be_updated_without_rejecting_its_current_name(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::factory()->create(['nombre' => 'Medicamentos']);

        $sameNameResponse = $this->actingAs($user)->put(route('admin.categorias.update', $categoria), [
            'nombre' => 'Medicamentos',
        ]);
        $sameNameResponse->assertRedirect(route('admin.categorias.index'));

        $response = $this->put(route('admin.categorias.update', $categoria), [
            'nombre' => 'Vitaminas y suplementos',
        ]);

        $response->assertRedirect(route('admin.categorias.index'))
            ->assertSessionHas('success', 'Categoría actualizada correctamente.');
        $this->assertDatabaseHas('categorias', [
            'id' => $categoria->id,
            'nombre' => 'Vitaminas y suplementos',
        ]);
    }

    public function test_category_cannot_be_updated_to_another_categories_name(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::factory()->create(['nombre' => 'Medicamentos']);
        Categoria::factory()->create(['nombre' => 'Cuidado personal']);

        $response = $this->actingAs($user)->put(route('admin.categorias.update', $categoria), [
            'nombre' => 'Cuidado personal',
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertDatabaseHas('categorias', [
            'id' => $categoria->id,
            'nombre' => 'Medicamentos',
        ]);
    }

    public function test_category_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.categorias.destroy', $categoria));

        $response->assertRedirect(route('admin.categorias.index'))
            ->assertSessionHas('success', 'Categoría eliminada correctamente.');
        $this->assertDatabaseMissing('categorias', ['id' => $categoria->id]);
    }

    public function test_category_assigned_to_a_product_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::factory()->create();
        Producto::factory()->create(['categoria_id' => $categoria->id]);

        $response = $this->actingAs($user)->delete(route('admin.categorias.destroy', $categoria));

        $response->assertRedirect(route('admin.categorias.index'))
            ->assertSessionHas('error', 'No se puede eliminar una categoría que está asignada a productos.');
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
    }

    public function test_search_filters_categories_and_is_preserved_in_pagination(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 12) as $number) {
            Categoria::factory()->create(['nombre' => sprintf('Vitaminas %02d', $number)]);
        }
        Categoria::factory()->create(['nombre' => 'Cuidado personal']);

        $firstPage = $this->actingAs($user)->get(route('admin.categorias.index', ['search' => 'Vitaminas']));

        $firstPage->assertOk()
            ->assertSee('<strong>12</strong>', false)
            ->assertSee('Vitaminas 01')
            ->assertDontSee('Vitaminas 11')
            ->assertDontSee('Cuidado personal')
            ->assertSee('search=Vitaminas&amp;page=2', false);

        $secondPage = $this->get(route('admin.categorias.index', ['search' => 'Vitaminas', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Mostrando 11 a 12 de 12 categorías')
            ->assertSee('Vitaminas 11')
            ->assertSee('Vitaminas 12')
            ->assertDontSee('Cuidado personal');
    }

    public function test_category_name_is_escaped_in_the_list_and_modals(): void
    {
        $user = User::factory()->create();
        Categoria::factory()->create(['nombre' => '<script>alert("categoria")</script>']);

        $response = $this->actingAs($user)->get(route('admin.categorias.index'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;categoria&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("categoria")</script>', false);
    }
}
