<?php

namespace Tests\Feature;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RoleSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_the_five_web_roles_and_can_run_again(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseCount('roles', 5);
        foreach (['Super Admin', 'Administrador', 'Contador', 'Vendedor', 'Empleado'] as $name) {
            $this->assertDatabaseHas('roles', [
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $this->seed(RoleSeeder::class);

        $this->assertDatabaseCount('roles', 5);
    }
}
