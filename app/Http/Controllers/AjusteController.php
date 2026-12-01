<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use JsonException;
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
            ->select(['id', 'nombre', 'descripcion', 'direccion', 'telefono', 'email', 'divisa', 'web', 'updated_at'])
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
        } catch (Throwable $e) {
            report($e);

            return $this->logoRespaldo();
        }

        if (! is_string($logo) || $logo === '') {
            abort(404);
        }

        if (! str_starts_with($logo, 'data:')) {
            return $this->logoRespaldo();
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
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'");
    }

    private function logoRespaldo(): Response
    {
        return self::imagenRespaldo('Logo')
            ->header('Cache-Control', 'private, no-store, max-age=0');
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

        try {
            if ($logoSubido !== null) {
                $validated['logo'] = self::imagenDataUri($logoSubido, 'el logo');
            }

            $ajuste = Ajuste::query()->firstOrNew();
            $ajuste->fill($validated);
            $ajuste->save();
        } catch (Throwable $e) {
            self::falloAlGuardarImagen($e, 'el logo');
        }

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
}
