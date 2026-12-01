@extends('layouts.admin')

@section('title', 'Roles')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0">Roles</h3>
            @can('roles.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nuevo rol
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de roles registrados</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.roles.index') }}" class="mb-3">
                            <label for="role-search" class="form-label">Buscar por nombre</label>
                            <div class="input-group">
                                <input
                                    id="role-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe el nombre del rol"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar roles">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.roles.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        @if ($search !== '')
                            <div class="alert alert-info py-2 mb-3" role="status" aria-live="polite">
                                <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                                Se encontraron
                                <strong>{{ $roles->total() }}</strong>
                                {{ $roles->total() === 1 ? 'resultado' : 'resultados' }}
                                para <strong>“{{ $search }}”</strong>.
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 12%;">#</th>
                                        <th scope="col">Nombre</th>
                                        <th scope="col" class="text-center" style="width: 28%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($roles as $role)
                                        <tr>
                                            <td>{{ $roles->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">{{ $role->name }}</td>
                                            <td class="text-center text-nowrap">
                                                @if (! in_array($role->name, ['Super Admin', 'Administrador'], true) || auth()->user()->hasRole('Super Admin'))
                                                    @can('roles.editar')
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-success me-1"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editRoleModal-{{ $role->id }}"
                                                            aria-label="Editar rol {{ $role->name }}">
                                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                        </button>
                                                    @endcan
                                                    @can('roles.eliminar')
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#deleteRoleModal-{{ $role->id }}"
                                                            aria-label="Eliminar rol {{ $role->name }}">
                                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                        </button>
                                                    @endcan
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                No hay roles registrados todavía.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">Mostrando {{ $roles->firstItem() ?? 0 }} a {{ $roles->lastItem() ?? 0 }} de {{ $roles->total() }} roles</p>
                            {{ $roles->onEachSide(1)->links('admin.roles.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @can('roles.crear')
    <div class="modal fade" id="createRoleModal" tabindex="-1" aria-labelledby="createRoleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.roles.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_role_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createRoleModalLabel">Crear rol</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_role_form') === 'create')
                            <div class="alert alert-danger" role="alert">
                                Revisa los datos del formulario.
                            </div>
                        @endif
                        <div class="mb-3">
                            <label for="create-role-name" class="form-label">Nombre del rol</label>
                            <input
                                id="create-role-name"
                                type="text"
                                name="name"
                                class="form-control @if (old('_role_form') === 'create' && $errors->has('name')) is-invalid @endif"
                                value="{{ old('_role_form') === 'create' ? old('name') : '' }}"
                                maxlength="255"
                                required>
                            @if (old('_role_form') === 'create')
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <fieldset>
                            <legend class="form-label">Permisos</legend>
                            @php
                                $createPermissionIds = old('_role_form') === 'create' && is_array(old('permissions'))
                                    ? old('permissions')
                                    : [];
                            @endphp
                            @forelse ($permissions as $permission)
                                <div class="form-check">
                                    <input
                                        id="create-permission-{{ $permission->id }}"
                                        class="form-check-input"
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission->id }}"
                                        @checked(in_array($permission->id, $createPermissionIds))>
                                    <label class="form-check-label" for="create-permission-{{ $permission->id }}">
                                        {{ $permission->name }}
                                    </label>
                                </div>
                            @empty
                                <p class="text-muted mb-0">No hay permisos registrados para asignar.</p>
                            @endforelse
                            @if (old('_role_form') === 'create')
                                @error('permissions')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                                @error('permissions.*')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            @endif
                        </fieldset>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear rol</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan

    @foreach ($roles as $role)
        @php
            $isEditingThisRole = old('_role_form') === 'edit' && (string) old('_role_id') === (string) $role->id;
            $selectedPermissionIds = $isEditingThisRole && is_array(old('permissions'))
                ? old('permissions')
                : $role->permissions->modelKeys();
        @endphp

        @if (! in_array($role->name, ['Super Admin', 'Administrador'], true) || auth()->user()->hasRole('Super Admin'))
        @can('roles.editar')
        <div
            class="modal fade"
            id="editRoleModal-{{ $role->id }}"
            tabindex="-1"
            aria-labelledby="editRoleModalLabel-{{ $role->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_role_form" value="edit">
                        <input type="hidden" name="_role_id" value="{{ $role->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editRoleModalLabel-{{ $role->id }}">Editar rol</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisRole && $errors->any())
                                <div class="alert alert-danger" role="alert">
                                    Revisa los datos del formulario.
                                </div>
                            @endif
                            <div class="mb-3">
                                <label for="edit-role-name-{{ $role->id }}" class="form-label">Nombre del rol</label>
                                <input
                                    id="edit-role-name-{{ $role->id }}"
                                    type="text"
                                    name="name"
                                    class="form-control @if ($isEditingThisRole && $errors->has('name')) is-invalid @endif"
                                    value="{{ $isEditingThisRole ? old('name') : $role->name }}"
                                    maxlength="255"
                                    required>
                                @if ($isEditingThisRole)
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <fieldset>
                                <legend class="form-label">Permisos</legend>
                                @forelse ($permissions as $permission)
                                    <div class="form-check">
                                        <input
                                            id="edit-permission-{{ $role->id }}-{{ $permission->id }}"
                                            class="form-check-input"
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->id }}"
                                            @checked(in_array($permission->id, $selectedPermissionIds))>
                                        <label
                                            class="form-check-label"
                                            for="edit-permission-{{ $role->id }}-{{ $permission->id }}">
                                            {{ $permission->name }}
                                        </label>
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">No hay permisos registrados para asignar.</p>
                                @endforelse
                                @if ($isEditingThisRole)
                                    @error('permissions')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                    @error('permissions.*')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                @endif
                            </fieldset>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan

        @can('roles.eliminar')
        <div
            class="modal fade"
            id="deleteRoleModal-{{ $role->id }}"
            tabindex="-1"
            aria-labelledby="deleteRoleModalLabel-{{ $role->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteRoleModalLabel-{{ $role->id }}">Eliminar rol</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar el rol <strong>{{ $role->name }}</strong>?
                            @if ($role->users_count > 0)
                                <p class="text-danger mt-2 mb-0">
                                    Este rol está asignado a {{ $role->users_count }} usuario(s) y no se puede eliminar.
                                </p>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger" @disabled($role->users_count > 0)>
                                Eliminar rol
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan
        @endif
    @endforeach

    @if ($errors->any() && old('_role_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createRoleModal')).show();
            });
        </script>
    @elseif ($errors->any() && old('_role_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const roleId = {{ Illuminate\Support\Js::from(old('_role_id')) }};
                const modal = document.getElementById(`editRoleModal-${roleId}`);

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
