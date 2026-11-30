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
        if (! Schema::hasTable('ajustes') || ! Schema::hasColumn('ajustes', 'logo')) {
            return;
        }

        $svg = <<<'SVG'
        <svg xmlns="http://www.w3.org/2000/svg" width="240" height="80" viewBox="0 0 240 80">
          <rect width="240" height="80" rx="12" fill="#0f766e"/>
          <path d="M100 20h40v16h16v24h-16v16h-40V60H84V36h16z" fill="#ffffff"/>
          <text x="20" y="72" font-family="Arial, sans-serif" font-size="12" fill="#ccfbf1">Farmacia Central</text>
        </svg>
        SVG;

        DB::table('ajustes')
            ->where(function ($query): void {
                $query->whereNull('logo')
                    ->orWhere('logo', '=', '')
                    ->orWhere('logo', 'not like', 'data:%')
                    ->orWhereRaw('length(logo) > 20000');
            })
            ->update(['logo' => 'data:image/svg+xml;base64,'.base64_encode($svg)]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ajustes', function (Blueprint $table): void {
            //
        });
    }
};
