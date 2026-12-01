@extends('layouts.admin')

@section('title', 'Presentaciones')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0">Presentaciones</h3>
            @can('presentaciones.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPresentacionModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nueva presentación
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de presentaciones</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.presentaciones.index') }}" class="mb-3">
                            <label for="presentacion-search" class="form-label">Buscar presentación</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="presentacion-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe el nombre de la presentación"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar presentaciones">
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.presentaciones.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 10%;">#</th>
                                        <th scope="col">Nombre</th>
                                        <th scope="col" class="text-center" style="width: 22%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($presentaciones as $presentacion)
                                        <tr>
                                            <td>{{ $presentaciones->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">{{ $presentacion->nombre }}</td>
                                            <td class="text-center text-nowrap">
                                                @can('presentaciones.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editPresentacionModal-{{ $presentacion->id }}"
                                                        aria-label="Editar presentación {{ $presentacion->nombre }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('presentaciones.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deletePresentacionModal-{{ $presentacion->id }}"
                                                        aria-label="Eliminar presentación {{ $presentacion->nombre }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                No hay presentaciones registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $presentaciones->firstItem() ?? 0 }} a {{ $presentaciones->lastItem() ?? 0 }} de {{ $presentaciones->total() }} presentaciones
                            </p>
                            {{ $presentaciones->onEachSide(1)->links('admin.presentaciones.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createPresentacionModal" tabindex="-1" aria-labelledby="createPresentacionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.presentaciones.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_presentacion_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createPresentacionModalLabel">Crear presentación</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_presentacion_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        <label for="create-presentacion-name" class="form-label">Nombre</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-box2" aria-hidden="true"></i>
                            </span>
                            <input
                                id="create-presentacion-name"
                                type="text"
                                name="nombre"
                                class="form-control @if (old('_presentacion_form') === 'create' && $errors->has('nombre')) is-invalid @endif"
                                value="{{ old('_presentacion_form') === 'create' ? old('nombre') : '' }}"
                                maxlength="150"
                                required>
                        </div>
                        @if (old('_presentacion_form') === 'create')
                            @error('nombre')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear presentación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($presentaciones as $presentacion)
        @php
            $isEditingThisPresentacion = old('_presentacion_form') === 'edit'
                && (string) old('_presentacion_id') === (string) $presentacion->id;
        @endphp

        <div
            class="modal fade"
            id="editPresentacionModal-{{ $presentacion->id }}"
            tabindex="-1"
            aria-labelledby="editPresentacionModalLabel-{{ $presentacion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.presentaciones.update', $presentacion) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_presentacion_form" value="edit">
                        <input type="hidden" name="_presentacion_id" value="{{ $presentacion->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editPresentacionModalLabel-{{ $presentacion->id }}">Editar presentación</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisPresentacion && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <label for="edit-presentacion-name-{{ $presentacion->id }}" class="form-label">Nombre</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-box2" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="edit-presentacion-name-{{ $presentacion->id }}"
                                    type="text"
                                    name="nombre"
                                    class="form-control @if ($isEditingThisPresentacion && $errors->has('nombre')) is-invalid @endif"
                                    value="{{ $isEditingThisPresentacion ? old('nombre') : $presentacion->nombre }}"
                                    maxlength="150"
                                    required>
                            </div>
                            @if ($isEditingThisPresentacion)
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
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
            id="deletePresentacionModal-{{ $presentacion->id }}"
            tabindex="-1"
            aria-labelledby="deletePresentacionModalLabel-{{ $presentacion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.presentaciones.destroy', $presentacion) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deletePresentacionModalLabel-{{ $presentacion->id }}">Eliminar presentación</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar la presentación <strong>{{ $presentacion->nombre }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if ($errors->any())
        @php
            $modalToOpen = old('_presentacion_form') === 'edit'
                ? 'editPresentacionModal-'.old('_presentacion_id')
                : 'createPresentacionModal';
        @endphp
        <script>
            window.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById(@js($modalToOpen));
                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endif
@endsection
