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
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn('presentacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->string('presentacion', 150)->nullable()->after('presentacion_id');
        });

        DB::table('productos')
            ->select(['id', 'presentacion_id'])
            ->whereNotNull('presentacion_id')
            ->orderBy('id')
            ->chunkById(100, function ($productos): void {
                foreach ($productos as $producto) {
                    $nombre = DB::table('presentacions')
                        ->where('id', $producto->presentacion_id)
                        ->value('nombre');

                    if ($nombre !== null) {
                        DB::table('productos')
                            ->where('id', $producto->id)
                            ->update(['presentacion' => $nombre]);
                    }
                }
            });
    }
};
