<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RegisterControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_register_screen_can_be_rendered(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_new_user_can_register_and_get_employee_role(): void
    {
        $this->seed(PermissionSeeder::class);

        $response = $this->post(route('register'), [
            'name' => 'Usuario Nuevo',
            'email' => 'nuevo@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $user = User::query()->where('email', 'nuevo@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('Empleado'));
        $this->assertFalse($user->hasRole('Administrador'));
    }
}
