<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use JsonException;
use RuntimeException;
use Throwable;

class AjusteController extends Controller
{
    /**
     * @var array<string, array{symbol: string, name: string}>
     */
    private const DIVISAS_RESPALDO = [
        'USD' => ['symbol' => '$', 'name' => 'US Dollar'],
        'EUR' => ['symbol' => '€', 'name' => 'Euro'],
        'MXN' => ['symbol' => 'Mex$', 'name' => 'Mexican Peso'],
        'PEN' => ['symbol' => 'S/', 'name' => 'Peruvian Sol'],
    ];

    public function index(Request $request): View
    {
        $ajuste = Ajuste::query()
            ->select(['id', 'nombre', 'descripcion', 'direccion', 'telefono', 'email', 'divisa', 'web'])
            ->first();

        $tieneLogo = $ajuste !== null && Ajuste::query()
            ->whereKey($ajuste->getKey())
            ->whereNotNull('logo')
            ->where('logo', '!=', '')
            ->exists();

        $ajuste?->setAttribute('tiene_logo', $tieneLogo);

        return view('admin.ajustes.index', [
            'ajuste' => $ajuste,
            'divisas' => $this->divisas(),
            'limpiarFormulario' => $request->session()->get('ajuste_guardado', false),
            'logoExiste' => $tieneLogo,
        ]);
    }

    public function logo(): Response
    {
        try {
            $logo = Ajuste::query()->value('logo');
        } catch (Throwable) {
            return self::imagenRespaldo('Logo');
        }

        if (! is_string($logo) || $logo === '') {
            abort(404);
        }

        if (! str_starts_with($logo, 'data:')) {
            return self::imagenRespaldo('Logo');
        }

        if (! preg_match('/^data:([a-z0-9+\/.-]+);base64,(.+)$/s', $logo, $coincidencias)) {
            abort(404);
        }

        $mime = in_array($coincidencias[1], ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'], true)
            ? $coincidencias[1]
            : 'application/octet-stream';

        $contenido = base64_decode($coincidencias[2], true);
        if ($contenido === false || $contenido === '') {
            abort(404);
        }

        return response($contenido, 200)
            ->header('Content-Type', $mime)
            ->header('Cache-Control', 'public, max-age=60')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'");
    }

    public function store(Request $request): RedirectResponse
    {
        $divisas = $this->divisas();

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'divisa' => ['required', 'string', Rule::in(array_keys($divisas))],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg', 'max:2048'],
            'web' => ['nullable', 'string', 'max:255'],
        ]);

        $logoSubido = $request->file('logo');

        if ($logoSubido !== null) {
            $validated['logo'] = self::logoDesdeArchivo($logoSubido);
        }

        $ajuste = Ajuste::query()->firstOrNew();
        $ajuste->fill($validated);
        $ajuste->save();

        return redirect()
            ->route('admin.ajustes.index')
            ->with('success', 'Ajustes guardados correctamente.')
            ->with('ajuste_guardado', true);
    }

    /**
     * @return array<string, array{symbol: string, name: string}>
     */
    private function divisas(): array
    {
        $path = public_path('assets/divisas.json');

        if (! is_file($path)) {
            return self::DIVISAS_RESPALDO;
        }

        $contenido = file_get_contents($path);

        if ($contenido === false) {
            return self::DIVISAS_RESPALDO;
        }

        try {
            $divisas = json_decode($contenido, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::DIVISAS_RESPALDO;
        }

        if (! is_array($divisas) || $divisas === []) {
            return self::DIVISAS_RESPALDO;
        }

        return $divisas;
    }

    private static function logoDesdeArchivo(UploadedFile $archivo): string
    {
        $contenido = $archivo->getContent();

        if ($contenido === '') {
            throw new RuntimeException('No se pudo leer el logo subido.');
        }

        $contenido = self::optimizarJpeg($contenido) ?: $contenido;

        return 'data:image/jpeg;base64,'.base64_encode($contenido);
    }

    private static function optimizarJpeg(string $contenido): ?string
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
