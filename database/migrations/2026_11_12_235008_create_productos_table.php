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
        Schema::create('productos', function (Blueprint $table) {
            $table->increments('id');

            $table->unsignedInteger('categoria_id')->nullable();
            $table->foreign('categoria_id')
                ->references('id')
                ->on('categorias')
                ->restrictOnDelete();

            $table->unsignedInteger('sinonimia_id')->nullable();
            $table->foreign('sinonimia_id')
                ->references('id')
                ->on('sinonimias')
                ->restrictOnDelete();

            $table->unsignedInteger('forma_farmaceutica_id')->nullable();
            $table->foreign('forma_farmaceutica_id')
                ->references('id')
                ->on('formas_farmaceuticas')
                ->restrictOnDelete();

            $table->foreignId('presentacion_id')
                ->nullable()
                ->constrained('presentacions')
                ->restrictOnDelete();
            $table->string('presentacion', 150)->nullable();

            $table->string('codigo_producto', 50)->unique();
            $table->string('codigo_barra', 50)->nullable()->unique();

            $table->string('concentracion', 100)->nullable();
            $table->string('accion_terapeutica', 255)->nullable();
            $table->string('unidad_medida', 50)->nullable();
            $table->boolean('usa_receta')->default(false);

            $table->foreignId('laboratorio_id')
                ->nullable()
                ->constrained('laboratorios')
                ->restrictOnDelete();
            $table->string('imagen', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
