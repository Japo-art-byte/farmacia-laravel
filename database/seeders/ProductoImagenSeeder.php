<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoImagenSeeder extends Seeder
{
    /**
     * Genera o actualiza la ilustración de los productos cuya imagen es automática.
     */
    public function run(): void
    {
        Producto::query()
            ->where('imagen_generada', true)
            ->orWhereNull('imagen')
            ->chunkById(100, function ($productos): void {
                foreach ($productos as $producto) {
                    $producto->regenerarImagenGenerada();
                }
            });
    }
}
