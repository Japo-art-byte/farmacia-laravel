<?php

namespace App\Http\Controllers;

use App\Models\DenominacionComunInternacional;
use App\Models\Sinonimia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SinonimiaController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.sinonimias.index', [
            'sinonimias' => Sinonimia::query()
                ->with('denominacionComunInternacional')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where('nombre', 'like', '%'.$search.'%')
                        ->orWhereHas('denominacionComunInternacional', function ($query) use ($search): void {
                            $query->where('nombre', 'like', '%'.$search.'%');
                        });
                })
                ->orderBy('nombre')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'denominaciones' => DenominacionComunInternacional::query()->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'denominacion_comun_internacional_id' => [
                'required',
                'integer',
                Rule::exists('denominaciones_comunes_internacionales', 'id'),
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sinonimias', 'nombre')
                    ->where(fn ($query) => $query->where('denominacion_comun_internacional_id', $request->integer('denominacion_comun_internacional_id'))),
            ],
        ], [], [
            'denominacion_comun_internacional_id' => 'denominación común internacional',
            'nombre' => 'sinonimia',
        ]);

        Sinonimia::query()->create($validated);

        return redirect()
            ->route('admin.sinonimias.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sinonimia creada correctamente.');
    }

    public function update(Request $request, Sinonimia $sinonimia): RedirectResponse
    {
        $validated = $request->validate([
            'denominacion_comun_internacional_id' => [
                'required',
                'integer',
                Rule::exists('denominaciones_comunes_internacionales', 'id'),
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sinonimias', 'nombre')
                    ->where(fn ($query) => $query->where('denominacion_comun_internacional_id', $request->integer('denominacion_comun_internacional_id')))
                    ->ignore($sinonimia->getKey()),
            ],
        ], [], [
            'denominacion_comun_internacional_id' => 'denominación común internacional',
            'nombre' => 'sinonimia',
        ]);

        $sinonimia->update($validated);

        return redirect()
            ->route('admin.sinonimias.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sinonimia actualizada correctamente.');
    }

    public function destroy(Request $request, Sinonimia $sinonimia): RedirectResponse
    {
        if ($sinonimia->productos()->exists()) {
            return redirect()
                ->route('admin.sinonimias.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una sinonimia que tiene productos asociados.');
        }

        $sinonimia->delete();

        return redirect()
            ->route('admin.sinonimias.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sinonimia eliminada correctamente.');
    }
}
