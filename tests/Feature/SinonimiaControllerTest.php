<?php

namespace Tests\Feature;

use App\Models\DenominacionComunInternacional;
use App\Models\Sinonimia;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SinonimiaControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_sinonimia_index_requires_authentication(): void
    {
        $this->get(route('admin.sinonimias.index'))->assertRedirect(route('login'));
    }

    public function test_user_with_permission_can_view_sinonimias(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Empleado');
        $dci = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        Sinonimia::query()->create(['denominacion_comun_internacional_id' => $dci->id, 'nombre' => 'Acetaminofén']);

        $this->actingAs($user)
            ->get(route('admin.sinonimias.index'))
            ->assertOk()
            ->assertSee('Acetaminofén')
            ->assertSee('Paracetamol');
    }

    public function test_user_with_permission_can_create_update_and_delete_sinonimia(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Administrador');
        $dci = DenominacionComunInternacional::query()->create(['nombre' => 'Ibuprofeno']);

        $this->actingAs($user)
            ->post(route('admin.sinonimias.store'), [
                'nombre' => 'Advil',
                'denominacion_comun_internacional_id' => $dci->id,
            ])
            ->assertRedirect(route('admin.sinonimias.index'))
            ->assertSessionHas('success');

        $sinonimia = Sinonimia::query()->firstOrFail();

        $this->actingAs($user)
            ->put(route('admin.sinonimias.update', $sinonimia), [
                'nombre' => 'Advil Max',
                'denominacion_comun_internacional_id' => $dci->id,
            ])
            ->assertRedirect(route('admin.sinonimias.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sinonimias', ['id' => $sinonimia->id, 'nombre' => 'Advil Max']);

        $this->actingAs($user)
            ->delete(route('admin.sinonimias.destroy', $sinonimia))
            ->assertRedirect(route('admin.sinonimias.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sinonimias', ['id' => $sinonimia->id]);
    }

    public function test_employee_cannot_create_sinonimia_from_module(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Empleado');
        $dci = DenominacionComunInternacional::query()->create(['nombre' => 'Ibuprofeno']);

        $this->actingAs($user)
            ->post(route('admin.sinonimias.store'), [
                'nombre' => 'Advil',
                'denominacion_comun_internacional_id' => $dci->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('sinonimias', 0);
    }
}
