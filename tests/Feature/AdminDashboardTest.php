<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $response = $this->get(route('home'));

        $response->assertRedirect(route('login'));
    }

    public function test_dashboard_guides_the_user_when_modules_have_no_records(): void
    {
        $administrator = User::factory()->create();

        $response = $this->actingAs($administrator)->get(route('home'));

        $response->assertOk()
            ->assertSee('Aún no hay sucursales')
            ->assertSee('Sin roles configurados')
            ->assertSee('Tu equipo empieza aquí')
            ->assertSee('Personaliza tu centro de operaciones')
            ->assertSee('Completa los datos de tu farmacia');
    }

    public function test_dashboard_summarizes_all_admin_modules_from_live_records(): void
    {
        $this->seed(PermissionSeeder::class);
        $administrator = User::factory()->create(['name' => 'Ana Administradora']);
        $employeeUser = User::factory()->create();
        $activeBranch = Sucursal::factory()->create([
            'nombre' => 'Sucursal Centro',
            'estado' => true,
        ]);
        $inactiveBranch = Sucursal::factory()->create([
            'nombre' => 'Sucursal Norte',
            'estado' => false,
        ]);
        $administrator->assignRole('Administrador');

        Empleado::query()->create([
            'usuario_id' => $employeeUser->id,
            'sucursal_id' => $activeBranch->id,
            'nombres' => 'Lucía',
            'apellidos' => 'Pérez',
            'tipo_doc' => 'DNI',
            'numero_doc' => 'DOC-1001',
            'direccion' => 'Calle Uno 123',
            'profesion' => 'Farmacéutica',
            'fecha_nacimiento' => '1990-04-12',
            'genero' => 'F',
            'estado' => 'activo',
        ]);
        Empleado::query()->create([
            'usuario_id' => User::factory()->create()->id,
            'sucursal_id' => $inactiveBranch->id,
            'nombres' => 'Mateo',
            'apellidos' => 'Ruiz',
            'tipo_doc' => 'DNI',
            'numero_doc' => 'DOC-1002',
            'direccion' => 'Calle Dos 456',
            'profesion' => 'Auxiliar',
            'fecha_nacimiento' => '1995-08-20',
            'genero' => 'M',
            'estado' => 'inactivo',
        ]);
        Ajuste::query()->create([
            'nombre' => 'Farmacia Horizonte',
            'descripcion' => 'Cuidamos de ti cada día.',
            'direccion' => 'Av. Salud 200',
            'telefono' => '555-0100',
            'email' => 'hola@horizonte.test',
            'divisa' => 'PEN',
        ]);

        $response = $this->actingAs($administrator)->get(route('home'));

        $response->assertOk()
            ->assertViewHas('stats', [
                'usuarios' => 3,
                'roles' => Role::query()->where('guard_name', 'web')->count(),
                'permisos' => Permission::query()->where('guard_name', 'web')->count(),
                'empleados' => 2,
                'empleadosActivos' => 1,
                'empleadosInactivos' => 1,
                'sucursales' => 2,
                'sucursalesActivas' => 1,
            ])
            ->assertSee('Farmacia Horizonte')
            ->assertSee('Sucursal Centro')
            ->assertSee('Administrador')
            ->assertSee('Lucía Pérez')
            ->assertSee('Configuración')
            ->assertSee(route('admin.ajustes.index'))
            ->assertSee(route('admin.roles.index'))
            ->assertSee(route('admin.users.index'))
            ->assertSee(route('admin.sucursales.index'))
            ->assertSee(route('admin.empleados.index'));
    }
}
