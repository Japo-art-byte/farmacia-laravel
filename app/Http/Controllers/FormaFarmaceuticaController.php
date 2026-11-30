<?php

namespace App\Http\Controllers;

use App\Models\FormaFarmaceutica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormaFarmaceuticaController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.formas-farmaceuticas.index', [
            'formasFarmaceuticas' => FormaFarmaceutica::query()
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where('etiqueta', 'like', '%'.$search.'%');
                })
                ->orderBy('etiqueta')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:100', Rule::unique('formas_farmaceuticas', 'codigo')],
            'etiqueta' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'codigo' => 'código',
            'etiqueta' => 'etiqueta',
            'descripcion' => 'descripción',
        ]);

        FormaFarmaceutica::query()->create($validated);

        return redirect()
            ->route('admin.formas_farmaceuticas.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Forma farmacéutica creada correctamente.');
    }

    public function update(Request $request, FormaFarmaceutica $formaFarmaceutica): RedirectResponse
    {
        $validated = $request->validate([
            'codigo' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('formas_farmaceuticas', 'codigo')->ignore($formaFarmaceutica->getKey()),
            ],
            'etiqueta' => ['required', 'string', 'max:150'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ], [], [
            'codigo' => 'código',
            'etiqueta' => 'etiqueta',
            'descripcion' => 'descripción',
        ]);

        $formaFarmaceutica->update($validated);

        return redirect()
            ->route('admin.formas_farmaceuticas.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Forma farmacéutica actualizada correctamente.');
    }

    public function destroy(Request $request, FormaFarmaceutica $formaFarmaceutica): RedirectResponse
    {
        if ($formaFarmaceutica->productos()->exists()) {
            return redirect()
                ->route('admin.formas_farmaceuticas.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una forma farmacéutica que está asignada a productos.');
        }

        $formaFarmaceutica->delete();

        return redirect()
            ->route('admin.formas_farmaceuticas.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Forma farmacéutica eliminada correctamente.');
    }
}
