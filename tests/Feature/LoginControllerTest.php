<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_uses_the_project_logo_as_the_browser_icon(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('<link rel="icon" type="image/png" href="'.asset('assets/static/images/japo-koi.png').'">', false);
    }

    public function test_password_recovery_page_uses_the_project_authentication_design(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk()
            ->assertSee('auth-layout')
            ->assertSee('Recupera tu contraseña')
            ->assertSee('name="email"', false)
            ->assertSee(route('login'), false)
            ->assertSee(asset('assets/static/images/japo-koi.png'), false);
    }

    public function test_password_reset_page_uses_the_project_authentication_design(): void
    {
        $response = $this->get(route('password.reset', ['token' => 'token-de-prueba']));

        $response->assertOk()
            ->assertSee('auth-layout')
            ->assertSee('Restablecer contraseña')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_seeded_account_can_sign_in_with_its_email_and_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post(route('login'), [
            'email' => 'jap@gmail.com',
            'password' => '12345678',
        ]);

        $response->assertRedirect(route('home'));
        $user = User::query()->where('email', 'jap@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('Super Admin'));
        $this->assertDatabaseHas('ajustes', [
            'nombre' => 'Farmacia Central',
            'email' => 'contacto@farmaciacentral.test',
            'divisa' => 'PEN',
        ]);
    }

    public function test_super_admin_seeder_preserves_an_existing_account_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Japo',
            'email' => 'jap@gmail.com',
            'password' => 'existing-password',
        ]);
        $originalPassword = $user->password;
        $this->seed(RoleSeeder::class);

        $this->seed(SuperAdminSeeder::class);

        $user->refresh();
        $this->assertSame($originalPassword, $user->password);
        $this->assertTrue($user->hasRole('Super Admin'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_credentials_show_a_spanish_error(): void
    {
        $user = User::factory()->create([
            'email' => 'usuario@farmacia.test',
            'password' => 'correct-password',
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors([
                'email' => 'El correo electrónico o la contraseña no son correctos.',
            ]);
    }
}
