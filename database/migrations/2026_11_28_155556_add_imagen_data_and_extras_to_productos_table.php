<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->text('extras')->nullable()->after('accion_terapeutica');
            $table->text('inspeccion_tecnica')->nullable()->after('extras');
            $table->boolean('imagen_generada')->default(false)->after('imagen');
            $table->longText('imagen')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn(['extras', 'inspeccion_tecnica', 'imagen_generada']);
            $table->string('imagen', 255)->nullable()->change();
        });
    }
};
