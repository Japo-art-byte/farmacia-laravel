<?php

namespace Tests\Feature;

use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SucursalControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_branches(): void
    {
        $response = $this->get(route('admin.sucursales.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_branch_list_and_crud_modals(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create([
            'nombre' => 'Sucursal Central',
            'estado' => true,
        ]);

        $response = $this->actingAs($user)->get(route('admin.sucursales.index'));

        $response->assertOk()
            ->assertSee('Listado de sucursales registradas')
            ->assertSee('Sucursal Central')
            ->assertSee('Activa')
            ->assertSee('editSucursalModal-'.$sucursal->id)
            ->assertSee('deleteSucursalModal-'.$sucursal->id)
            ->assertSee('input-group-text', false)
            ->assertSee('bi-geo-alt', false)
            ->assertSee('bi-toggle-on', false)
            ->assertDontSee('form-control-icon', false)
            ->assertSee('name="estado"', false);
    }

    public function test_sucursal_is_created_with_active_state_and_optional_phone(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.sucursales.store'), [
            'nombre' => 'Sucursal Norte',
            'direccion' => 'Avenida Central 123',
            'telefono' => '',
            'estado' => '1',
        ]);

        $response->assertRedirect(route('admin.sucursales.index'))
            ->assertSessionHas('success', 'Sucursal creada correctamente.');
        $this->assertDatabaseHas('sucursales', [
            'nombre' => 'Sucursal Norte',
            'direccion' => 'Avenida Central 123',
            'telefono' => null,
            'estado' => 1,
        ]);

        $listResponse = $this->get(route('admin.sucursales.index'));

        $listResponse->assertOk()
            ->assertSee('Sucursal Norte')
            ->assertSee('id="create-sucursal-name"', false)
            ->assertSee('value=""', false);
    }

    public function test_sucursal_requires_name_address_and_boolean_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.sucursales.store'), []);

        $response->assertSessionHasErrors([
            'nombre' => 'El campo nombre de sucursal es obligatorio.',
            'direccion',
            'estado',
        ]);
        $this->assertDatabaseCount('sucursales', 0);
    }

    public function test_sucursal_state_must_be_boolean(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.sucursales.store'), [
            'nombre' => 'Sucursal Inválida',
            'direccion' => 'Calle Principal 123',
            'estado' => 'activa',
        ]);

        $response->assertSessionHasErrors('estado');
        $this->assertDatabaseCount('sucursales', 0);
    }

    public function test_sucursal_can_be_updated_and_marked_inactive(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create(['estado' => true]);

        $response = $this->actingAs($user)->put(route('admin.sucursales.update', $sucursal), [
            'nombre' => 'Sucursal Actualizada',
            'direccion' => 'Calle Nueva 456',
            'telefono' => '555-123-4567',
            'estado' => '0',
        ]);

        $response->assertRedirect(route('admin.sucursales.index'))
            ->assertSessionHas('success', 'Sucursal actualizada correctamente.');
        $this->assertDatabaseHas('sucursales', [
            'id' => $sucursal->id,
            'nombre' => 'Sucursal Actualizada',
            'direccion' => 'Calle Nueva 456',
            'telefono' => '555-123-4567',
            'estado' => 0,
        ]);
    }

    public function test_sucursal_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();

        $response = $this->actingAs($user)->delete(route('admin.sucursales.destroy', $sucursal));

        $response->assertRedirect(route('admin.sucursales.index'))
            ->assertSessionHas('success', 'Sucursal eliminada correctamente.');
        $this->assertDatabaseMissing('sucursales', ['id' => $sucursal->id]);
    }

    public function test_search_filters_branches_and_is_preserved_in_pagination(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 12) as $number) {
            Sucursal::factory()->create([
                'nombre' => sprintf('Farmacia %02d', $number),
                'direccion' => sprintf('Calle %02d', $number),
            ]);
        }
        Sucursal::factory()->create([
            'nombre' => 'Botica Sur',
            'direccion' => 'Avenida Independencia',
        ]);

        $firstPage = $this->actingAs($user)->get(route('admin.sucursales.index', ['search' => 'Farmacia']));

        $firstPage->assertOk()
            ->assertSee('Se encontraron')
            ->assertSee('<strong>12</strong>', false)
            ->assertSee('Farmacia 01')
            ->assertDontSee('Farmacia 11')
            ->assertDontSee('Botica Sur')
            ->assertSee('search=Farmacia&amp;page=2', false);

        $secondPage = $this->get(route('admin.sucursales.index', ['search' => 'Farmacia', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Mostrando 11 a 12 de 12 sucursales')
            ->assertSee('Farmacia 11')
            ->assertSee('Farmacia 12')
            ->assertDontSee('Botica Sur');

        $noResults = $this->get(route('admin.sucursales.index', ['search' => 'Sin coincidencias']));

        $noResults->assertOk()
            ->assertSee('<strong>0</strong>', false)
            ->assertSee('“Sin coincidencias”');
    }

    public function test_search_matches_branch_address_and_phone(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create([
            'nombre' => 'Sucursal Central',
            'direccion' => 'Avenida Salud 456',
            'telefono' => '555-999-8888',
        ]);

        $addressSearch = $this->actingAs($user)->get(route('admin.sucursales.index', ['search' => 'Avenida Salud']));

        $addressSearch->assertOk()
            ->assertSee($sucursal->nombre)
            ->assertSee($sucursal->direccion);

        $phoneSearch = $this->get(route('admin.sucursales.index', ['search' => '999-8888']));

        $phoneSearch->assertOk()
            ->assertSee($sucursal->nombre)
            ->assertSee($sucursal->telefono);
    }

    public function test_branch_name_is_escaped_in_the_list_and_modals(): void
    {
        $user = User::factory()->create();
        Sucursal::factory()->create([
            'nombre' => 'Farmacia <script>alert("x")</script>',
            'direccion' => 'Calle <script>alert("address")</script>',
            'telefono' => '<script>alert("phone")</script>',
        ]);

        $response = $this->actingAs($user)->get(route('admin.sucursales.index'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;address&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;phone&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>', false);
    }
}
