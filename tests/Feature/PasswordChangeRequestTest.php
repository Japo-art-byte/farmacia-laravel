<?php

namespace Tests\Feature;

use App\Models\PasswordChangeRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PasswordChangeRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_forgot_password_creates_a_pending_request_without_revealing_whether_email_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'registered@example.com',
            'password' => 'previous-secure-password',
        ]);
        $message = 'Si existe una cuenta con ese correo, la solicitud quedará pendiente de autorización antes de actualizar la contraseña.';

        $registeredResponse = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $user->email,
                'password' => 'proposed-password-one',
                'password_confirmation' => 'proposed-password-one',
            ]);
        $passwordChangeRequest = PasswordChangeRequest::query()->firstOrFail();

        $this->assertTrue(Hash::check('proposed-password-one', $passwordChangeRequest->new_password_hash));
        $this->assertArrayNotHasKey('new_password_hash', $passwordChangeRequest->toArray());
        $this->assertTrue(Hash::check('previous-secure-password', $user->fresh()->password));

        $duplicateResponse = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $user->email,
                'password' => 'proposed-password-two',
                'password_confirmation' => 'proposed-password-two',
            ]);
        $unknownResponse = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'unknown@example.com',
                'password' => 'proposed-password-three',
                'password_confirmation' => 'proposed-password-three',
            ]);

        $registeredResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);
        $duplicateResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);
        $unknownResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);
        $this->assertDatabaseCount('password_change_requests', 1);
        $this->assertDatabaseHas('password_change_requests', [
            'user_id' => $user->id,
            'status' => PasswordChangeRequest::STATUS_PENDING,
        ]);
        $this->assertTrue(Hash::check('proposed-password-two', $passwordChangeRequest->fresh()->new_password_hash));
        $this->assertTrue(Hash::check('previous-secure-password', $user->fresh()->password));
        Notification::assertNothingSent();
    }

    public function test_password_recovery_requires_matching_confirmed_passwords(): void
    {
        $user = User::factory()->create(['email' => 'registered@example.com']);

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $user->email,
                'password' => 'proposed-password-one',
                'password_confirmation' => 'different-password',
            ]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('password_change_requests', 0);
    }

    public function test_administrator_can_approve_a_request_and_apply_the_proposed_password(): void
    {
        $this->seed(PermissionSeeder::class);
        Notification::fake();
        $administrator = User::factory()->create();
        $administrator->assignRole('Administrador');
        $user = User::factory()->create(['password' => 'previous-secure-password']);
        $passwordChangeRequest = PasswordChangeRequest::query()->create([
            'user_id' => $user->id,
            'status' => PasswordChangeRequest::STATUS_PENDING,
            'new_password_hash' => Hash::make('proposed-secure-password'),
        ]);

        $this->actingAs($administrator)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Solicitudes de recuperación de contraseña')
            ->assertSee($user->email);

        $response = $this->post(route('admin.users.password_requests.approve', $passwordChangeRequest));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Solicitud aprobada. La nueva contraseña ya está activa.');
        $this->assertDatabaseHas('password_change_requests', [
            'id' => $passwordChangeRequest->id,
            'status' => PasswordChangeRequest::STATUS_APPROVED,
            'reviewed_by' => $administrator->id,
            'new_password_hash' => null,
        ]);
        $updatedUser = $user->fresh();
        $this->assertTrue(Hash::check('proposed-secure-password', $updatedUser->password));
        $this->assertFalse(Hash::check('previous-secure-password', $updatedUser->password));
        Notification::assertNothingSent();
    }

    public function test_super_admin_can_reject_a_request_without_changing_the_password(): void
    {
        $this->seed(PermissionSeeder::class);
        Notification::fake();
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');
        $user = User::factory()->create(['password' => 'previous-secure-password']);
        $passwordChangeRequest = PasswordChangeRequest::query()->create([
            'user_id' => $user->id,
            'status' => PasswordChangeRequest::STATUS_PENDING,
            'new_password_hash' => Hash::make('proposed-secure-password'),
        ]);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.users.password_requests.reject', $passwordChangeRequest));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Solicitud rechazada.');
        $this->assertDatabaseHas('password_change_requests', [
            'id' => $passwordChangeRequest->id,
            'status' => PasswordChangeRequest::STATUS_REJECTED,
            'reviewed_by' => $superAdmin->id,
            'new_password_hash' => null,
        ]);
        $this->assertTrue(Hash::check('previous-secure-password', $user->fresh()->password));
        Notification::assertNothingSent();
    }

    public function test_user_with_users_permission_but_without_admin_role_cannot_review_requests(): void
    {
        $this->seed(PermissionSeeder::class);
        $auditorRole = Role::create(['name' => 'Auditor', 'guard_name' => 'web']);
        $auditorRole->givePermissionTo(Permission::findByName('usuarios.ver', 'web'));
        $auditor = User::factory()->create();
        $auditor->assignRole($auditorRole);
        $user = User::factory()->create();
        $passwordChangeRequest = PasswordChangeRequest::query()->create([
            'user_id' => $user->id,
            'status' => PasswordChangeRequest::STATUS_PENDING,
            'new_password_hash' => Hash::make('proposed-secure-password'),
        ]);

        $this->actingAs($auditor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('Solicitudes de recuperación de contraseña');

        $this->post(route('admin.users.password_requests.approve', $passwordChangeRequest))
            ->assertForbidden();

        $this->assertDatabaseHas('password_change_requests', [
            'id' => $passwordChangeRequest->id,
            'status' => PasswordChangeRequest::STATUS_PENDING,
        ]);
    }

    public function test_password_recovery_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.email'), [
                'email' => 'unknown@example.com',
                'password' => 'proposed-secure-password',
                'password_confirmation' => 'proposed-secure-password',
            ])->assertRedirect();
        }

        $this->post(route('password.email'), [
            'email' => 'unknown@example.com',
            'password' => 'proposed-secure-password',
            'password_confirmation' => 'proposed-secure-password',
        ])->assertStatus(429);
    }
}
