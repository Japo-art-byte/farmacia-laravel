<?php

namespace Tests\Feature;

use App\Models\DenominacionComunInternacional;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_public_registration_is_enabled(): void
    {
        $this->assertTrue(Route::has('register'));

        $this->get('/register')->assertOk();
    }

    public function test_public_registration_assigns_employee_role(): void
    {
        $this->seed(PermissionSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Nuevo Empleado',
            'email' => 'nuevo@farmacia.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $user = User::query()->where('email', 'nuevo@farmacia.test')->firstOrFail();
        $this->assertTrue($user->hasRole('Empleado'));
        $this->assertTrue($user->hasPermissionTo('productos.ver'));
        $this->assertFalse($user->hasPermissionTo('productos.crear'));
    }

    public function test_permission_seeder_assigns_permissions_to_the_existing_roles(): void
    {
        $this->seed(PermissionSeeder::class);

        $empleado = Role::query()->where('name', 'Empleado')->firstOrFail();
        $administrador = Role::query()->where('name', 'Administrador')->firstOrFail();

        $this->assertTrue($empleado->hasPermissionTo('productos.ver'));
        $this->assertFalse($empleado->hasPermissionTo('productos.crear'));
        $this->assertFalse($empleado->hasPermissionTo('ajustes.ver'));
        $this->assertTrue($administrador->hasPermissionTo('roles.eliminar'));
        $this->assertTrue($administrador->hasPermissionTo('productos.crear'));
    }

    public function test_employee_can_view_products_but_cannot_create_them(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Empleado');
        $producto = Producto::factory()->create(['codigo_producto' => 'MED-LECTURA']);

        $listResponse = $this->actingAs($user)->get(route('admin.productos.index'));
        $listResponse->assertOk()
            ->assertDontSee('Nuevo producto')
            ->assertDontSee('data-bs-target="#editProductoModal-'.$producto->id.'"', false)
            ->assertDontSee('data-bs-target="#deleteProductoModal-'.$producto->id.'"', false);

        $createResponse = $this->post(route('admin.productos.store'), [
            'codigo_producto' => 'MED-PERMISO',
        ]);
        $createResponse->assertForbidden();
        $this->assertDatabaseCount('productos', 1);
    }

    public function test_vendor_can_create_and_edit_products_but_cannot_delete_them(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Vendedor');
        $producto = Producto::factory()->create(['codigo_producto' => 'MED-VENDEDOR']);

        $this->actingAs($user)
            ->post(route('admin.productos.store'), ['codigo_producto' => 'MED-NUEVO-VENDEDOR'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Producto creado correctamente.');

        $this->put(route('admin.productos.update', $producto), [
            'codigo_producto' => 'MED-VENDEDOR-ACTUALIZADO',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Producto actualizado correctamente.');

        $this->delete(route('admin.productos.destroy', $producto))->assertForbidden();
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'codigo_producto' => 'MED-VENDEDOR-ACTUALIZADO',
        ]);
    }

    public function test_employee_cannot_open_adjustments(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Empleado');

        $response = $this->actingAs($user)->get(route('admin.ajustes.index'));

        $response->assertForbidden();
    }

    public function test_adjustments_are_read_only_without_the_edit_permission(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Ajustes de lectura', 'guard_name' => 'web']);
        $role->givePermissionTo('ajustes.ver');
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.ajustes.index'))
            ->assertOk()
            ->assertSee('<fieldset class="border-0 p-0 m-0" disabled>', false)
            ->assertDontSee('Guardar ajustes');

        $this->post(route('admin.ajustes.store'), [])->assertForbidden();
    }

    public function test_administrator_can_manage_roles_and_products(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Administrador');

        $this->actingAs($user)
            ->get(route('admin.roles.index'))
            ->assertOk();

        $this->get(route('admin.productos.index'))
            ->assertOk();
    }

    public function test_employee_only_sees_the_navigation_allowed_by_its_permissions(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Empleado');

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk()
            ->assertSee('Productos')
            ->assertSee('Sinonimias')
            ->assertDontSee(route('admin.ajustes.index'))
            ->assertDontSee(route('admin.roles.index'))
            ->assertDontSee(route('admin.users.index'))
            ->assertDontSee(route('admin.empleados.index'));
    }

    public function test_super_admin_bypasses_permission_checks(): void
    {
        $this->seed(PermissionSeeder::class);
        Role::query()->where('name', 'Super Admin')->firstOrFail()->syncPermissions([]);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $response = $this->actingAs($user)->get(route('admin.roles.index'));

        $response->assertOk();
    }

    public function test_employee_cannot_create_a_synonym(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Empleado');
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);

        $response = $this->actingAs($user)->post(
            route('admin.denominaciones.sinonimias.store', $denominacion),
            ['nombre' => 'Acetaminofén'],
        );

        $response->assertForbidden();
        $this->assertDatabaseCount('sinonimias', 0);
    }
}
