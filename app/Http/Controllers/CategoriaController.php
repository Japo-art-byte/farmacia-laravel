<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.categorias.index', [
            'categorias' => Categoria::query()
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
            'nombre' => ['required', 'string', 'max:150', Rule::unique('categorias', 'nombre')],
        ], [], [
            'nombre' => 'nombre de categoría',
        ]);

        Categoria::query()->create($validated);

        return redirect()
            ->route('admin.categorias.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:150',
                Rule::unique('categorias', 'nombre')->ignore($categoria->getKey()),
            ],
        ], [], [
            'nombre' => 'nombre de categoría',
        ]);

        $categoria->update($validated);

        return redirect()
            ->route('admin.categorias.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(Request $request, Categoria $categoria): RedirectResponse
    {
        if ($categoria->productos()->exists()) {
            return redirect()
                ->route('admin.categorias.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una categoría que está asignada a productos.');
        }

        $categoria->delete();

        return redirect()
            ->route('admin.categorias.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Categoría eliminada correctamente.');
    }
}
