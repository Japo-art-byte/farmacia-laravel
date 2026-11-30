<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller as BaseController;
use RuntimeException;
use Throwable;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public const CODIGO_ERROR_IMAGEN = 9001;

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

    protected static function imagenDataUri(UploadedFile $archivo, string $etiqueta): string
    {
        $contenido = $archivo->getContent();

        if ($contenido === '') {
            throw new RuntimeException("No se pudo guardar {$etiqueta}.", self::CODIGO_ERROR_IMAGEN);
        }

        $contenido = self::optimizarJpeg($contenido) ?: $contenido;

        return 'data:image/jpeg;base64,'.base64_encode($contenido);
    }

    protected static function falloAlGuardarImagen(Throwable $e, string $etiqueta): never
    {
        throw new RuntimeException("No se pudo guardar {$etiqueta}.", self::CODIGO_ERROR_IMAGEN, $e);
    }

    protected static function optimizarJpeg(string $contenido): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg') || ! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $origen = @imagecreatefromstring($contenido);
        if ($origen === false) {
            return null;
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $factor = min(1, 1200 / max($ancho, $alto));

        if ($factor < 1) {
            $nuevoAncho = max(1, (int) round($ancho * $factor));
            $nuevoAlto = max(1, (int) round($alto * $factor));
            $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
            imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
            imagedestroy($origen);
            $origen = $destino;
        }

        ob_start();
        imagejpeg($origen, null, 82);
        $resultado = ob_get_clean();
        imagedestroy($origen);

        return is_string($resultado) && $resultado !== '' ? $resultado : null;
    }
}
