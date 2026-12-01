<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_users(): void
    {
        $response = $this->get(route('admin.users.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_users_and_role_selection_modals(): void
    {
        $authenticatedUser = User::factory()->create();
        $managedUser = User::factory()->create();
        $role = Role::create(['name' => 'Farmacéutico', 'guard_name' => 'web']);
        $managedUser->assignRole($role);

        $response = $this->actingAs($authenticatedUser)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertSee('Listado de usuarios registrados')
            ->assertSee($managedUser->name)
            ->assertSee($managedUser->email)
            ->assertSee('Farmacéutico')
            ->assertSee('editUserModal-'.$managedUser->id)
            ->assertSee('deleteUserModal-'.$managedUser->id)
            ->assertSee('input-group-text', false)
            ->assertSee('bi-person-badge', false)
            ->assertDontSee('form-control-icon', false)
            ->assertSee('name="role_id"', false);
    }

    public function test_user_is_created_with_selected_role_and_hashed_password(): void
    {
        $authenticatedUser = User::factory()->create();
        $role = Role::create(['name' => 'Cajero', 'guard_name' => 'web']);

        $response = $this->actingAs($authenticatedUser)->post(route('admin.users.store'), [
            'name' => 'María Pérez',
            'email' => 'maria.perez@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role_id' => $role->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Usuario creado correctamente.');
        $this->assertDatabaseHas('users', [
            'name' => 'María Pérez',
            'email' => 'maria.perez@example.com',
        ]);

        $createdUser = User::query()->where('email', 'maria.perez@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secure-password', $createdUser->password));
        $this->assertTrue($createdUser->hasRole($role));

        $listResponse = $this->get(route('admin.users.index'));

        $listResponse->assertOk()
            ->assertSee('María Pérez')
            ->assertSee('id="create-user-name"', false)
            ->assertSee('value=""', false);
    }

    public function test_user_cannot_be_assigned_a_role_from_another_guard(): void
    {
        $authenticatedUser = User::factory()->create();
        $role = Role::create(['name' => 'API', 'guard_name' => 'api']);

        $response = $this->actingAs($authenticatedUser)->post(route('admin.users.store'), [
            'name' => 'Usuario de prueba',
            'email' => 'prueba@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role_id' => $role->id,
        ]);

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('users', ['email' => 'prueba@example.com']);
    }

    public function test_administrator_cannot_assign_the_super_admin_role(): void
    {
        $this->seed(PermissionSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('Administrador');
        $superAdminRole = Role::query()->where('name', 'Super Admin')->firstOrFail();

        $this->actingAs($administrator)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('<option value="'.$superAdminRole->id.'"', false);

        $response = $this->actingAs($administrator)->post(route('admin.users.store'), [
            'name' => 'Usuario privilegiado',
            'email' => 'privilegiado@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role_id' => $superAdminRole->id,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'privilegiado@example.com']);
    }

    public function test_user_profile_and_role_are_updated_without_changing_blank_password(): void
    {
        $authenticatedUser = User::factory()->create();
        $user = User::factory()->create(['password' => Hash::make('old-password')]);
        $previousRole = Role::create(['name' => 'Auxiliar', 'guard_name' => 'web']);
        $newRole = Role::create(['name' => 'Supervisor', 'guard_name' => 'web']);
        $user->assignRole($previousRole);

        $response = $this->actingAs($authenticatedUser)->put(route('admin.users.update', $user), [
            'name' => 'Nombre actualizado',
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'role_id' => $newRole->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Usuario actualizado correctamente.');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nombre actualizado']);

        $updatedUser = $user->fresh();
        $this->assertTrue($updatedUser->hasRole($newRole));
        $this->assertFalse($updatedUser->hasRole($previousRole));
        $this->assertTrue(Hash::check('old-password', $updatedUser->password));
    }

    public function test_user_password_can_be_changed_from_the_edit_modal(): void
    {
        $authenticatedUser = User::factory()->create();
        $user = User::factory()->create(['password' => Hash::make('old-password')]);
        $role = Role::create(['name' => 'Farmacéutico', 'guard_name' => 'web']);

        $response = $this->actingAs($authenticatedUser)->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
            'role_id' => $role->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Usuario actualizado correctamente.');

        $updatedUser = $user->fresh();
        $this->assertTrue(Hash::check('new-secure-password', $updatedUser->password));
        $this->assertFalse(Hash::check('old-password', $updatedUser->password));
    }

    public function test_user_can_be_deleted(): void
    {
        $authenticatedUser = User::factory()->create();
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Temporal', 'guard_name' => 'web']);
        $user->assignRole($role);

        $response = $this->actingAs($authenticatedUser)->delete(route('admin.users.destroy', $user));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Usuario eliminado correctamente.');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_user_cannot_delete_itself(): void
    {
        $authenticatedUser = User::factory()->create();

        $response = $this->actingAs($authenticatedUser)->delete(route('admin.users.destroy', $authenticatedUser));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'No puedes eliminar tu propio usuario.');
        $this->assertDatabaseHas('users', ['id' => $authenticatedUser->id]);
    }

    public function test_user_cannot_change_its_own_role(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $rolActual = Role::query()->where('name', 'Contador')->firstOrFail();
        $rolActual->givePermissionTo(['usuarios.ver', 'usuarios.editar']);
        $otroRol = Role::query()->where('name', 'Vendedor')->firstOrFail();
        $user->assignRole($rolActual);

        $response = $this->actingAs($user)->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'role_id' => $otroRol->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'No puedes cambiar tu propio rol.');
        $this->assertTrue($user->fresh()->hasRole($rolActual));
        $this->assertFalse($user->fresh()->hasRole($otroRol));
    }

    public function test_administrator_cannot_remove_the_super_admin_role(): void
    {
        $administrador = User::factory()->create();
        $superAdmin = User::factory()->create();
        $rolSuperAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $otroRol = Role::create(['name' => 'Administrador', 'guard_name' => 'web']);
        $superAdmin->assignRole($rolSuperAdmin);

        $response = $this->actingAs($administrador)->put(route('admin.users.update', $superAdmin), [
            'name' => $superAdmin->name,
            'email' => $superAdmin->email,
            'password' => '',
            'password_confirmation' => '',
            'role_id' => $otroRol->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'Solo un Super Admin puede cambiar el rol de otro Super Admin.');
        $this->assertTrue($superAdmin->fresh()->hasRole($rolSuperAdmin));
    }

    public function test_administrator_cannot_delete_a_super_admin_user(): void
    {
        $this->seed(PermissionSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('Administrador');
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($administrator)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('data-bs-target="#editUserModal-'.$superAdmin->id.'"', false)
            ->assertDontSee('data-bs-target="#deleteUserModal-'.$superAdmin->id.'"', false);

        $response = $this->actingAs($administrator)->delete(route('admin.users.destroy', $superAdmin));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'Solo un Super Admin puede eliminar otro usuario Super Admin.');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    public function test_super_admin_can_change_another_super_admin_role(): void
    {
        $superAdmin = User::factory()->create();
        $otroSuperAdmin = User::factory()->create();
        $rolSuperAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $nuevoRol = Role::create(['name' => 'Administrador', 'guard_name' => 'web']);
        $superAdmin->assignRole($rolSuperAdmin);
        $otroSuperAdmin->assignRole($rolSuperAdmin);

        $response = $this->actingAs($superAdmin)->put(route('admin.users.update', $otroSuperAdmin), [
            'name' => $otroSuperAdmin->name,
            'email' => $otroSuperAdmin->email,
            'password' => '',
            'password_confirmation' => '',
            'role_id' => $nuevoRol->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Usuario actualizado correctamente.');
        $this->assertTrue($otroSuperAdmin->fresh()->hasRole($nuevoRol));
    }

    public function test_search_filters_users_and_is_preserved_in_pagination(): void
    {
        $authenticatedUser = User::factory()->create();

        foreach (range(1, 12) as $number) {
            User::factory()->create([
                'name' => sprintf('Paciente %02d', $number),
                'email' => sprintf('paciente%02d@example.com', $number),
            ]);
        }
        User::factory()->create([
            'name' => 'Proveedor',
            'email' => 'proveedor@example.com',
        ]);

        $firstPage = $this->actingAs($authenticatedUser)->get(route('admin.users.index', ['search' => 'Paciente']));

        $firstPage->assertOk()
            ->assertSee('Se encontraron')
            ->assertSee('<strong>12</strong>', false)
            ->assertSee('Paciente 01')
            ->assertDontSee('Paciente 11')
            ->assertDontSee('Proveedor')
            ->assertSee('search=Paciente&amp;page=2', false);

        $secondPage = $this->get(route('admin.users.index', ['search' => 'Paciente', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Mostrando 11 a 12 de 12 usuarios')
            ->assertSee('Paciente 11')
            ->assertSee('Paciente 12')
            ->assertDontSee('Proveedor');

        $noResults = $this->get(route('admin.users.index', ['search' => 'Sin coincidencias']));

        $noResults->assertOk()
            ->assertSee('<strong>0</strong>', false)
            ->assertSee('“Sin coincidencias”');
    }
}
