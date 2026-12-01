@extends('layouts.admin')

@section('title', 'Laboratorios')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0"><i class="bi bi-box-seam me-2" aria-hidden="true"></i>Laboratorios</h3>
            @can('laboratorios.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createLaboratorioModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nuevo laboratorio
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de laboratorios registrados</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.laboratorio.index') }}" class="mb-3">
                            <label for="laboratorio-search" class="form-label">Buscar por nombre</label>
                            <div class="input-group">
                                <input
                                    id="laboratorio-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe el nombre del laboratorio"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar laboratorios">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.laboratorio.index') }}" class="btn btn-light-secondary">Limpiar</a>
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
                                    @forelse ($laboratorios as $laboratorio)
                                        <tr>
                                            <td>{{ $laboratorios->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">
                                                <i class="bi bi-box-seam me-1" aria-hidden="true"></i>{{ $laboratorio->nombre }}
                                            </td>
                                            <td class="text-center text-nowrap">
                                                @can('laboratorios.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editLaboratorioModal-{{ $laboratorio->id }}"
                                                        aria-label="Editar laboratorio {{ $laboratorio->nombre }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('laboratorios.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteLaboratorioModal-{{ $laboratorio->id }}"
                                                        aria-label="Eliminar laboratorio {{ $laboratorio->nombre }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                No hay laboratorios registrados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $laboratorios->firstItem() ?? 0 }} a {{ $laboratorios->lastItem() ?? 0 }} de {{ $laboratorios->total() }} laboratorios
                            </p>
                            {{ $laboratorios->onEachSide(1)->links('admin.laboratorio.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createLaboratorioModal" tabindex="-1" aria-labelledby="createLaboratorioModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.laboratorio.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_laboratorio_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createLaboratorioModalLabel">Crear laboratorio</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_laboratorio_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        <label for="create-laboratorio-name" class="form-label">Nombre</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-box-seam" aria-hidden="true"></i>
                            </span>
                            <input
                                id="create-laboratorio-name"
                                type="text"
                                name="nombre"
                                class="form-control @if (old('_laboratorio_form') === 'create' && $errors->has('nombre')) is-invalid @endif"
                                value="{{ old('_laboratorio_form') === 'create' ? old('nombre') : '' }}"
                                maxlength="150"
                                required>
                        </div>
                        @if (old('_laboratorio_form') === 'create')
                            @error('nombre')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear laboratorio</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($laboratorios as $laboratorio)
        @php
            $isEditingThisLaboratorio = old('_laboratorio_form') === 'edit' && (string) old('_laboratorio_id') === (string) $laboratorio->id;
        @endphp

        <div
            class="modal fade"
            id="editLaboratorioModal-{{ $laboratorio->id }}"
            tabindex="-1"
            aria-labelledby="editLaboratorioModalLabel-{{ $laboratorio->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.laboratorio.update', $laboratorio) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_laboratorio_form" value="edit">
                        <input type="hidden" name="_laboratorio_id" value="{{ $laboratorio->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editLaboratorioModalLabel-{{ $laboratorio->id }}">Editar laboratorio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisLaboratorio && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <label for="edit-laboratorio-name-{{ $laboratorio->id }}" class="form-label">Nombre</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="edit-laboratorio-name-{{ $laboratorio->id }}"
                                    type="text"
                                    name="nombre"
                                    class="form-control @if ($isEditingThisLaboratorio && $errors->has('nombre')) is-invalid @endif"
                                    value="{{ $isEditingThisLaboratorio ? old('nombre') : $laboratorio->nombre }}"
                                    maxlength="150"
                                    required>
                            </div>
                            @if ($isEditingThisLaboratorio)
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
            id="deleteLaboratorioModal-{{ $laboratorio->id }}"
            tabindex="-1"
            aria-labelledby="deleteLaboratorioModalLabel-{{ $laboratorio->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.laboratorio.destroy', $laboratorio) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteLaboratorioModalLabel-{{ $laboratorio->id }}">Eliminar laboratorio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar el laboratorio <strong>{{ $laboratorio->nombre }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar laboratorio</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if ($errors->any() && old('_laboratorio_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createLaboratorioModal')).show();
            });
        </script>
    @endif

    @if ($errors->any() && old('_laboratorio_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const laboratorioId = {{ Illuminate\Support\Js::from(old('_laboratorio_id')) }};
                const modal = document.getElementById(`editLaboratorioModal-${laboratorioId}`);

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
