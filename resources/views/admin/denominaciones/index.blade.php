@extends('layouts.admin')

@section('title', 'Denominaciones')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0"><i class="bi bi-globe2 me-2" aria-hidden="true"></i>Denominaciones</h3>
            @can('denominaciones.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createDenominacionModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nueva denominación
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Nombres internacionales y sus sinonimias</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.denominaciones.index') }}" class="mb-3">
                            <label for="denominacion-search" class="form-label">Buscar denominación o sinonimia</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="denominacion-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Ej. Paracetamol"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar denominaciones">
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.denominaciones.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 8%;">#</th>
                                        <th scope="col">Denominación internacional</th>
                                        <th scope="col">Sinonimias relacionadas</th>
                                        <th scope="col" class="text-center" style="width: 22%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($denominaciones as $denominacion)
                                        <tr>
                                            <td>{{ $denominaciones->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="fw-semibold text-break">{{ $denominacion->nombre }}</td>
                                            <td>
                                                @if ($denominacion->sinonimias->isNotEmpty())
                                                    <span class="badge bg-info-subtle text-info-emphasis mb-1">
                                                        {{ $denominacion->sinonimias_count }} relacionadas
                                                    </span>
                                                    <div class="text-break small">
                                                        {{ $denominacion->sinonimias->pluck('nombre')->implode(', ') }}
                                                    </div>
                                                @else
                                                    <span class="text-muted">Sin sinonimias registradas</span>
                                                @endif
                                            </td>
                                            <td class="text-center text-nowrap">
                                                @canany(['sinonimias.ver', 'sinonimias.crear', 'sinonimias.editar', 'sinonimias.eliminar'])
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-primary me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#sinonimiasModal-{{ $denominacion->id }}"
                                                        aria-label="Gestionar sinonimias de {{ $denominacion->nombre }}">
                                                        <i class="bi bi-list-ul" aria-hidden="true"></i>
                                                    </button>
                                                @endcanany
                                                @can('denominaciones.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editDenominacionModal-{{ $denominacion->id }}"
                                                        aria-label="Editar denominación {{ $denominacion->nombre }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('denominaciones.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteDenominacionModal-{{ $denominacion->id }}"
                                                        aria-label="Eliminar denominación {{ $denominacion->nombre }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                No hay denominaciones registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $denominaciones->firstItem() ?? 0 }} a {{ $denominaciones->lastItem() ?? 0 }} de {{ $denominaciones->total() }} denominaciones
                            </p>
                            {{ $denominaciones->onEachSide(1)->links('admin.denominaciones.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createDenominacionModal" tabindex="-1" aria-labelledby="createDenominacionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.denominaciones.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_denominacion_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createDenominacionModalLabel">Crear denominación</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_denominacion_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        <label for="create-denominacion-nombre" class="form-label">Nombre internacional</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-globe2" aria-hidden="true"></i>
                            </span>
                            <input
                                id="create-denominacion-nombre"
                                type="text"
                                name="nombre"
                                class="form-control @if (old('_denominacion_form') === 'create' && $errors->has('nombre')) is-invalid @endif"
                                value="{{ old('_denominacion_form') === 'create' ? old('nombre') : '' }}"
                                maxlength="255"
                                required>
                        </div>
                        @if (old('_denominacion_form') === 'create')
                            @error('nombre')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear denominación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($denominaciones as $denominacion)
        @php
            $isEditingThisDenominacion = old('_denominacion_form') === 'edit'
                && (string) old('_denominacion_id') === (string) $denominacion->id;
        @endphp

        <div
            class="modal fade"
            id="editDenominacionModal-{{ $denominacion->id }}"
            tabindex="-1"
            aria-labelledby="editDenominacionModalLabel-{{ $denominacion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.denominaciones.update', $denominacion) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_denominacion_form" value="edit">
                        <input type="hidden" name="_denominacion_id" value="{{ $denominacion->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editDenominacionModalLabel-{{ $denominacion->id }}">Editar denominación</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisDenominacion && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <label for="edit-denominacion-nombre-{{ $denominacion->id }}" class="form-label">Nombre internacional</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-globe2" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="edit-denominacion-nombre-{{ $denominacion->id }}"
                                    type="text"
                                    name="nombre"
                                    class="form-control @if ($isEditingThisDenominacion && $errors->has('nombre')) is-invalid @endif"
                                    value="{{ $isEditingThisDenominacion ? old('nombre') : $denominacion->nombre }}"
                                    maxlength="255"
                                    required>
                            </div>
                            @if ($isEditingThisDenominacion)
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

        @php
            $formularioSinonimiaCrear = 'create-'.$denominacion->id;
            $errorSinonimiaCrear = old('_sinonimia_form') === $formularioSinonimiaCrear;
        @endphp

        <div
            class="modal fade"
            id="sinonimiasModal-{{ $denominacion->id }}"
            tabindex="-1"
            aria-labelledby="sinonimiasModalLabel-{{ $denominacion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="sinonimiasModalLabel-{{ $denominacion->id }}">
                            Sinonimias de {{ $denominacion->nombre }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errorSinonimiaCrear && $errors->any())
                            <div class="alert alert-danger" role="alert">Revisa los datos de la sinonimia.</div>
                        @endif

                        @can('sinonimias.crear')
                            <form method="POST" action="{{ route('admin.denominaciones.sinonimias.store', $denominacion) }}">
                                @csrf
                                <input type="hidden" name="search" value="{{ $search }}">
                                <input type="hidden" name="_sinonimia_form" value="{{ $formularioSinonimiaCrear }}">
                                <input type="hidden" name="_sinonimia_denominacion_id" value="{{ $denominacion->id }}">
                                <label for="create-sinonimia-{{ $denominacion->id }}" class="form-label">Nueva sinonimia</label>
                                <div class="input-group">
                                    <input
                                        id="create-sinonimia-{{ $denominacion->id }}"
                                        type="text"
                                        name="nombre"
                                        class="form-control @if ($errorSinonimiaCrear && $errors->has('nombre')) is-invalid @endif"
                                        value="{{ $errorSinonimiaCrear ? old('nombre') : '' }}"
                                        maxlength="255"
                                        required>
                                    <button type="submit" class="btn btn-primary">Agregar</button>
                                </div>
                                @if ($errorSinonimiaCrear)
                                    @error('nombre')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </form>
                        @endcan

                        <hr>

                        @forelse ($denominacion->sinonimias as $sinonimia)
                            @php
                                $formularioSinonimiaEditar = 'edit-'.$sinonimia->id;
                                $errorSinonimiaEditar = old('_sinonimia_form') === $formularioSinonimiaEditar;
                            @endphp
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2 mb-2">
                                @can('sinonimias.editar')
                                    <form method="POST" action="{{ route('admin.denominaciones.sinonimias.update', [$denominacion, $sinonimia]) }}" class="flex-grow-1">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <input type="hidden" name="_sinonimia_form" value="{{ $formularioSinonimiaEditar }}">
                                        <input type="hidden" name="_sinonimia_denominacion_id" value="{{ $denominacion->id }}">
                                        <div class="input-group">
                                            <input
                                                type="text"
                                                name="nombre"
                                                class="form-control @if ($errorSinonimiaEditar && $errors->has('nombre')) is-invalid @endif"
                                                value="{{ $errorSinonimiaEditar ? old('nombre') : $sinonimia->nombre }}"
                                                maxlength="255"
                                                aria-label="Editar sinonimia {{ $sinonimia->nombre }}"
                                                required>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Guardar</button>
                                        </div>
                                        @if ($errorSinonimiaEditar)
                                            @error('nombre')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        @endif
                                    </form>
                                @else
                                    <div class="flex-grow-1">{{ $sinonimia->nombre }}</div>
                                @endcan
                                @can('sinonimias.eliminar')
                                    <form method="POST" action="{{ route('admin.denominaciones.sinonimias.destroy', [$denominacion, $sinonimia]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <input type="hidden" name="_sinonimia_denominacion_id" value="{{ $denominacion->id }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Eliminar sinonimia {{ $sinonimia->nombre }}">
                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        @empty
                            <p class="text-muted mb-0">Sin sinonimias registradas.</p>
                        @endforelse
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="modal fade"
            id="deleteDenominacionModal-{{ $denominacion->id }}"
            tabindex="-1"
            aria-labelledby="deleteDenominacionModalLabel-{{ $denominacion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.denominaciones.destroy', $denominacion) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteDenominacionModalLabel-{{ $denominacion->id }}">Eliminar denominación</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar la denominación <strong>{{ $denominacion->nombre }}</strong>?
                            @if ($denominacion->sinonimias_count > 0)
                                <div class="alert alert-warning mt-2 mb-0" role="alert">
                                    Tiene {{ $denominacion->sinonimias_count }} sinonimias asociadas, por lo que no se puede eliminar.
                                </div>
                            @endif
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
            $modalToOpen = old('_denominacion_form') === 'edit'
                ? 'editDenominacionModal-'.old('_denominacion_id')
                : 'createDenominacionModal';

            if (old('_sinonimia_denominacion_id')) {
                $modalToOpen = 'sinonimiasModal-'.old('_sinonimia_denominacion_id');
            }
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
