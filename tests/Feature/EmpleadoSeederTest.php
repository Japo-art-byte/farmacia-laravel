<?php

namespace Tests\Feature;

use Database\Seeders\EmpleadoSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SucursalSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EmpleadoSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_six_empleados_when_sucursales_and_roles_exist(): void
    {
        $this->seed([
            RoleSeeder::class,
            SucursalSeeder::class,
            EmpleadoSeeder::class,
        ]);

        $this->assertDatabaseCount('sucursales', 2);
        $this->assertDatabaseCount('empleados', 6);
        $this->assertDatabaseCount('users', 6);
    }

    public function test_seeder_reuses_existing_sucursales_and_can_run_again(): void
    {
        $this->seed([
            RoleSeeder::class,
            SucursalSeeder::class,
            EmpleadoSeeder::class,
        ]);
        $this->seed(EmpleadoSeeder::class);

        $this->assertDatabaseCount('sucursales', 2);
        $this->assertDatabaseCount('empleados', 6);
        $this->assertDatabaseCount('users', 6);
    }
}
