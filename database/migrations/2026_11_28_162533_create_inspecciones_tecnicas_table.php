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
        Schema::create('inspecciones_tecnicas', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('producto_id');
            $table->foreign('producto_id')
                ->references('id')
                ->on('productos')
                ->cascadeOnDelete();
            $table->date('fecha');
            $table->string('inspector', 150)->nullable();
            $table->string('resultado', 20)->default('aprobado');
            $table->text('descripcion')->nullable();
            $table->text('hallazgos')->nullable();
            $table->text('recomendaciones')->nullable();
            $table->timestamps();

            $table->index(['producto_id', 'fecha']);
        });

        DB::table('productos')
            ->select(['id', 'inspeccion_tecnica', 'created_at'])
            ->whereNotNull('inspeccion_tecnica')
            ->where('inspeccion_tecnica', '<>', '')
            ->orderBy('id')
            ->chunkById(100, function ($productos): void {
                foreach ($productos as $producto) {
                    DB::table('inspecciones_tecnicas')->insert([
                        'producto_id' => $producto->id,
                        'fecha' => $producto->created_at ? substr((string) $producto->created_at, 0, 10) : now()->toDateString(),
                        'inspector' => 'Migración automática',
                        'resultado' => 'aprobado',
                        'descripcion' => 'Inspección migrada desde el registro del producto.',
                        'hallazgos' => $producto->inspeccion_tecnica,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspecciones_tecnicas');
    }
};
