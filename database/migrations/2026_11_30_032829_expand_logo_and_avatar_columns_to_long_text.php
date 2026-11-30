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
        Schema::table('ajustes', function (Blueprint $table): void {
            $table->longText('logo')->nullable()->change();
        });

        Schema::table('empleados', function (Blueprint $table): void {
            $table->longText('avatar')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Restaura el esquema anterior, pero las imágenes incrustadas no caben
     * en las columnas originales, por lo que esta reversión puede perder datos.
     */
    public function down(): void
    {
        Schema::table('ajustes', function (Blueprint $table): void {
            $table->string('logo', 255)->nullable()->change();
        });

        Schema::table('empleados', function (Blueprint $table): void {
            $table->string('avatar', 255)->nullable()->change();
        });
    }
};
