<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.users.index', [
            'users' => User::query()
                ->with('roles')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
                })
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists(config('permission.table_names.roles'), 'id')
                    ->where('guard_name', 'web'),
            ],
        ], [], [
            'name' => 'nombre completo',
            'role_id' => 'rol',
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->syncRoles([(int) $validated['role_id']]);
        });

        return redirect()
            ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists(config('permission.table_names.roles'), 'id')
                    ->where('guard_name', 'web'),
            ],
        ], [], [
            'name' => 'nombre completo',
            'role_id' => 'rol',
        ]);

        $rolSolicitado = Role::query()->findOrFail((int) $validated['role_id']);

        if ($user->is(auth()->user()) && ! $user->hasRole($rolSolicitado)) {
            return redirect()
                ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No puedes cambiar tu propio rol.');
        }

        if ($user->hasRole('Super Admin') && $rolSolicitado->name !== 'Super Admin' && ! auth()->user()->hasRole('Super Admin')) {
            return redirect()
                ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'Solo un Super Admin puede cambiar el rol de otro Super Admin.');
        }

        DB::transaction(function () use ($user, $validated): void {
            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            $user->update($attributes);
            $user->syncRoles([(int) $validated['role_id']]);
        });

        return redirect()
            ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return redirect()
                ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        if ($user->empleados()->exists()) {
            return redirect()
                ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'No se puede eliminar un usuario asignado a uno o más empleados.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
