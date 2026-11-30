<?php

namespace Tests\Feature;

use Database\Seeders\CategoriaSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CategoriaSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_eight_categories_without_duplicates(): void
    {
        $this->seed(CategoriaSeeder::class);
        $this->seed(CategoriaSeeder::class);

        $this->assertDatabaseCount('categorias', 8);
        $this->assertDatabaseHas('categorias', ['nombre' => 'Medicamentos']);
        $this->assertDatabaseHas('categorias', ['nombre' => 'Cuidado personal']);
    }
}
