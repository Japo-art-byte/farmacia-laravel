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
        $existingColumns = Schema::getColumnListing('ajustes');

        Schema::table('ajustes', function (Blueprint $table) use ($existingColumns) {
            if (! in_array('nombre', $existingColumns, true)) {
                $table->string('nombre');
            }

            if (! in_array('descripcion', $existingColumns, true)) {
                $table->string('descripcion')->nullable();
            }

            if (! in_array('direccion', $existingColumns, true)) {
                $table->string('direccion');
            }

            if (! in_array('telefono', $existingColumns, true)) {
                $table->string('telefono');
            }

            if (! in_array('email', $existingColumns, true)) {
                $table->string('email');
            }

            if (! in_array('divisa', $existingColumns, true)) {
                $table->string('divisa');
            }

            if (! in_array('logo', $existingColumns, true)) {
                $table->string('logo')->nullable();
            }

            if (! in_array('web', $existingColumns, true)) {
                $table->string('web')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ajustes', function (Blueprint $table) {
            $table->dropColumn([
                'nombre',
                'descripcion',
                'direccion',
                'telefono',
                'email',
                'divisa',
                'logo',
                'web',
            ]);
        });
    }
};
