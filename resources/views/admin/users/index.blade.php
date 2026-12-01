@extends('layouts.admin')

@section('title', 'Usuarios')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0">Usuarios</h3>
            @can('usuarios.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="bi bi-person-plus-fill me-1" aria-hidden="true"></i>Nuevo usuario
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            @if ($canReviewPasswordRequests)
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h4 class="card-title mb-1">Solicitudes de recuperación de contraseña</h4>
                                <p class="text-muted mb-0">Aprueba para activar la nueva contraseña propuesta o rechaza la solicitud.</p>
                            </div>
                            <span class="badge bg-warning text-dark">
                                {{ $pendingPasswordRequests->total() }} pendientes
                            </span>
                        </div>
                        <div class="card-body">
                            @if ($pendingPasswordRequests->isEmpty())
                                <p class="text-muted text-center mb-0 py-3">No hay solicitudes pendientes.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-striped align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Usuario</th>
                                                <th scope="col">Última solicitud</th>
                                                <th scope="col" class="text-center">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($pendingPasswordRequests as $passwordChangeRequest)
                                                <tr>
                                                    <td>
                                                        <strong class="d-block text-break">{{ $passwordChangeRequest->user->name }}</strong>
                                                        <span class="text-muted text-break">{{ $passwordChangeRequest->user->email }}</span>
                                                    </td>
                                                    <td>{{ $passwordChangeRequest->updated_at->format('d/m/Y H:i') }}</td>
                                                    <td class="text-center text-nowrap">
                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.users.password_requests.approve', $passwordChangeRequest) }}"
                                                            class="d-inline">
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-success me-1"
                                                                aria-label="Aprobar solicitud de {{ $passwordChangeRequest->user->name }}">
                                                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Aprobar
                                                            </button>
                                                        </form>
                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.users.password_requests.reject', $passwordChangeRequest) }}"
                                                            class="d-inline">
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-danger"
                                                                aria-label="Rechazar solicitud de {{ $passwordChangeRequest->user->name }}">
                                                                <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Rechazar
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-center mt-3">
                                    {{ $pendingPasswordRequests->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de usuarios registrados</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-3">
                            <label for="user-search" class="form-label">Buscar por nombre o correo electrónico</label>
                            <div class="input-group">
                                <input
                                    id="user-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe el nombre o correo del usuario"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar usuarios">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.users.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        @if ($search !== '')
                            <div class="alert alert-info py-2 mb-3" role="status" aria-live="polite">
                                <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                                Se encontraron
                                <strong>{{ $users->total() }}</strong>
                                {{ $users->total() === 1 ? 'resultado' : 'resultados' }}
                                para <strong>“{{ $search }}”</strong>.
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 8%;">#</th>
                                        <th scope="col">Nombre</th>
                                        <th scope="col">Correo electrónico</th>
                                        <th scope="col">Rol</th>
                                        <th scope="col" class="text-center" style="width: 16%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($users as $user)
                                        <tr>
                                            <td>{{ $users->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">{{ $user->name }}</td>
                                            <td class="text-break">{{ $user->email }}</td>
                                            <td>
                                                @forelse ($user->roles as $role)
                                                    <span class="badge bg-primary me-1">{{ $role->name }}</span>
                                                @empty
                                                    <span class="text-muted">Sin rol</span>
                                                @endforelse
                                            </td>
                                            <td class="text-center text-nowrap">
                                                @can('usuarios.editar')
                                                    @if (! $user->hasRole('Super Admin') || auth()->user()->hasRole('Super Admin'))
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-success me-1"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editUserModal-{{ $user->id }}"
                                                            aria-label="Editar usuario {{ $user->name }}">
                                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                        </button>
                                                    @endif
                                                @endcan
                                                @can('usuarios.eliminar')
                                                    @if (! $user->is(auth()->user()) && (! $user->hasRole('Super Admin') || auth()->user()->hasRole('Super Admin')))
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#deleteUserModal-{{ $user->id }}"
                                                            aria-label="Eliminar usuario {{ $user->name }}">
                                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                        </button>
                                                    @endif
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                No hay usuarios registrados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $users->firstItem() ?? 0 }} a {{ $users->lastItem() ?? 0 }} de {{ $users->total() }} usuarios
                            </p>
                            {{ $users->onEachSide(1)->links('admin.users.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @can('usuarios.crear')
    <div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.users.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_user_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createUserModalLabel">Crear usuario</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_user_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        <div class="mb-3">
                            <label for="create-user-name" class="form-label">Nombre completo</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-person" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="create-user-name"
                                    type="text"
                                    name="name"
                                    class="form-control @if (old('_user_form') === 'create' && $errors->has('name')) is-invalid @endif"
                                    value="{{ old('_user_form') === 'create' ? old('name') : '' }}"
                                    maxlength="255"
                                    required>
                            </div>
                            @if (old('_user_form') === 'create')
                                @error('name')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <div class="mb-3">
                            <label for="create-user-email" class="form-label">Correo electrónico</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-envelope" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="create-user-email"
                                    type="email"
                                    name="email"
                                    class="form-control @if (old('_user_form') === 'create' && $errors->has('email')) is-invalid @endif"
                                    value="{{ old('_user_form') === 'create' ? old('email') : '' }}"
                                    maxlength="255"
                                    required>
                            </div>
                            @if (old('_user_form') === 'create')
                                @error('email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <div class="mb-3">
                            <label for="create-user-password" class="form-label">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="create-user-password"
                                    type="password"
                                    name="password"
                                    class="form-control @if (old('_user_form') === 'create' && $errors->has('password')) is-invalid @endif"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required>
                            </div>
                            @if (old('_user_form') === 'create')
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <div class="mb-3">
                            <label for="create-user-password-confirmation" class="form-label">Confirmar contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="create-user-password-confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    class="form-control"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="create-user-role" class="form-label">Rol</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                </span>
                                <select
                                    id="create-user-role"
                                    name="role_id"
                                    class="form-select @if (old('_user_form') === 'create' && $errors->has('role_id')) is-invalid @endif"
                                    required>
                                    <option value="">Selecciona un rol</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected(old('_user_form') === 'create' && (string) old('role_id') === (string) $role->id)>
                                            {{ $role->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @if (old('_user_form') === 'create')
                                @error('role_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                            @if ($roles->isEmpty())
                                <div class="form-text text-danger">Crea un rol antes de registrar usuarios.</div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" @disabled($roles->isEmpty())>Crear usuario</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan

    @foreach ($users as $user)
        @php
            $isEditingThisUser = old('_user_form') === 'edit' && (string) old('_user_id') === (string) $user->id;
            $selectedRoleId = $isEditingThisUser
                ? old('role_id')
                : $user->roles->first()?->id;
        @endphp

        @can('usuarios.editar')
        @if (! $user->hasRole('Super Admin') || auth()->user()->hasRole('Super Admin'))
        <div
            class="modal fade"
            id="editUserModal-{{ $user->id }}"
            tabindex="-1"
            aria-labelledby="editUserModalLabel-{{ $user->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_user_form" value="edit">
                        <input type="hidden" name="_user_id" value="{{ $user->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editUserModalLabel-{{ $user->id }}">Editar usuario</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisUser && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <div class="mb-3">
                                <label for="edit-user-name-{{ $user->id }}" class="form-label">Nombre completo</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-person" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="edit-user-name-{{ $user->id }}"
                                        type="text"
                                        name="name"
                                        class="form-control @if ($isEditingThisUser && $errors->has('name')) is-invalid @endif"
                                        value="{{ $isEditingThisUser ? old('name') : $user->name }}"
                                        maxlength="255"
                                        required>
                                </div>
                                @if ($isEditingThisUser)
                                    @error('name')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="mb-3">
                                <label for="edit-user-email-{{ $user->id }}" class="form-label">Correo electrónico</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-envelope" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="edit-user-email-{{ $user->id }}"
                                        type="email"
                                        name="email"
                                        class="form-control @if ($isEditingThisUser && $errors->has('email')) is-invalid @endif"
                                        value="{{ $isEditingThisUser ? old('email') : $user->email }}"
                                        maxlength="255"
                                        required>
                                </div>
                                @if ($isEditingThisUser)
                                    @error('email')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="mb-3">
                                <label for="edit-user-password-{{ $user->id }}" class="form-label">Nueva contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="edit-user-password-{{ $user->id }}"
                                        type="password"
                                        name="password"
                                        class="form-control @if ($isEditingThisUser && $errors->has('password')) is-invalid @endif"
                                        minlength="8"
                                        autocomplete="new-password"
                                        aria-describedby="edit-user-password-help-{{ $user->id }}">
                                </div>
                                <div id="edit-user-password-help-{{ $user->id }}" class="form-text">
                                    Déjala en blanco para conservar la contraseña actual.
                                </div>
                                @if ($isEditingThisUser)
                                    @error('password')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="mb-3">
                                <label for="edit-user-password-confirmation-{{ $user->id }}" class="form-label">Confirmar nueva contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="edit-user-password-confirmation-{{ $user->id }}"
                                        type="password"
                                        name="password_confirmation"
                                        class="form-control"
                                        minlength="8"
                                        autocomplete="new-password">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="edit-user-role-{{ $user->id }}" class="form-label">Rol</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                                    </span>
                                    <select
                                        id="edit-user-role-{{ $user->id }}"
                                        name="role_id"
                                        class="form-select @if ($isEditingThisUser && $errors->has('role_id')) is-invalid @endif"
                                        required>
                                        <option value="">Selecciona un rol</option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" @selected((string) $selectedRoleId === (string) $role->id)>
                                                {{ $role->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @if ($isEditingThisUser)
                                    @error('role_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
        @endcan

        @can('usuarios.eliminar')
        @if (! $user->is(auth()->user()) && (! $user->hasRole('Super Admin') || auth()->user()->hasRole('Super Admin')))
        <div
            class="modal fade"
            id="deleteUserModal-{{ $user->id }}"
            tabindex="-1"
            aria-labelledby="deleteUserModalLabel-{{ $user->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteUserModalLabel-{{ $user->id }}">Eliminar usuario</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar al usuario <strong>{{ $user->name }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar usuario</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
        @endcan
    @endforeach

    @if ($errors->any() && old('_user_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createUserModal')).show();
            });
        </script>
    @elseif ($errors->any() && old('_user_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const userId = {{ Illuminate\Support\Js::from(old('_user_id')) }};
                const modal = document.getElementById(`editUserModal-${userId}`);

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
