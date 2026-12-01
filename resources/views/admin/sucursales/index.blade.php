@extends('layouts.admin')

@section('title', 'Sucursales')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0">Sucursales</h3>
            @can('sucursales.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSucursalModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nueva sucursal
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de sucursales registradas</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.sucursales.index') }}" class="mb-3">
                            <label for="sucursal-search" class="form-label">Buscar por nombre, dirección o teléfono</label>
                            <div class="input-group">
                                <input
                                    id="sucursal-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe nombre, dirección o teléfono"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar sucursales">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.sucursales.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        @if ($search !== '')
                            <div class="alert alert-info py-2 mb-3" role="status" aria-live="polite">
                                <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                                Se encontraron
                                <strong>{{ $sucursales->total() }}</strong>
                                {{ $sucursales->total() === 1 ? 'resultado' : 'resultados' }}
                                para <strong>“{{ $search }}”</strong>.
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 7%;">#</th>
                                        <th scope="col">Nombre</th>
                                        <th scope="col">Dirección</th>
                                        <th scope="col">Teléfono</th>
                                        <th scope="col" class="text-center">Estado</th>
                                        <th scope="col" class="text-center" style="width: 14%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($sucursales as $sucursal)
                                        <tr>
                                            <td>{{ $sucursales->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">{{ $sucursal->nombre }}</td>
                                            <td class="text-break">{{ $sucursal->direccion }}</td>
                                            <td class="text-break">{{ $sucursal->telefono ?: '—' }}</td>
                                            <td class="text-center">
                                                @if ($sucursal->estado)
                                                    <span class="badge bg-success">Activa</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactiva</span>
                                                @endif
                                            </td>
                                            <td class="text-center text-nowrap">
                                                @can('sucursales.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editSucursalModal-{{ $sucursal->id }}"
                                                        aria-label="Editar sucursal {{ $sucursal->nombre }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('sucursales.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteSucursalModal-{{ $sucursal->id }}"
                                                        aria-label="Eliminar sucursal {{ $sucursal->nombre }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No hay sucursales registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $sucursales->firstItem() ?? 0 }} a {{ $sucursales->lastItem() ?? 0 }} de {{ $sucursales->total() }} sucursales
                            </p>
                            {{ $sucursales->onEachSide(1)->links('admin.sucursales.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createSucursalModal" tabindex="-1" aria-labelledby="createSucursalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.sucursales.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_sucursal_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createSucursalModalLabel">Crear sucursal</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_sucursal_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        <div class="mb-3">
                            <label for="create-sucursal-name" class="form-label">Nombre</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-shop" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="create-sucursal-name"
                                    type="text"
                                    name="nombre"
                                    class="form-control @if (old('_sucursal_form') === 'create' && $errors->has('nombre')) is-invalid @endif"
                                    value="{{ old('_sucursal_form') === 'create' ? old('nombre') : '' }}"
                                    maxlength="150"
                                    required>
                            </div>
                            @if (old('_sucursal_form') === 'create')
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <div class="mb-3">
                            <label for="create-sucursal-address" class="form-label">Dirección</label>
                            <div class="input-group">
                                <span class="input-group-text align-items-start pt-2">
                                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                </span>
                                <textarea
                                    id="create-sucursal-address"
                                    name="direccion"
                                    class="form-control @if (old('_sucursal_form') === 'create' && $errors->has('direccion')) is-invalid @endif"
                                    rows="3"
                                    required>{{ old('_sucursal_form') === 'create' ? old('direccion') : '' }}</textarea>
                            </div>
                            @if (old('_sucursal_form') === 'create')
                                @error('direccion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="create-sucursal-phone" class="form-label">Teléfono</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-telephone" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="create-sucursal-phone"
                                        type="tel"
                                        name="telefono"
                                        class="form-control @if (old('_sucursal_form') === 'create' && $errors->has('telefono')) is-invalid @endif"
                                        value="{{ old('_sucursal_form') === 'create' ? old('telefono') : '' }}"
                                        maxlength="50">
                                </div>
                                @if (old('_sucursal_form') === 'create')
                                    @error('telefono')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="create-sucursal-state" class="form-label">Estado</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-toggle-on" aria-hidden="true"></i>
                                    </span>
                                    <select
                                        id="create-sucursal-state"
                                        name="estado"
                                        class="form-select @if (old('_sucursal_form') === 'create' && $errors->has('estado')) is-invalid @endif"
                                        required>
                                        <option value="1" @selected(old('_sucursal_form') !== 'create' || old('estado', '1') === '1')>Activa</option>
                                        <option value="0" @selected(old('_sucursal_form') === 'create' && old('estado') === '0')>Inactiva</option>
                                    </select>
                                </div>
                                @if (old('_sucursal_form') === 'create')
                                    @error('estado')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear sucursal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($sucursales as $sucursal)
        @php
            $isEditingThisSucursal = old('_sucursal_form') === 'edit' && (string) old('_sucursal_id') === (string) $sucursal->id;
        @endphp

        <div
            class="modal fade"
            id="editSucursalModal-{{ $sucursal->id }}"
            tabindex="-1"
            aria-labelledby="editSucursalModalLabel-{{ $sucursal->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.sucursales.update', $sucursal) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_sucursal_form" value="edit">
                        <input type="hidden" name="_sucursal_id" value="{{ $sucursal->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editSucursalModalLabel-{{ $sucursal->id }}">Editar sucursal</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisSucursal && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <div class="mb-3">
                                <label for="edit-sucursal-name-{{ $sucursal->id }}" class="form-label">Nombre</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-shop" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="edit-sucursal-name-{{ $sucursal->id }}"
                                        type="text"
                                        name="nombre"
                                        class="form-control @if ($isEditingThisSucursal && $errors->has('nombre')) is-invalid @endif"
                                        value="{{ $isEditingThisSucursal ? old('nombre') : $sucursal->nombre }}"
                                        maxlength="150"
                                        required>
                                </div>
                                @if ($isEditingThisSucursal)
                                    @error('nombre')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="mb-3">
                                <label for="edit-sucursal-address-{{ $sucursal->id }}" class="form-label">Dirección</label>
                                <div class="input-group">
                                    <span class="input-group-text align-items-start pt-2">
                                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                    </span>
                                    <textarea
                                        id="edit-sucursal-address-{{ $sucursal->id }}"
                                        name="direccion"
                                        class="form-control @if ($isEditingThisSucursal && $errors->has('direccion')) is-invalid @endif"
                                        rows="3"
                                        required>{{ $isEditingThisSucursal ? old('direccion') : $sucursal->direccion }}</textarea>
                                </div>
                                @if ($isEditingThisSucursal)
                                    @error('direccion')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit-sucursal-phone-{{ $sucursal->id }}" class="form-label">Teléfono</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-telephone" aria-hidden="true"></i>
                                        </span>
                                        <input
                                            id="edit-sucursal-phone-{{ $sucursal->id }}"
                                            type="tel"
                                            name="telefono"
                                            class="form-control @if ($isEditingThisSucursal && $errors->has('telefono')) is-invalid @endif"
                                            value="{{ $isEditingThisSucursal ? old('telefono') : $sucursal->telefono }}"
                                            maxlength="50">
                                    </div>
                                    @if ($isEditingThisSucursal)
                                        @error('telefono')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit-sucursal-state-{{ $sucursal->id }}" class="form-label">Estado</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-toggle-on" aria-hidden="true"></i>
                                        </span>
                                        <select
                                            id="edit-sucursal-state-{{ $sucursal->id }}"
                                            name="estado"
                                            class="form-select @if ($isEditingThisSucursal && $errors->has('estado')) is-invalid @endif"
                                            required>
                                            <option value="1" @selected($isEditingThisSucursal ? old('estado', (string) (int) $sucursal->estado) === '1' : $sucursal->estado)>Activa</option>
                                            <option value="0" @selected($isEditingThisSucursal ? old('estado') === '0' : ! $sucursal->estado)>Inactiva</option>
                                        </select>
                                    </div>
                                    @if ($isEditingThisSucursal)
                                        @error('estado')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>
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

        <div
            class="modal fade"
            id="deleteSucursalModal-{{ $sucursal->id }}"
            tabindex="-1"
            aria-labelledby="deleteSucursalModalLabel-{{ $sucursal->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.sucursales.destroy', $sucursal) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteSucursalModalLabel-{{ $sucursal->id }}">Eliminar sucursal</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar la sucursal <strong>{{ $sucursal->nombre }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar sucursal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if ($errors->any() && old('_sucursal_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createSucursalModal')).show();
            });
        </script>
    @elseif ($errors->any() && old('_sucursal_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const sucursalId = {{ Illuminate\Support\Js::from(old('_sucursal_id')) }};
                const modal = document.getElementById(`editSucursalModal-${sucursalId}`);

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
