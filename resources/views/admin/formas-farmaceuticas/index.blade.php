@extends('layouts.admin')

@section('title', 'Formas farmacéuticas')

@section('content')
    <div class="page-heading">
        <h3 class="mb-0">Formas farmacéuticas</h3>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de formas farmacéuticas</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.formas_farmaceuticas.index') }}" class="mb-3">
                            <label for="forma-farmaceutica-search" class="form-label">Buscar forma farmacéutica</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="forma-farmaceutica-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe el nombre de la forma farmacéutica"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar formas farmacéuticas">
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.formas_farmaceuticas.index') }}" class="btn btn-light-secondary">Limpiar</a>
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
                                    @forelse ($formasFarmaceuticas as $formaFarmaceutica)
                                        <tr>
                                            <td>{{ $formasFarmaceuticas->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">{{ $formaFarmaceutica->etiqueta }}</td>
                                            <td class="text-center text-nowrap">
                                                @can('formas_farmaceuticas.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editFormaFarmaceuticaModal-{{ $formaFarmaceutica->id }}"
                                                        aria-label="Editar forma farmacéutica {{ $formaFarmaceutica->etiqueta }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('formas_farmaceuticas.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteFormaFarmaceuticaModal-{{ $formaFarmaceutica->id }}"
                                                        aria-label="Eliminar forma farmacéutica {{ $formaFarmaceutica->etiqueta }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                No hay formas farmacéuticas registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $formasFarmaceuticas->firstItem() ?? 0 }} a {{ $formasFarmaceuticas->lastItem() ?? 0 }} de {{ $formasFarmaceuticas->total() }} formas farmacéuticas
                            </p>
                            {{ $formasFarmaceuticas->onEachSide(1)->links('admin.formas-farmaceuticas.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($formasFarmaceuticas as $formaFarmaceutica)
        @php
            $isEditingThisForma = old('_forma_farmaceutica_form') === 'edit'
                && (string) old('_forma_farmaceutica_id') === (string) $formaFarmaceutica->id;
        @endphp

        <div
            class="modal fade"
            id="editFormaFarmaceuticaModal-{{ $formaFarmaceutica->id }}"
            tabindex="-1"
            aria-labelledby="editFormaFarmaceuticaModalLabel-{{ $formaFarmaceutica->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.formas_farmaceuticas.update', $formaFarmaceutica) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_forma_farmaceutica_form" value="edit">
                        <input type="hidden" name="_forma_farmaceutica_id" value="{{ $formaFarmaceutica->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editFormaFarmaceuticaModalLabel-{{ $formaFarmaceutica->id }}">Editar forma farmacéutica</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisForma && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <label for="edit-forma-farmaceutica-etiqueta-{{ $formaFarmaceutica->id }}" class="form-label">Nombre</label>
                            <input
                                id="edit-forma-farmaceutica-etiqueta-{{ $formaFarmaceutica->id }}"
                                type="text"
                                name="etiqueta"
                                class="form-control @if ($isEditingThisForma && $errors->has('etiqueta')) is-invalid @endif"
                                value="{{ $isEditingThisForma ? old('etiqueta') : $formaFarmaceutica->etiqueta }}"
                                maxlength="150"
                                required>
                            @if ($isEditingThisForma)
                                @error('etiqueta')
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
            id="deleteFormaFarmaceuticaModal-{{ $formaFarmaceutica->id }}"
            tabindex="-1"
            aria-labelledby="deleteFormaFarmaceuticaModalLabel-{{ $formaFarmaceutica->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.formas_farmaceuticas.destroy', $formaFarmaceutica) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteFormaFarmaceuticaModalLabel-{{ $formaFarmaceutica->id }}">Eliminar forma farmacéutica</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar la forma farmacéutica <strong>{{ $formaFarmaceutica->etiqueta }}</strong>?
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
            $modalToOpen = 'editFormaFarmaceuticaModal-'.old('_forma_farmaceutica_id');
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
