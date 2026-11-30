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
            $table->dropColumn('inspeccion_tecnica');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->text('inspeccion_tecnica')->nullable()->after('extras');
        });

        DB::table('productos')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($productos): void {
                foreach ($productos as $producto) {
                    $inspeccion = DB::table('inspecciones_tecnicas')
                        ->where('producto_id', $producto->id)
                        ->orderByDesc('fecha')
                        ->orderByDesc('id')
                        ->first();

                    if ($inspeccion === null) {
                        continue;
                    }

                    $detalles = array_filter([
                        $inspeccion->descripcion,
                        $inspeccion->hallazgos,
                        $inspeccion->recomendaciones,
                    ], fn ($detalle): bool => filled($detalle));

                    $etiquetas = [
                        'aprobado' => 'Aprobado',
                        'observado' => 'Observado',
                        'rechazado' => 'Rechazado',
                    ];

                    DB::table('productos')
                        ->where('id', $producto->id)
                        ->update([
                            'inspeccion_tecnica' => ($etiquetas[$inspeccion->resultado] ?? $inspeccion->resultado)
                                .': '.(trim(implode(' · ', $detalles)) ?: 'Sin observaciones registradas'),
                        ]);
                }
            });
    }
};
