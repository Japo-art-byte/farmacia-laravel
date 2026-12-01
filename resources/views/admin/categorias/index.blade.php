@extends('layouts.admin')

@section('title', 'Categorías')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0">Categorías</h3>
            @can('categorias.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategoriaModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nueva categoría
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de categorías registradas</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.categorias.index') }}" class="mb-3">
                            <label for="categoria-search" class="form-label">Buscar por nombre</label>
                            <div class="input-group">
                                <input
                                    id="categoria-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe el nombre de la categoría"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar categorías">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.categorias.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        @if ($search !== '')
                            <div class="alert alert-info py-2 mb-3" role="status" aria-live="polite">
                                <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                                Se encontraron
                                <strong>{{ $categorias->total() }}</strong>
                                {{ $categorias->total() === 1 ? 'resultado' : 'resultados' }}
                                para <strong>“{{ $search }}”</strong>.
                            </div>
                        @endif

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
                                    @forelse ($categorias as $categoria)
                                        <tr>
                                            <td>{{ $categorias->firstItem() + $loop->iteration - 1 }}</td>
                                            <td class="text-break">{{ $categoria->nombre }}</td>
                                            <td class="text-center text-nowrap">
                                                @can('categorias.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editCategoriaModal-{{ $categoria->id }}"
                                                        aria-label="Editar categoría {{ $categoria->nombre }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('categorias.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteCategoriaModal-{{ $categoria->id }}"
                                                        aria-label="Eliminar categoría {{ $categoria->nombre }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                No hay categorías registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $categorias->firstItem() ?? 0 }} a {{ $categorias->lastItem() ?? 0 }} de {{ $categorias->total() }} categorías
                            </p>
                            {{ $categorias->onEachSide(1)->links('admin.categorias.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createCategoriaModal" tabindex="-1" aria-labelledby="createCategoriaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.categorias.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_categoria_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createCategoriaModalLabel">Crear categoría</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any() && old('_categoria_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        <label for="create-categoria-name" class="form-label">Nombre</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-tag" aria-hidden="true"></i>
                            </span>
                            <input
                                id="create-categoria-name"
                                type="text"
                                name="nombre"
                                class="form-control @if (old('_categoria_form') === 'create' && $errors->has('nombre')) is-invalid @endif"
                                value="{{ old('_categoria_form') === 'create' ? old('nombre') : '' }}"
                                maxlength="150"
                                required>
                        </div>
                        @if (old('_categoria_form') === 'create')
                            @error('nombre')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear categoría</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($categorias as $categoria)
        @php
            $isEditingThisCategoria = old('_categoria_form') === 'edit' && (string) old('_categoria_id') === (string) $categoria->id;
        @endphp

        <div
            class="modal fade"
            id="editCategoriaModal-{{ $categoria->id }}"
            tabindex="-1"
            aria-labelledby="editCategoriaModalLabel-{{ $categoria->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.categorias.update', $categoria) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_categoria_form" value="edit">
                        <input type="hidden" name="_categoria_id" value="{{ $categoria->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editCategoriaModalLabel-{{ $categoria->id }}">Editar categoría</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisCategoria && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            <label for="edit-categoria-name-{{ $categoria->id }}" class="form-label">Nombre</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-tag" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="edit-categoria-name-{{ $categoria->id }}"
                                    type="text"
                                    name="nombre"
                                    class="form-control @if ($isEditingThisCategoria && $errors->has('nombre')) is-invalid @endif"
                                    value="{{ $isEditingThisCategoria ? old('nombre') : $categoria->nombre }}"
                                    maxlength="150"
                                    required>
                            </div>
                            @if ($isEditingThisCategoria)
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
            id="deleteCategoriaModal-{{ $categoria->id }}"
            tabindex="-1"
            aria-labelledby="deleteCategoriaModalLabel-{{ $categoria->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.categorias.destroy', $categoria) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteCategoriaModalLabel-{{ $categoria->id }}">Eliminar categoría</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar la categoría <strong>{{ $categoria->nombre }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar categoría</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if ($errors->any() && old('_categoria_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createCategoriaModal')).show();
            });
        </script>
    @endif

    @if ($errors->any() && old('_categoria_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const categoriaId = {{ Illuminate\Support\Js::from(old('_categoria_id')) }};
                const modal = document.getElementById(`editCategoriaModal-${categoriaId}`);

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
