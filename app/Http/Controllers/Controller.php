<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected static function imagenRespaldo(string $etiqueta): Response
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">'
            .'<rect width="160" height="160" rx="12" fill="#e2e8f0"/>'
            .'<circle cx="80" cy="60" r="28" fill="#94a3b8"/>'
            .'<path d="M32 148c4-30 24-46 48-46s44 16 48 46" fill="#94a3b8"/>'
            .'<text x="80" y="157" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" fill="#475569">'
            .e($etiqueta)
            .'</text></svg>';

        return response($svg, 200)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'public, max-age=60')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'");
    }
}
