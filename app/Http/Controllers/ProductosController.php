<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\DenominacionComunInternacional;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProductosController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        $productos = Producto::query()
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
            ->withQueryString();

        $sinonimias = Sinonimia::query()->with('denominacionComunInternacional')->orderBy('nombre')->get();

        return view('admin.productos.index', [
            'productos' => $productos,
            'search' => $search,
            'categorias' => Categoria::query()->orderBy('nombre')->get(),
            'sinonimias' => $sinonimias,
            'formasFarmaceuticas' => FormaFarmaceutica::query()->orderBy('etiqueta')->get(),
            'presentaciones' => Presentacion::query()->orderBy('nombre')->get(),
            'laboratorios' => Laboratorio::query()->orderBy('nombre')->get(),
            'productoAutocomplete' => $this->autocompleteOptions($sinonimias),
            'genericoAutocomplete' => $this->genericAutocompleteOptions(),
        ]);
    }

    public function imagen(int $productoId): Response|RedirectResponse
    {
        try {
            $imagen = Producto::query()->whereKey($productoId)->value('imagen');
        } catch (Throwable $e) {
            report($e);

            return self::imagenRespaldo('Producto');
        }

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

        try {
            if ($request->hasFile('imagen')) {
                $validated['imagen'] = self::imagenDataUri($request->file('imagen'), 'la imagen del producto');
                $validated['imagen_generada'] = false;
            } else {
                $validated['imagen'] = Producto::generarImagen($this->contextoImagen($validated));
                $validated['imagen_generada'] = true;
            }

            $this->limpiarCamposDeFormulario($validated);

            Producto::query()->create($validated);
        } catch (Throwable $e) {
            self::falloAlGuardarImagen($e, 'la imagen del producto');
        }

        return redirect()
            ->route('admin.productos.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $validated = $this->validateProducto($request, $producto);
        $validated['usa_receta'] = $request->boolean('usa_receta');

        try {
            if ($request->hasFile('imagen')) {
                $validated['imagen'] = self::imagenDataUri($request->file('imagen'), 'la imagen del producto');
                $validated['imagen_generada'] = false;
            } elseif ($request->boolean('regenerar_imagen') || ! $producto->imagen) {
                $validated['imagen'] = Producto::generarImagen($this->contextoImagen($validated, $producto));
                $validated['imagen_generada'] = true;
            } else {
                unset($validated['imagen'], $validated['imagen_generada']);
            }

            $this->limpiarCamposDeFormulario($validated);

            $producto->update($validated);
        } catch (Throwable $e) {
            self::falloAlGuardarImagen($e, 'la imagen del producto');
        }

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

    /**
     * @param  Collection<int, Sinonimia>  $sinonimias
     * @return array<int, array<string, mixed>>
     */
    private function autocompleteOptions($sinonimias): array
    {
        $options = [];
        $labels = [];

        foreach ($sinonimias as $sinonimia) {
            $producto = Producto::query()
                ->where('sinonimia_id', $sinonimia->id)
                ->latest('id')
                ->first();

            $labels[mb_strtolower(trim($sinonimia->nombre))] = true;
            $options[] = [
                'key' => 'sinonimia-'.$sinonimia->id,
                'label' => $sinonimia->nombre,
                'nombre_comercial' => $sinonimia->nombre,
                'nombre_generico' => $sinonimia->denominacionComunInternacional?->nombre ?? $producto?->nombre_generico,
                'sinonimia_id' => $sinonimia->id,
                'categoria_id' => $producto?->categoria_id,
                'forma_farmaceutica_id' => $producto?->forma_farmaceutica_id,
                'presentacion_id' => $producto?->presentacion_id,
                'laboratorio_id' => $producto?->laboratorio_id,
                'concentracion' => $producto?->concentracion,
                'unidad_medida' => $producto?->unidad_medida,
                'accion_terapeutica' => $producto?->accion_terapeutica,
                'extras' => $producto?->extras,
                'usa_receta' => (bool) ($producto?->usa_receta ?? false),
            ];
        }

        $productosConNombreComercial = Producto::query()
            ->with('sinonimia.denominacionComunInternacional')
            ->whereNotNull('nombre_comercial')
            ->where('nombre_comercial', '<>', '')
            ->latest('id')
            ->get()
            ->unique(fn (Producto $producto): string => mb_strtolower(trim((string) $producto->nombre_comercial)));

        foreach ($productosConNombreComercial as $producto) {
            $label = trim((string) $producto->nombre_comercial);
            $key = mb_strtolower($label);
            if ($label === '' || isset($labels[$key])) {
                continue;
            }

            $labels[$key] = true;
            $options[] = [
                'key' => 'producto-'.$producto->id,
                'label' => $label,
                'nombre_comercial' => $label,
                'nombre_generico' => $producto->sinonimia?->denominacionComunInternacional?->nombre ?: $producto->nombre_generico,
                'sinonimia_id' => $producto->sinonimia_id,
                'categoria_id' => $producto->categoria_id,
                'forma_farmaceutica_id' => $producto->forma_farmaceutica_id,
                'presentacion_id' => $producto->presentacion_id,
                'laboratorio_id' => $producto->laboratorio_id,
                'concentracion' => $producto->concentracion,
                'unidad_medida' => $producto->unidad_medida,
                'accion_terapeutica' => $producto->accion_terapeutica,
                'extras' => $producto->extras,
                'usa_receta' => (bool) $producto->usa_receta,
            ];
        }

        usort($options, fn (array $a, array $b): int => strcasecmp((string) $a['label'], (string) $b['label']));

        return array_values($options);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function genericAutocompleteOptions(): array
    {
        $options = [];

        $productos = Producto::query()
            ->with('sinonimia.denominacionComunInternacional')
            ->where(function ($query): void {
                $query->whereNotNull('nombre_generico')
                    ->where('nombre_generico', '<>', '')
                    ->orWhereNotNull('sinonimia_id');
            })
            ->latest('id')
            ->get();

        foreach ($productos as $producto) {
            $label = trim((string) ($producto->sinonimia?->denominacionComunInternacional?->nombre ?: $producto->nombre_generico));
            if ($label === '') {
                continue;
            }

            $key = mb_strtolower($label);
            if (isset($options[$key])) {
                continue;
            }

            $options[$key] = [
                'label' => $label,
                'nombre_comercial' => $producto->nombre_comercial ?: $producto->sinonimia?->nombre,
                'nombre_generico' => $label,
                'sinonimia_id' => $producto->sinonimia_id,
                'categoria_id' => $producto->categoria_id,
                'forma_farmaceutica_id' => $producto->forma_farmaceutica_id,
                'presentacion_id' => $producto->presentacion_id,
                'laboratorio_id' => $producto->laboratorio_id,
                'concentracion' => $producto->concentracion,
                'unidad_medida' => $producto->unidad_medida,
                'accion_terapeutica' => $producto->accion_terapeutica,
                'extras' => $producto->extras,
                'usa_receta' => (bool) $producto->usa_receta,
            ];
        }

        foreach (DenominacionComunInternacional::query()->orderBy('nombre')->pluck('nombre') as $nombre) {
            $label = trim($nombre);
            if ($label === '') {
                continue;
            }

            $key = mb_strtolower($label);
            $options[$key] ??= [
                'label' => $label,
                'nombre_comercial' => null,
                'nombre_generico' => $label,
                'sinonimia_id' => null,
                'categoria_id' => null,
                'forma_farmaceutica_id' => null,
                'presentacion_id' => null,
                'laboratorio_id' => null,
                'concentracion' => null,
                'unidad_medida' => null,
                'accion_terapeutica' => null,
                'extras' => null,
                'usa_receta' => false,
            ];
        }

        $genericos = array_values($options);
        usort($genericos, fn (array $a, array $b): int => strcasecmp((string) $a['label'], (string) $b['label']));

        return $genericos;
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
