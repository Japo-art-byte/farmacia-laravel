<?php

namespace Tests\Feature;

use Tests\TestCase;

class FlashMessagesTest extends TestCase
{
    public function test_flash_messages_are_displayed_with_sweetalert_on_the_admin_layout(): void
    {
        $message = '<script>alert("unsafe")</script>';

        $response = $this->withSession([
            'success' => $message,
            '_flash.old' => ['success'],
        ])->get(route('login'));

        $response->assertOk()
            ->assertSee('sweetalert2.all.min.js', false)
            ->assertSee('Swal.fire', false)
            ->assertSee("position: 'top-end'", false)
            ->assertSee('showConfirmButton: false', false)
            ->assertSee('timer: 5000', false)
            ->assertSee('unsafe', false)
            ->assertDontSee('<script>alert("unsafe")</script>', false)
            ->assertDontSee('alert alert-success', false);
    }

    public function test_flash_messages_are_displayed_with_sweetalert_on_the_password_recovery_page(): void
    {
        $message = 'Si existe una cuenta con ese correo, la solicitud quedará pendiente de autorización antes de actualizar la contraseña.';

        $this->withoutVite();

        $response = $this->withSession([
            'status' => $message,
            '_flash.old' => ['status'],
        ])->get(route('password.request'));

        $response->assertOk()
            ->assertSee('sweetalert2.all.min.js', false)
            ->assertSee('Swal.fire', false)
            ->assertSee($message);
    }
}
