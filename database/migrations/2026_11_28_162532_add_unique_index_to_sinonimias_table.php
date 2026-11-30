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
        Schema::table('sinonimias', function (Blueprint $table): void {
            $table->unique(['denominacion_comun_internacional_id', 'nombre'], 'sinonimias_dci_nombre_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sinonimias', function (Blueprint $table): void {
            $table->dropUnique('sinonimias_dci_nombre_unique');
        });
    }
};
