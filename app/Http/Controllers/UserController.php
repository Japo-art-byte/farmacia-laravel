<?php

namespace App\Http\Controllers;

use App\Models\PasswordChangeRequest;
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
        $canReviewPasswordRequests = auth()->user()->hasRole(['Administrador', 'Super Admin']);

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
                ->when(! auth()->user()->hasRole('Super Admin'), function ($query): void {
                    $query->where('name', '<>', 'Super Admin');
                })
                ->orderBy('name')
                ->get(),
            'search' => $search,
            'canReviewPasswordRequests' => $canReviewPasswordRequests,
            'pendingPasswordRequests' => $canReviewPasswordRequests
                ? PasswordChangeRequest::query()
                    ->with('user')
                    ->where('status', PasswordChangeRequest::STATUS_PENDING)
                    ->oldest()
                    ->paginate(10, ['*'], 'requests_page')
                    ->withQueryString()
                : collect(),
        ]);
    }

    public function approvePasswordChangeRequest(PasswordChangeRequest $passwordChangeRequest): RedirectResponse
    {
        $this->authorizePasswordChangeRequestReview();

        $result = DB::transaction(function () use ($passwordChangeRequest): string {
            $request = PasswordChangeRequest::query()
                ->lockForUpdate()
                ->findOrFail($passwordChangeRequest->getKey());

            if ($request->status !== PasswordChangeRequest::STATUS_PENDING) {
                return 'already_reviewed';
            }

            if ($request->new_password_hash === null) {
                return 'missing_password';
            }

            $user = $request->user;
            $user->password = $request->new_password_hash;
            $user->save();

            $request->update([
                'status' => PasswordChangeRequest::STATUS_APPROVED,
                'new_password_hash' => null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            return 'approved';
        });

        if ($result !== 'approved') {
            $message = $result === 'already_reviewed'
                ? 'Esta solicitud ya fue atendida.'
                : 'No se encontró una nueva contraseña para aplicar. El usuario debe enviar otra solicitud.';

            return redirect()
                ->route('admin.users.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Solicitud aprobada. La nueva contraseña ya está activa.');
    }

    public function rejectPasswordChangeRequest(PasswordChangeRequest $passwordChangeRequest): RedirectResponse
    {
        $this->authorizePasswordChangeRequestReview();

        $rejected = DB::transaction(function () use ($passwordChangeRequest): bool {
            $request = PasswordChangeRequest::query()
                ->lockForUpdate()
                ->findOrFail($passwordChangeRequest->getKey());

            if ($request->status !== PasswordChangeRequest::STATUS_PENDING) {
                return false;
            }

            $request->update([
                'status' => PasswordChangeRequest::STATUS_REJECTED,
                'new_password_hash' => null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            return true;
        });

        if (! $rejected) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Esta solicitud ya fue atendida.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Solicitud rechazada.');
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

        $role = Role::query()->findOrFail((int) $validated['role_id']);
        $this->authorizeRoleAssignment($role);

        DB::transaction(function () use ($validated, $role): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->syncRoles([$role->getKey()]);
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
        $this->authorizeRoleAssignment($rolSolicitado);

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

        if ($user->hasRole('Super Admin') && ! auth()->user()->hasRole('Super Admin')) {
            return redirect()
                ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'Solo un Super Admin puede modificar otro usuario Super Admin.');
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

        if ($user->hasRole('Super Admin') && ! auth()->user()->hasRole('Super Admin')) {
            return redirect()
                ->route('admin.users.index', array_filter(['search' => $request->input('search')]))
                ->with('error', 'Solo un Super Admin puede eliminar otro usuario Super Admin.');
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

    private function authorizeRoleAssignment(Role $role): void
    {
        abort_unless($role->name !== 'Super Admin' || auth()->user()->hasRole('Super Admin'), 403);
    }

    private function authorizePasswordChangeRequestReview(): void
    {
        abort_unless(auth()->user()->hasRole(['Administrador', 'Super Admin']), 403);
    }
}
