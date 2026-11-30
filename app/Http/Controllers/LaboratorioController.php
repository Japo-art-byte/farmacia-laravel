<?php

namespace App\Http\Controllers;

use App\Models\Laboratorio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaboratorioController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.laboratorio.index', [
            'laboratorios' => Laboratorio::query()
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
            'nombre' => ['required', 'string', 'max:150', Rule::unique('laboratorios', 'nombre')],
        ], [], [
            'nombre' => 'nombre de laboratorio',
        ]);

        Laboratorio::query()->create($validated);

        return redirect()
            ->route('admin.laboratorio.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Laboratorio creado correctamente.');
    }

    public function update(Request $request, Laboratorio $laboratorio): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:150',
                Rule::unique('laboratorios', 'nombre')->ignore($laboratorio->getKey()),
            ],
        ], [], [
            'nombre' => 'nombre de laboratorio',
        ]);

        $laboratorio->update($validated);

        return redirect()
            ->route('admin.laboratorio.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Laboratorio actualizado correctamente.');
    }

    public function destroy(Request $request, Laboratorio $laboratorio): RedirectResponse
    {
        if ($laboratorio->productos()->exists()) {
            return redirect()
                ->route('admin.laboratorio.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar un laboratorio que está asignado a productos.');
        }

        $laboratorio->delete();

        return redirect()
            ->route('admin.laboratorio.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Laboratorio eliminado correctamente.');
    }
}
