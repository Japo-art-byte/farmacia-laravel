<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('denominaciones_comunes_internacionales')) {
            Schema::create('denominaciones_comunes_internacionales', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nombre', 255)->unique();
            });
        }

        if (! Schema::hasTable('sinonimias')) {
            Schema::create('sinonimias', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('denominacion_comun_internacional_id');
                $table->string('nombre', 255);

                $table->foreign('denominacion_comun_internacional_id')
                    ->references('id')
                    ->on('denominaciones_comunes_internacionales')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sinonimias');
        Schema::dropIfExists('denominaciones_comunes_internacionales');
    }
};
