<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmpleadoControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_employees(): void
    {
        $response = $this->get(route('admin.empleados.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_employee_list_and_crud_modals(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal));

        $response = $this->actingAs($user)->get(route('admin.empleados.index'));

        $response->assertOk()
            ->assertSee('Listado de empleados registrados')
            ->assertSee('Ana María')
            ->assertSee('12345678')
            ->assertSee('class="employee-modal-form"', false)
            ->assertSee($user->email)
            ->assertSee($sucursal->nombre)
            ->assertSee('editEmpleadoModal-'.$empleado->id)
            ->assertSee('deleteEmpleadoModal-'.$empleado->id)
            ->assertSee('name="email"', false)
            ->assertDontSee('name="usuario_id"', false)
            ->assertSee('name="avatar"', false)
            ->assertSee('data-avatar-preview="avatar-preview-create"', false)
            ->assertSee('id="avatar-placeholder-create"', false)
            ->assertSee('data-avatar-preview="avatar-preview-edit-'.$empleado->id.'"', false)
            ->assertSee('name="fecha_nacimiento"', false);
    }

    public function test_new_employee_button_opens_the_create_modal(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.empleados.index'));

        $response->assertOk()
            ->assertSee('data-bs-target="#createEmpleadoModal">', false)
            ->assertSee('id="createEmpleadoModal"', false)
            ->assertSee('id="create-empleado-submit"', false);
    }

    public function test_employee_is_created_with_an_embedded_avatar(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.empleados.store'), array_merge(
            $this->employeeFormAttributes($user, $sucursal, ['usuario_id' => $user->id]),
            ['avatar' => UploadedFile::fake()->image('avatar.jpg', 120, 120)],
        ));

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado creado correctamente.');

        $this->assertDatabaseHas('empleados', [
            'sucursal_id' => $sucursal->id,
            'nombres' => 'Ana María',
            'apellidos' => 'García López',
            'numero_doc' => '12345678',
            'estado' => 'activo',
        ]);

        $empleado = Empleado::query()->firstOrFail();
        $createdUser = $empleado->usuario;
        $this->assertNotSame($user->id, $createdUser->id);
        $this->assertSame('empleado@farmacia.test', $createdUser->email);
        $this->assertSame('Ana María García López', $createdUser->name);
        $this->assertTrue(Hash::check('12345678', $createdUser->password));
        $this->assertTrue($createdUser->hasRole('Empleado'));
        $this->assertNotNull($empleado->avatar);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $empleado->avatar);

        $listResponse = $this->get(route('admin.empleados.index'));

        $listResponse->assertOk()
            ->assertSee(route('admin.empleados.avatar', ['empleadoId' => $empleado->id]), false)
            ->assertDontSee($empleado->avatar, false);
    }

    public function test_avatar_endpoint_serves_the_embedded_image(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => 'data:image/jpeg;base64,'.base64_encode('avatar-jpeg'),
        ]));

        $response = $this->actingAs($user)->get(route('admin.empleados.avatar', ['empleadoId' => $empleado->id]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertSee('avatar-jpeg', false);
    }

    public function test_avatar_endpoint_serves_a_placeholder_for_a_legacy_file_path(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => 'empleados/avatar-antiguo.jpg',
        ]));

        $response = $this->actingAs($user)->get(route('admin.empleados.avatar', ['empleadoId' => $empleado->id]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);
    }

    public function test_avatar_endpoint_returns_not_found_without_an_avatar(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal));

        $response = $this->actingAs($user)->get(route('admin.empleados.avatar', ['empleadoId' => $empleado->id]));

        $response->assertNotFound();
    }

    public function test_employee_requires_all_non_nullable_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.empleados.store'), []);

        $response->assertSessionHasErrors([
            'sucursal_id',
            'nombres',
            'apellidos',
            'email',
            'tipo_doc',
            'numero_doc',
            'direccion',
            'profesion',
            'fecha_nacimiento',
            'genero',
            'estado',
        ]);
        $this->assertDatabaseCount('empleados', 0);
    }

    public function test_employee_document_number_must_be_unique(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        Empleado::query()->create($this->empleadoAttributes($user, $sucursal));

        $response = $this->actingAs($user)->post(
            route('admin.empleados.store'),
            $this->employeeFormAttributes($user, $sucursal, ['nombres' => 'Otro empleado']),
        );

        $response->assertSessionHasErrors('numero_doc');
        $this->assertDatabaseCount('empleados', 1);
    }

    public function test_employee_rejects_invalid_relationships_and_enum_values(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.empleados.store'), $this->employeeFormAttributes(
            $user,
            $sucursal,
            [
                'sucursal_id' => 999999,
                'tipo_doc' => 'INVALIDO',
                'genero' => 'X',
                'estado' => 'pendiente',
            ],
        ));

        $response->assertSessionHasErrors([
            'sucursal_id',
            'tipo_doc',
            'genero',
            'estado',
        ]);
        $this->assertDatabaseCount('empleados', 0);
    }

    public function test_employee_can_be_updated_without_changing_its_avatar_when_no_new_file_is_uploaded(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $avatar = 'data:image/jpeg;base64,'.base64_encode('avatar-anterior');
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => $avatar,
        ]));

        $response = $this->actingAs($user)->put(
            route('admin.empleados.update', $empleado),
            $this->employeeFormAttributes($user, $sucursal, [
                'nombres' => 'Ana Actualizada',
                'email' => 'empleado@farmacia.test',
                'estado' => 'inactivo',
            ]),
        );

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado actualizado correctamente.');
        $this->assertDatabaseHas('empleados', [
            'id' => $empleado->id,
            'nombres' => 'Ana Actualizada',
            'numero_doc' => '12345678',
            'avatar' => $avatar,
            'estado' => 'inactivo',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Ana Actualizada García López',
            'email' => 'empleado@farmacia.test',
        ]);
        $this->assertTrue($user->fresh()->hasRole('Empleado'));
    }

    public function test_uploading_a_new_employee_avatar_replaces_the_previous_one(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $avatarAnterior = 'data:image/jpeg;base64,'.base64_encode('avatar anterior');
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => $avatarAnterior,
        ]));

        $response = $this->actingAs($user)->put(
            route('admin.empleados.update', $empleado),
            array_merge(
                $this->employeeFormAttributes($user, $sucursal),
                ['avatar' => UploadedFile::fake()->image('avatar-nuevo.jpg', 120, 120)],
            ),
        );

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado actualizado correctamente.');
        $empleado->refresh();
        $this->assertNotSame($avatarAnterior, $empleado->avatar);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $empleado->avatar);
    }

    public function test_avatar_column_accepts_a_large_embedded_image(): void
    {
        $avatar = 'data:image/jpeg;base64,'.str_repeat('A', 70000);
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();

        Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => $avatar,
        ]));

        $this->assertSame($avatar, Empleado::query()->firstOrFail()->avatar);
    }

    public function test_employee_can_be_deleted(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $role = Role::query()->firstOrCreate([
            'name' => 'Empleado',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(['empleados.ver', 'empleados.eliminar']);
        $user->assignRole($role);
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => 'data:image/jpeg;base64,'.base64_encode('avatar'),
        ]));

        $response = $this->actingAs($user)->delete(route('admin.empleados.destroy', $empleado));

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado eliminado correctamente.');
        $this->assertDatabaseMissing('empleados', ['id' => $empleado->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('model_has_roles', [
            'model_id' => $user->id,
            'model_type' => User::class,
        ]);
    }

    public function test_user_and_branch_cannot_be_deleted_while_assigned_to_an_employee(): void
    {
        $administrador = User::factory()->create();
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        Empleado::query()->create($this->empleadoAttributes($user, $sucursal));

        $userResponse = $this->actingAs($administrador)->delete(route('admin.users.destroy', $user));
        $userResponse->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'No se puede eliminar un usuario asignado a uno o más empleados.');

        $branchResponse = $this->delete(route('admin.sucursales.destroy', $sucursal));
        $branchResponse->assertRedirect(route('admin.sucursales.index'))
            ->assertSessionHas('error', 'No se puede eliminar una sucursal que tiene empleados asignados.');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('sucursales', ['id' => $sucursal->id]);
        $this->assertDatabaseCount('empleados', 1);
    }

    public function test_employee_search_matches_name_and_preserves_search_in_pagination(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();

        foreach (range(1, 11) as $number) {
            Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
                'nombres' => sprintf('Empleado %02d', $number),
                'numero_doc' => sprintf('DOC-%04d', $number),
            ]));
        }

        $firstPage = $this->actingAs($user)->get(route('admin.empleados.index', ['search' => 'Empleado']));

        $firstPage->assertOk()
            ->assertSee('<strong>11</strong>', false)
            ->assertSee('Empleado 01')
            ->assertDontSee('Empleado 11')
            ->assertSee('search=Empleado&amp;page=2', false);

        $secondPage = $this->get(route('admin.empleados.index', ['search' => 'Empleado', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Empleado 11')
            ->assertSee('Mostrando 11 a 11 de 11 empleados');
    }

    public function test_employee_free_text_is_escaped_in_the_list_and_modals(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'nombres' => '<script>alert("empleado")</script>',
            'profesion' => '<script>alert("profesion")</script>',
            'direccion' => '<script>alert("direccion")</script>',
        ]));

        $response = $this->actingAs($user)->get(route('admin.empleados.index'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;empleado&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;profesion&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("empleado")</script>', false)
            ->assertDontSee('<script>alert("profesion")</script>', false);
    }

    public function test_failed_avatar_save_shows_a_simple_error_and_keeps_the_previous_avatar(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $empleado = Empleado::query()->create($this->empleadoAttributes($user, $sucursal, [
            'avatar' => 'data:image/jpeg;base64,'.base64_encode('avatar-anterior'),
        ]));
        $avatarAnterior = $empleado->avatar;

        DB::statement("CREATE TRIGGER fallo_guardado_avatar BEFORE UPDATE ON empleados BEGIN SELECT RAISE(ABORT, 'fallo'); END");

        $response = $this->actingAs($user)
            ->from(route('admin.empleados.index'))
            ->put(
                route('admin.empleados.update', $empleado),
                array_merge(
                    $this->employeeFormAttributes($user, $sucursal),
                    ['avatar' => UploadedFile::fake()->image('avatar-nuevo.jpg', 120, 120)],
                ),
            );

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('error', 'No se pudo guardar el avatar del empleado.');
        $this->assertSame($avatarAnterior, $empleado->fresh()->avatar);
    }

    /**
     * @return array<string, mixed>
     */
    private function empleadoAttributes(User $user, Sucursal $sucursal, array $overrides = []): array
    {
        return array_merge([
            'usuario_id' => $user->id,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'Ana María',
            'apellidos' => 'García López',
            'tipo_doc' => 'DNI',
            'numero_doc' => '12345678',
            'telefono' => '5551234567',
            'direccion' => 'Calle Salud 123',
            'profesion' => 'Farmacéutica',
            'fecha_nacimiento' => '1990-05-15',
            'genero' => 'F',
            'avatar' => null,
            'estado' => 'activo',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function employeeFormAttributes(User $user, Sucursal $sucursal, array $overrides = []): array
    {
        $attributes = $this->empleadoAttributes($user, $sucursal);
        unset($attributes['usuario_id']);

        return array_merge($attributes, [
            'email' => 'empleado@farmacia.test',
        ], $overrides);
    }
}
