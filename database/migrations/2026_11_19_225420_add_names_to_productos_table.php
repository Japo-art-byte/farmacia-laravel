<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('nombre_comercial', 150)->nullable()->after('sinonimia_id');
            $table->string('nombre_generico', 150)->nullable()->after('nombre_comercial');
        });

        DB::table('productos')
            ->leftJoin('sinonimias', 'sinonimias.id', '=', 'productos.sinonimia_id')
            ->leftJoin(
                'denominaciones_comunes_internacionales',
                'denominaciones_comunes_internacionales.id',
                '=',
                'sinonimias.denominacion_comun_internacional_id',
            )
            ->select([
                'productos.id',
                'productos.nombre_comercial',
                'productos.nombre_generico',
                'sinonimias.nombre as sinonimia',
                'denominaciones_comunes_internacionales.nombre as nombre_generico_catalogo',
            ])
            ->orderBy('productos.id')
            ->chunkById(100, function ($productos): void {
                foreach ($productos as $producto) {
                    DB::table('productos')
                        ->where('id', $producto->id)
                        ->update([
                            'nombre_comercial' => $producto->nombre_comercial ?: $producto->sinonimia,
                            'nombre_generico' => $producto->nombre_generico ?: $producto->nombre_generico_catalogo,
                        ]);
                }
            }, 'productos.id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['nombre_comercial', 'nombre_generico']);
        });
    }
};
