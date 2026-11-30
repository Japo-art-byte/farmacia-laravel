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
        Schema::create('empleados', function (Blueprint $table) {
            $table->increments('id');
            $table->foreignId('usuario_id')->constrained('users');
            $table->unsignedInteger('sucursal_id');
            $table->foreign('sucursal_id')->references('id')->on('sucursales');
            $table->string('nombres');
            $table->string('apellidos');
            $table->enum('tipo_doc', ['CI', 'DNI', 'RUC', 'PASAPORTE', 'OTRO']);
            $table->string('numero_doc', 50)->unique();
            $table->string('telefono', 50)->nullable();
            $table->text('direccion');
            $table->string('profesion', 150);
            $table->date('fecha_nacimiento');
            $table->enum('genero', ['M', 'F']);
            $table->string('avatar')->nullable();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
