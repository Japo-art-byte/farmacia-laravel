<?php

namespace App\Http\Controllers;

use App\Models\DenominacionComunInternacional;
use App\Models\Sinonimia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DenominacionController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.denominaciones.index', [
            'denominaciones' => DenominacionComunInternacional::query()
                ->withCount('sinonimias')
                ->with(['sinonimias' => fn ($query) => $query->orderBy('nombre')])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where('nombre', 'like', '%'.$search.'%')
                        ->orWhereHas('sinonimias', function ($query) use ($search): void {
                            $query->where('nombre', 'like', '%'.$search.'%');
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
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('denominaciones_comunes_internacionales', 'nombre'),
            ],
        ], [], [
            'nombre' => 'nombre internacional',
        ]);

        DenominacionComunInternacional::query()->create($validated);

        return redirect()
            ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Denominación creada correctamente.');
    }

    public function update(Request $request, DenominacionComunInternacional $denominacion): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('denominaciones_comunes_internacionales', 'nombre')->ignore($denominacion->getKey()),
            ],
        ], [], [
            'nombre' => 'nombre internacional',
        ]);

        $denominacion->update($validated);

        return redirect()
            ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Denominación actualizada correctamente.');
    }

    public function destroy(Request $request, DenominacionComunInternacional $denominacion): RedirectResponse
    {
        if ($denominacion->sinonimias()->exists()) {
            return redirect()
                ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una denominación que tiene sinonimias asociadas.');
        }

        $denominacion->delete();

        return redirect()
            ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Denominación eliminada correctamente.');
    }

    public function storeSinonimia(Request $request, DenominacionComunInternacional $denominacion): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sinonimias', 'nombre')
                    ->where(fn ($query) => $query->where('denominacion_comun_internacional_id', $denominacion->getKey())),
            ],
        ], [], [
            'nombre' => 'sinonimia',
        ]);

        $denominacion->sinonimias()->create($validated);

        return redirect()
            ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sinonimia creada correctamente.');
    }

    public function updateSinonimia(
        Request $request,
        DenominacionComunInternacional $denominacion,
        Sinonimia $sinonimia,
    ): RedirectResponse {
        $this->asegurarSinonimiaPerteneceADenominacion($denominacion, $sinonimia);

        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sinonimias', 'nombre')
                    ->where(fn ($query) => $query->where('denominacion_comun_internacional_id', $denominacion->getKey()))
                    ->ignore($sinonimia->getKey()),
            ],
        ], [], [
            'nombre' => 'sinonimia',
        ]);

        $sinonimia->update($validated);

        return redirect()
            ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sinonimia actualizada correctamente.');
    }

    public function destroySinonimia(
        Request $request,
        DenominacionComunInternacional $denominacion,
        Sinonimia $sinonimia,
    ): RedirectResponse {
        $this->asegurarSinonimiaPerteneceADenominacion($denominacion, $sinonimia);

        if ($sinonimia->productos()->exists()) {
            return redirect()
                ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar una sinonimia que tiene productos asociados.');
        }

        $sinonimia->delete();

        return redirect()
            ->route('admin.denominaciones.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Sinonimia eliminada correctamente.');
    }

    private function asegurarSinonimiaPerteneceADenominacion(
        DenominacionComunInternacional $denominacion,
        Sinonimia $sinonimia,
    ): void {
        abort_unless((int) $sinonimia->denominacion_comun_internacional_id === (int) $denominacion->getKey(), 404);
    }
}
