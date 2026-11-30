<?php

namespace App\Http\Controllers;

use App\Models\InspeccionTecnica;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class InspeccionTecnicaController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.inspecciones-tecnicas.index', [
            'inspecciones' => InspeccionTecnica::query()
                ->with('producto')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where('inspector', 'like', '%'.$search.'%')
                        ->orWhere('resultado', 'like', '%'.$search.'%')
                        ->orWhereHas('producto', function ($query) use ($search): void {
                            $query->where('codigo_producto', 'like', '%'.$search.'%')
                                ->orWhere('nombre_comercial', 'like', '%'.$search.'%');
                        });
                })
                ->latest('fecha')
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'productos' => Producto::query()
                ->orderBy('codigo_producto')
                ->get(['id', 'codigo_producto', 'nombre_comercial']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateInspeccion($request);
        $this->limpiarCamposDeFormulario($validated);

        try {
            DB::transaction(function () use ($validated): void {
                $inspeccion = InspeccionTecnica::query()->create($validated);
                $this->regenerarImagenSiCorresponde($inspeccion->producto()->firstOrFail());
            });
        } catch (Throwable $e) {
            self::falloAlGuardarImagen($e, 'la imagen del producto');
        }

        return redirect()
            ->route('admin.inspecciones_tecnicas.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Inspección técnica registrada correctamente.');
    }

    public function update(Request $request, InspeccionTecnica $inspeccion): RedirectResponse
    {
        $validated = $this->validateInspeccion($request);
        $this->limpiarCamposDeFormulario($validated);

        try {
            DB::transaction(function () use ($inspeccion, $validated): void {
                $productoAnterior = $inspeccion->producto()->firstOrFail();
                $inspeccion->update($validated);
                $producto = $inspeccion->producto()->firstOrFail();

                if ($producto->isNot($productoAnterior)) {
                    $this->regenerarImagenSiCorresponde($productoAnterior);
                }
                $this->regenerarImagenSiCorresponde($producto);
            });
        } catch (Throwable $e) {
            self::falloAlGuardarImagen($e, 'la imagen del producto');
        }

        return redirect()
            ->route('admin.inspecciones_tecnicas.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Inspección técnica actualizada correctamente.');
    }

    public function destroy(Request $request, InspeccionTecnica $inspeccion): RedirectResponse
    {
        try {
            DB::transaction(function () use ($inspeccion): void {
                $producto = $inspeccion->producto()->firstOrFail();
                $inspeccion->delete();

                $this->regenerarImagenSiCorresponde($producto);
            });
        } catch (Throwable $e) {
            self::falloAlGuardarImagen($e, 'la imagen del producto');
        }

        return redirect()
            ->route('admin.inspecciones_tecnicas.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Inspección técnica eliminada correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateInspeccion(Request $request): array
    {
        return $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'fecha' => ['required', 'date'],
            'inspector' => ['nullable', 'string', 'max:150'],
            'resultado' => ['required', Rule::in(array_keys(InspeccionTecnica::RESULTADOS))],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'hallazgos' => ['nullable', 'string', 'max:2000'],
            'recomendaciones' => ['nullable', 'string', 'max:2000'],
            '_inspeccion_form' => ['sometimes', 'string'],
            '_inspeccion_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ], [], [
            'producto_id' => 'producto',
            'fecha' => 'fecha de inspección',
            'resultado' => 'resultado de la inspección',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function limpiarCamposDeFormulario(array &$validated): void
    {
        unset(
            $validated['_inspeccion_form'],
            $validated['_inspeccion_id'],
            $validated['search']
        );
    }

    private function regenerarImagenSiCorresponde(Producto $producto): void
    {
        if ($producto->imagen_generada) {
            $producto->regenerarImagenGenerada();
        }
    }
}
