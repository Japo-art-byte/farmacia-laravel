@extends('layouts.admin')

@section('title', 'Sinonimias')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0"><i class="bi bi-translate me-2" aria-hidden="true"></i>Sinonimias</h3>
            @can('sinonimias.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSinonimiaModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nueva sinonimia
                </button>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-0">
            <h4 class="card-title">Listado de sinonimias</h4>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.sinonimias.index') }}" class="mb-3">
                <div class="input-group">
                    <input type="search" name="search" class="form-control" value="{{ $search }}" placeholder="Buscar por sinonimia o denominación" maxlength="255">
                    <button type="submit" class="btn btn-primary">Buscar</button>
                    @if ($search !== '')
                        <a href="{{ route('admin.sinonimias.index') }}" class="btn btn-light-secondary">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Sinonimia</th>
                            <th>Denominación común internacional</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sinonimias as $sinonimia)
                            <tr>
                                <td>{{ $sinonimias->firstItem() + $loop->index }}</td>
                                <td class="text-break">{{ $sinonimia->nombre }}</td>
                                <td class="text-break">{{ $sinonimia->denominacionComunInternacional?->nombre ?? '-' }}</td>
                                <td class="text-center text-nowrap">
                                    @can('sinonimias.editar')
                                        <button type="button" class="btn btn-sm btn-success me-1" data-bs-toggle="modal" data-bs-target="#editSinonimiaModal-{{ $sinonimia->id }}" aria-label="Editar sinonimia {{ $sinonimia->nombre }}">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        </button>
                                    @endcan
                                    @can('sinonimias.eliminar')
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteSinonimiaModal-{{ $sinonimia->id }}" aria-label="Eliminar sinonimia {{ $sinonimia->nombre }}">
                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No hay sinonimias registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                <p class="text-muted mb-0">Mostrando {{ $sinonimias->firstItem() ?? 0 }} a {{ $sinonimias->lastItem() ?? 0 }} de {{ $sinonimias->total() }} sinonimias</p>
                {{ $sinonimias->onEachSide(1)->links('admin.sinonimias.pagination') }}
            </div>
        </div>
    </div>

    @can('sinonimias.crear')
        <div class="modal fade" id="createSinonimiaModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.sinonimias.store') }}">
                        @csrf
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_sinonimia_form" value="create">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">Crear sinonimia</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($errors->any() && old('_sinonimia_form') === 'create')
                                <div class="alert alert-danger">Revisa los datos del formulario.</div>
                            @endif
                            <div class="mb-3">
                                <label class="form-label" for="create-sinonimia-nombre">Nombre</label>
                                <input id="create-sinonimia-nombre" type="text" name="nombre" class="form-control @if (old('_sinonimia_form') === 'create') @error('nombre') is-invalid @enderror @endif" value="{{ old('_sinonimia_form') === 'create' ? old('nombre') : '' }}" maxlength="255" required>
                                @if (old('_sinonimia_form') === 'create')
                                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="create-sinonimia-dci">Denominación común internacional</label>
                                <select id="create-sinonimia-dci" name="denominacion_comun_internacional_id" class="form-select @if (old('_sinonimia_form') === 'create') @error('denominacion_comun_internacional_id') is-invalid @enderror @endif" required>
                                    <option value="">Seleccione...</option>
                                    @foreach ($denominaciones as $denominacion)
                                        <option value="{{ $denominacion->id }}" @selected(old('_sinonimia_form') === 'create' && (string) old('denominacion_comun_internacional_id') === (string) $denominacion->id)>{{ $denominacion->nombre }}</option>
                                    @endforeach
                                </select>
                                @if (old('_sinonimia_form') === 'create')
                                    @error('denominacion_comun_internacional_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @endif
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Crear sinonimia</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    @foreach ($sinonimias as $sinonimia)
        @can('sinonimias.editar')
            @php $isEditing = old('_sinonimia_form') === 'edit' && (string) old('_sinonimia_id') === (string) $sinonimia->id; @endphp
            <div class="modal fade" id="editSinonimiaModal-{{ $sinonimia->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('admin.sinonimias.update', $sinonimia) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="search" value="{{ $search }}">
                            <input type="hidden" name="_sinonimia_form" value="edit">
                            <input type="hidden" name="_sinonimia_id" value="{{ $sinonimia->id }}">
                            <div class="modal-header">
                                <h5 class="modal-title">Editar sinonimia</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body">
                                @if ($isEditing && $errors->any())
                                    <div class="alert alert-danger">Revisa los datos del formulario.</div>
                                @endif
                                <div class="mb-3">
                                    <label class="form-label" for="edit-sinonimia-nombre-{{ $sinonimia->id }}">Nombre</label>
                                    <input id="edit-sinonimia-nombre-{{ $sinonimia->id }}" type="text" name="nombre" class="form-control @if ($isEditing) @error('nombre') is-invalid @enderror @endif" value="{{ $isEditing ? old('nombre') : $sinonimia->nombre }}" maxlength="255" required>
                                    @if ($isEditing)
                                        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @endif
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="edit-sinonimia-dci-{{ $sinonimia->id }}">Denominación común internacional</label>
                                    <select id="edit-sinonimia-dci-{{ $sinonimia->id }}" name="denominacion_comun_internacional_id" class="form-select @if ($isEditing) @error('denominacion_comun_internacional_id') is-invalid @enderror @endif" required>
                                        <option value="">Seleccione...</option>
                                        @foreach ($denominaciones as $denominacion)
                                            <option value="{{ $denominacion->id }}" @selected((string) ($isEditing ? old('denominacion_comun_internacional_id') : $sinonimia->denominacion_comun_internacional_id) === (string) $denominacion->id)>{{ $denominacion->nombre }}</option>
                                        @endforeach
                                    </select>
                                    @if ($isEditing)
                                        @error('denominacion_comun_internacional_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
        @endcan

        @can('sinonimias.eliminar')
            <div class="modal fade" id="deleteSinonimiaModal-{{ $sinonimia->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('admin.sinonimias.destroy', $sinonimia) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="search" value="{{ $search }}">
                            <div class="modal-header">
                                <h5 class="modal-title">Eliminar sinonimia</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body">
                                ¿Seguro que deseas eliminar la sinonimia <strong>{{ $sinonimia->nombre }}</strong>?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-danger">Eliminar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    @endforeach

    @if ($errors->any() && old('_sinonimia_form') === 'create')
        <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('createSinonimiaModal')).show());</script>
    @endif
    @if ($errors->any() && old('_sinonimia_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById(`editSinonimiaModal-{{ old('_sinonimia_id') }}`);
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
            });
        </script>
    @endif
@endsection
