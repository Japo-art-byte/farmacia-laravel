<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SucursalController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.sucursales.index', [
            'sucursales' => Sucursal::query()
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('nombre', 'like', '%'.$search.'%')
                            ->orWhere('direccion', 'like', '%'.$search.'%')
                            ->orWhere('telefono', 'like', '%'.$search.'%');
                    });
                })
                ->orderBy('nombre')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['required', 'string'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'estado' => ['required', 'boolean'],
        ], [], [
            'nombre' => 'nombre de sucursal',
            'direccion' => 'dirección',
            'telefono' => 'teléfono',
            'estado' => 'estado',
        ]);

        Sucursal::create($validated);

        return redirect()
            ->route('admin.sucursales.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sucursal creada correctamente.');
    }

    public function update(Request $request, Sucursal $sucursal): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['required', 'string'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'estado' => ['required', 'boolean'],
        ], [], [
            'nombre' => 'nombre de sucursal',
            'direccion' => 'dirección',
            'telefono' => 'teléfono',
            'estado' => 'estado',
        ]);

        $sucursal->update($validated);

        return redirect()
            ->route('admin.sucursales.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sucursal actualizada correctamente.');
    }

    public function destroy(Request $request, Sucursal $sucursal): RedirectResponse
    {
        if ($sucursal->empleados()->exists()) {
            return redirect()
                ->route('admin.sucursales.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una sucursal que tiene empleados asignados.');
        }

        $sucursal->delete();

        return redirect()
            ->route('admin.sucursales.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sucursal eliminada correctamente.');
    }
}
