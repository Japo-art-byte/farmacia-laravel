<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.roles.index', [
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%');
                })
                ->with(['permissions'])
                ->withCount(['users', 'permissions'])
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'permissions' => Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(config('permission.table_names.roles'), 'name')
                    ->where('guard_name', 'web'),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'integer',
                Rule::exists(config('permission.table_names.permissions'), 'id')
                    ->where('guard_name', 'web'),
            ],
        ]);

        $this->authorizeSystemRoleChanges(null, $validated['name']);

        DB::transaction(function () use ($validated): void {
            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($validated['permissions'] ?? []);
        });

        return redirect()
            ->route('admin.roles.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Rol creado correctamente.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(config('permission.table_names.roles'), 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role->getKey()),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'integer',
                Rule::exists(config('permission.table_names.permissions'), 'id')
                    ->where('guard_name', 'web'),
            ],
        ]);

        $this->authorizeSystemRoleChanges($role->name, $validated['name']);

        DB::transaction(function () use ($role, $validated): void {
            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions'] ?? []);
        });

        return redirect()
            ->route('admin.roles.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Rol actualizado correctamente.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        $this->authorizeSystemRoleChanges($role->name);

        if ($role->users()->exists()) {
            return redirect()
                ->route('admin.roles.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar un rol que está asignado a usuarios.');
        }

        $role->delete();

        return redirect()
            ->route('admin.roles.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Rol eliminado correctamente.');
    }

    private function authorizeSystemRoleChanges(?string $currentName, ?string $requestedName = null): void
    {
        if (auth()->user()->hasRole('Super Admin')) {
            return;
        }

        foreach ([$currentName, $requestedName] as $name) {
            if (in_array($name, ['Super Admin', 'Administrador'], true)) {
                abort(403);
            }
        }
    }
}
