<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('forma_farmaceuticas') && ! Schema::hasTable('formas_farmaceuticas')) {
            Schema::rename('forma_farmaceuticas', 'formas_farmaceuticas');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('formas_farmaceuticas') && ! Schema::hasTable('forma_farmaceuticas')) {
            Schema::rename('formas_farmaceuticas', 'forma_farmaceuticas');
        }
    }
};
