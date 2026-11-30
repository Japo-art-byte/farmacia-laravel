<?php

namespace Tests\Feature;

use Database\Seeders\SucursalSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SucursalSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_two_sucursales(): void
    {
        $this->seed(SucursalSeeder::class);

        $this->assertDatabaseCount('sucursales', 2);
    }
}
