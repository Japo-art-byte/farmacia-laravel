<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            SuperAdminSeeder::class,
            AjusteSeeder::class,
            CategoriaSeeder::class,
            LaboratorioSeeder::class,
            PresentacionSeeder::class,
            SucursalSeeder::class,
            EmpleadoSeeder::class,
            CatalogoProductoSeeder::class,
            ProductoSeeder::class,
            InspeccionTecnicaSeeder::class,
            ProductoImagenSeeder::class,
        ]);
    }
}
