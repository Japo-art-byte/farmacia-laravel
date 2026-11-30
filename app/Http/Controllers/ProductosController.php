<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProductosController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.productos.index', [
            'productos' => Producto::query()
                ->select([
                    'productos.id',
                    'productos.categoria_id',
                    'productos.codigo_producto',
                    'productos.codigo_barra',
                    'productos.sinonimia_id',
                    'productos.nombre_comercial',
                    'productos.nombre_generico',
                    'productos.forma_farmaceutica_id',
                    'productos.presentacion_id',
                    'productos.concentracion',
                    'productos.accion_terapeutica',
                    'productos.extras',
                    'productos.unidad_medida',
                    'productos.usa_receta',
                    'productos.laboratorio_id',
                    'productos.imagen_credito',
                    'productos.imagen_generada',
                    DB::raw("(productos.imagen is not null and productos.imagen <> '') as tiene_imagen"),
                ])
                ->with(['categoria', 'sinonimia.denominacionComunInternacional', 'formaFarmaceutica', 'presentacion', 'laboratorio', 'ultimaInspeccionTecnica'])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('codigo_producto', 'like', '%'.$search.'%')
                            ->orWhere('codigo_barra', 'like', '%'.$search.'%')
                            ->orWhere('nombre_comercial', 'like', '%'.$search.'%')
                            ->orWhere('nombre_generico', 'like', '%'.$search.'%')
                            ->orWhereHas('sinonimia', function ($query) use ($search): void {
                                $query->where('nombre', 'like', '%'.$search.'%')
                                    ->orWhereHas('denominacionComunInternacional', function ($query) use ($search): void {
                                        $query->where('nombre', 'like', '%'.$search.'%');
                                    });
                            });
                    });
                })
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'categorias' => Categoria::query()->orderBy('nombre')->get(),
            'sinonimias' => Sinonimia::query()->with('denominacionComunInternacional')->orderBy('nombre')->get(),
            'formasFarmaceuticas' => FormaFarmaceutica::query()->orderBy('etiqueta')->get(),
            'presentaciones' => Presentacion::query()->orderBy('nombre')->get(),
            'laboratorios' => Laboratorio::query()->orderBy('nombre')->get(),
        ]);
    }

    public function imagen(int $productoId): Response|RedirectResponse
    {
        $imagen = Producto::query()->whereKey($productoId)->value('imagen');

        if (! is_string($imagen) || $imagen === '') {
            abort(404);
        }

        if (! str_starts_with($imagen, 'data:')) {
            if (str_starts_with($imagen, 'http') || str_starts_with($imagen, '/')) {
                return redirect()->to($imagen);
            }

            return redirect()->to(asset($imagen));
        }

        if (! preg_match('/^data:([a-z0-9+\/.-]+);base64,(.+)$/s', $imagen, $coincidencias)) {
            abort(404);
        }

        $mime = in_array($coincidencias[1], ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'], true)
            ? $coincidencias[1]
            : 'application/octet-stream';

        $contenido = base64_decode($coincidencias[2], true);
        if ($contenido === false) {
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
        $validated = $this->validateProducto($request);
        $validated['usa_receta'] = $request->boolean('usa_receta');

        if ($request->hasFile('imagen')) {
            $validated['imagen'] = self::imagenDesdeArchivo($request->file('imagen'));
            $validated['imagen_generada'] = false;
        } else {
            $validated['imagen'] = Producto::generarImagen($this->contextoImagen($validated));
            $validated['imagen_generada'] = true;
        }

        $this->limpiarCamposDeFormulario($validated);

        Producto::query()->create($validated);

        return redirect()
            ->route('admin.productos.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $validated = $this->validateProducto($request, $producto);
        $validated['usa_receta'] = $request->boolean('usa_receta');

        if ($request->hasFile('imagen')) {
            $validated['imagen'] = self::imagenDesdeArchivo($request->file('imagen'));
            $validated['imagen_generada'] = false;
        } elseif ($request->boolean('regenerar_imagen') || ! $producto->imagen) {
            $validated['imagen'] = Producto::generarImagen($this->contextoImagen($validated, $producto));
            $validated['imagen_generada'] = true;
        } else {
            unset($validated['imagen'], $validated['imagen_generada']);
        }

        $this->limpiarCamposDeFormulario($validated);

        $producto->update($validated);

        return redirect()
            ->route('admin.productos.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Request $request, Producto $producto): RedirectResponse
    {
        $producto->delete();

        return redirect()
            ->route('admin.productos.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Producto eliminado correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProducto(Request $request, ?Producto $producto = null): array
    {
        $codigoRule = Rule::unique('productos', 'codigo_producto');
        $barraRule = Rule::unique('productos', 'codigo_barra');

        if ($producto !== null) {
            $codigoRule->ignore($producto->getKey());
            $barraRule->ignore($producto->getKey());
        }

        return $request->validate([
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'codigo_producto' => ['required', 'string', 'max:50', $codigoRule],
            'codigo_barra' => ['nullable', 'string', 'max:50', $barraRule],
            'sinonimia_id' => ['nullable', 'integer', 'exists:sinonimias,id'],
            'nombre_comercial' => ['nullable', 'string', 'max:150'],
            'nombre_generico' => ['nullable', 'string', 'max:150'],
            'forma_farmaceutica_id' => ['nullable', 'integer', 'exists:formas_farmaceuticas,id'],
            'presentacion_id' => ['nullable', 'integer', 'exists:presentacions,id'],
            'concentracion' => ['nullable', 'string', 'max:100'],
            'accion_terapeutica' => ['nullable', 'string', 'max:255'],
            'extras' => ['nullable', 'string', 'max:2000'],
            'unidad_medida' => ['nullable', 'string', 'max:50'],
            'usa_receta' => ['sometimes', 'boolean'],
            'laboratorio_id' => ['nullable', 'integer', 'exists:laboratorios,id'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg', 'max:2048'],
            'imagen_credito' => ['nullable', 'string', 'max:500'],
            'regenerar_imagen' => ['sometimes', 'boolean'],
            '_producto_form' => ['sometimes', 'string'],
            '_producto_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function limpiarCamposDeFormulario(array &$validated): void
    {
        unset(
            $validated['regenerar_imagen'],
            $validated['_producto_form'],
            $validated['_producto_id'],
            $validated['search']
        );
    }

    private static function imagenDesdeArchivo(UploadedFile $archivo): string
    {
        $contenido = $archivo->getContent();

        if ($contenido === '') {
            throw new RuntimeException('No se pudo leer la imagen subida.');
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

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string>
     */
    private function contextoImagen(array $validated, ?Producto $producto = null): array
    {
        $sinonimiaId = $validated['sinonimia_id'] ?? $producto?->sinonimia_id;
        $formaId = $validated['forma_farmaceutica_id'] ?? $producto?->forma_farmaceutica_id;
        $presentacionId = $validated['presentacion_id'] ?? $producto?->presentacion_id;

        $laboratorioId = $validated['laboratorio_id'] ?? $producto?->laboratorio_id;
        $sinonimia = $sinonimiaId ? Sinonimia::with('denominacionComunInternacional')->find($sinonimiaId) : null;
        $forma = $formaId ? FormaFarmaceutica::find($formaId) : null;
        $presentacion = $presentacionId ? Presentacion::find($presentacionId) : null;
        $laboratorio = $laboratorioId ? Laboratorio::find($laboratorioId) : null;

        $comercial = $validated['nombre_comercial'] ?? ($producto?->nombre_comercial ?? '');
        $generico = $validated['nombre_generico'] ?? ($producto?->nombre_generico ?? '');
        $concentracion = trim(($validated['concentracion'] ?? ($producto?->concentracion ?? '')).' '.($validated['unidad_medida'] ?? ($producto?->unidad_medida ?? '')));

        return [
            'codigo' => (string) ($validated['codigo_producto'] ?? ''),
            'comercial' => (string) ($comercial ?: ($sinonimia?->nombre ?? '')),
            'denominacion' => (string) ($sinonimia?->denominacionComunInternacional?->nombre ?: $generico),
            'forma' => (string) ($forma?->etiqueta ?? ''),
            'presentacion' => (string) ($presentacion?->nombre ?? ''),
            'concentracion' => $concentracion,
            'extras' => (string) ($validated['extras'] ?? ($producto?->extras ?? '')),
            'inspeccion' => (string) ($producto?->ultimaInspeccionTecnica?->resumen() ?? ''),
            'laboratorio' => (string) ($laboratorio?->nombre ?? ''),
        ];
    }
}
