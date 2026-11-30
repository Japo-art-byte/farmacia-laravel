<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use Illuminate\Database\Seeder;

class AjusteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $logo = self::logoInicial();

        if (! Ajuste::query()->exists()) {
            Ajuste::query()->create([
                'nombre' => 'Farmacia Central',
                'descripcion' => 'Farmacia de confianza para el cuidado de tu salud.',
                'direccion' => 'Av. Principal 123, Centro',
                'telefono' => '5551234567',
                'email' => 'contacto@farmaciacentral.test',
                'divisa' => 'PEN',
                'logo' => $logo,
                'web' => 'https://farmaciacentral.test',
            ]);

            return;
        }

        Ajuste::query()
            ->where(function ($query): void {
                $query->whereNull('logo')
                    ->orWhere('logo', '=', '')
                    ->orWhere('logo', 'not like', 'data:%')
                    ->orWhereRaw('length(logo) > 20000');
            })
            ->update(['logo' => $logo]);
    }

    private static function logoInicial(): string
    {
        $svg = <<<'SVG'
        <svg xmlns="http://www.w3.org/2000/svg" width="240" height="80" viewBox="0 0 240 80">
          <rect width="240" height="80" rx="12" fill="#0f766e"/>
          <path d="M100 20h40v16h16v24h-16v16h-40V60H84V36h16z" fill="#ffffff"/>
          <text x="20" y="72" font-family="Arial, sans-serif" font-size="12" fill="#ccfbf1">Farmacia Central</text>
        </svg>
        SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
