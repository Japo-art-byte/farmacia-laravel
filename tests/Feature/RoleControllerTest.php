<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_roles(): void
    {
        $response = $this->get(route('admin.roles.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_roles_and_modal_actions(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Farmacéutico', 'guard_name' => 'web']);

        $response = $this->actingAs($user)->get(route('admin.roles.index'));

        $response->assertOk()
            ->assertSee('Listado de roles registrados')
            ->assertSee('Farmacéutico')
            ->assertSee('Nuevo rol')
            ->assertSee('editRoleModal-'.$role->id)
            ->assertSee('deleteRoleModal-'.$role->id);
    }

    public function test_roles_list_is_paginated_and_shows_total_records(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 12) as $number) {
            Role::create([
                'name' => sprintf('Rol %02d', $number),
                'guard_name' => 'web',
            ]);
        }

        $firstPage = $this->actingAs($user)->get(route('admin.roles.index'));

        $firstPage->assertOk()
            ->assertSee('Mostrando 1 a 10 de 12 roles')
            ->assertSee('Rol 01')
            ->assertDontSee('Rol 11')
            ->assertSee('Siguiente', false)
            ->assertDontSee('Showing', false)
            ->assertDontSee('resultados', false);

        $secondPage = $this->get(route('admin.roles.index', ['page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Mostrando 11 a 12 de 12 roles')
            ->assertSee('Rol 11')
            ->assertSee('Rol 12')
            ->assertSee('>11</td>', false);
    }

    public function test_search_filters_roles_and_is_preserved_in_pagination(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 12) as $number) {
            Role::create([
                'name' => sprintf('Operador %02d', $number),
                'guard_name' => 'web',
            ]);
        }
        Role::create(['name' => 'Supervisor', 'guard_name' => 'web']);

        $firstPage = $this->actingAs($user)->get(route('admin.roles.index', ['search' => 'Operador']));

        $firstPage->assertOk()
            ->assertSee('value="Operador"', false)
            ->assertSee('Se encontraron')
            ->assertSee('<strong>12</strong>', false)
            ->assertSee('resultados')
            ->assertSee('“Operador”')
            ->assertSee('Mostrando 1 a 10 de 12 roles')
            ->assertSee('Operador 01')
            ->assertDontSee('Operador 11')
            ->assertDontSee('Supervisor')
            ->assertSee('search=Operador&amp;page=2', false);

        $secondPage = $this->get(route('admin.roles.index', ['search' => 'Operador', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Se encontraron')
            ->assertSee('<strong>12</strong>', false)
            ->assertSee('Mostrando 11 a 12 de 12 roles')
            ->assertSee('Operador 11')
            ->assertSee('Operador 12')
            ->assertDontSee('Supervisor');

        $noResults = $this->get(route('admin.roles.index', ['search' => 'Sin coincidencias']));

        $noResults->assertOk()
            ->assertSee('Se encontraron')
            ->assertSee('<strong>0</strong>', false)
            ->assertSee('resultados')
            ->assertSee('“Sin coincidencias”');
    }

    public function test_role_is_created_with_selected_permissions(): void
    {
        $user = User::factory()->create();
        $permission = Permission::create(['name' => 'ver inventario', 'guard_name' => 'web']);

        $response = $this->actingAs($user)->post(route('admin.roles.store'), [
            'name' => 'Inventario',
            'permissions' => [$permission->id],
        ]);

        $response->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success', 'Rol creado correctamente.');
        $this->assertDatabaseHas('roles', ['name' => 'Inventario', 'guard_name' => 'web']);

        $role = Role::findByName('Inventario', 'web');
        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);

        $listResponse = $this->get(route('admin.roles.index'));

        $listResponse->assertOk()
            ->assertSee('Inventario')
            ->assertSee('id="create-role-name"', false)
            ->assertSee('value=""', false);
    }

    public function test_role_name_and_permissions_are_updated(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Operador', 'guard_name' => 'web']);
        $permission = Permission::create(['name' => 'editar inventario', 'guard_name' => 'web']);

        $response = $this->actingAs($user)->put(route('admin.roles.update', $role), [
            'name' => 'Supervisor',
            'permissions' => [$permission->id],
        ]);

        $response->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success', 'Rol actualizado correctamente.');
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Supervisor']);
        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_unassigned_role_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Temporal', 'guard_name' => 'web']);

        $response = $this->actingAs($user)->delete(route('admin.roles.destroy', $role));

        $response->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success', 'Rol eliminado correctamente.');
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_role_assigned_to_a_user_cannot_be_deleted(): void
    {
        $administrador = User::factory()->create();
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Cajero', 'guard_name' => 'web']);
        $user->assignRole($role);

        $response = $this->actingAs($administrador)->delete(route('admin.roles.destroy', $role));

        $response->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('error', 'No se puede eliminar un rol que está asignado a usuarios.');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_role_name_must_be_unique_for_the_web_guard(): void
    {
        $user = User::factory()->create();
        Role::create(['name' => 'Administrador', 'guard_name' => 'web']);

        $response = $this->actingAs($user)->post(route('admin.roles.store'), [
            'name' => 'Administrador',
            '_role_form' => 'create',
        ]);

        $response->assertSessionHasErrors([
            'name' => 'El campo nombre del rol ya está en uso.',
        ]);
        $this->assertDatabaseCount('roles', 1);
    }

    public function test_role_cannot_receive_permissions_from_another_guard(): void
    {
        $user = User::factory()->create();
        $permission = Permission::create(['name' => 'api access', 'guard_name' => 'api']);

        $response = $this->actingAs($user)->post(route('admin.roles.store'), [
            'name' => 'Operador',
            'permissions' => [$permission->id],
        ]);

        $response->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('roles', ['name' => 'Operador']);
    }

    public function test_administrator_cannot_edit_or_delete_system_roles(): void
    {
        $this->seed(PermissionSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('Administrador');
        $superAdminRole = Role::query()->where('name', 'Super Admin')->firstOrFail();
        $administratorRole = Role::query()->where('name', 'Administrador')->firstOrFail();

        $this->actingAs($administrator)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertDontSee('data-bs-target="#editRoleModal-'.$superAdminRole->id.'"', false)
            ->assertDontSee('data-bs-target="#deleteRoleModal-'.$administratorRole->id.'"', false);

        $this->actingAs($administrator)
            ->put(route('admin.roles.update', $superAdminRole), [
                'name' => 'Rol renombrado',
            ])
            ->assertForbidden();

        $this->delete(route('admin.roles.destroy', $administratorRole))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $superAdminRole->id, 'name' => 'Super Admin']);
        $this->assertDatabaseHas('roles', ['id' => $administratorRole->id, 'name' => 'Administrador']);
    }
}
