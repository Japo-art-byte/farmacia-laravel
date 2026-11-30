<?php

namespace App\Http\Controllers;

use App\Models\Presentacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PresentacionController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.presentaciones.index', [
            'presentaciones' => Presentacion::query()
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where('nombre', 'like', '%'.$search.'%');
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
            'nombre' => ['required', 'string', 'max:150', Rule::unique('presentacions', 'nombre')],
        ], [], [
            'nombre' => 'nombre de presentación',
        ]);

        Presentacion::query()->create($validated);

        return redirect()
            ->route('admin.presentaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Presentación creada correctamente.');
    }

    public function update(Request $request, Presentacion $presentacion): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:150',
                Rule::unique('presentacions', 'nombre')->ignore($presentacion->getKey()),
            ],
        ], [], [
            'nombre' => 'nombre de presentación',
        ]);

        $presentacion->update($validated);

        return redirect()
            ->route('admin.presentaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Presentación actualizada correctamente.');
    }

    public function destroy(Request $request, Presentacion $presentacion): RedirectResponse
    {
        if ($presentacion->productos()->exists()) {
            return redirect()
                ->route('admin.presentaciones.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una presentación que está asignada a productos.');
        }

        $presentacion->delete();

        return redirect()
            ->route('admin.presentaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Presentación eliminada correctamente.');
    }
}
