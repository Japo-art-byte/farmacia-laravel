@extends('layouts.admin')

@section('title', 'Inspección técnica')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0"><i class="bi bi-clipboard-check me-2" aria-hidden="true"></i>Inspección técnica</h3>
            @can('inspecciones_tecnicas.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createInspeccionModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nueva inspección
                </button>
            @endcan
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Historial de inspecciones técnicas</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.inspecciones_tecnicas.index') }}" class="mb-3">
                            <label for="inspeccion-search" class="form-label">Buscar por producto, inspector o resultado</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="inspeccion-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Ej. MED-001 o aprobado"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar inspecciones">
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.inspecciones_tecnicas.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 7%;">#</th>
                                        <th scope="col">Producto</th>
                                        <th scope="col">Fecha</th>
                                        <th scope="col">Resultado</th>
                                        <th scope="col">Inspector</th>
                                        <th scope="col" class="text-center" style="width: 16%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($inspecciones as $inspeccion)
                                        @php
                                            $claseResultado = match ($inspeccion->resultado) {
                                                'aprobado' => 'success',
                                                'observado' => 'warning',
                                                default => 'danger',
                                            };
                                        @endphp
                                        <tr>
                                            <td>{{ $inspecciones->firstItem() + $loop->iteration - 1 }}</td>
                                            <td>
                                                <div class="fw-semibold text-break">{{ $inspeccion->producto?->codigo_producto }}</div>
                                                <div class="small text-muted text-break">{{ $inspeccion->producto?->nombre_comercial ?: 'Sin nombre comercial' }}</div>
                                            </td>
                                            <td>{{ $inspeccion->fecha?->format('d/m/Y') }}</td>
                                            <td>
                                                <span class="badge bg-{{ $claseResultado }}-subtle text-{{ $claseResultado }}-emphasis">
                                                    {{ \App\Models\InspeccionTecnica::RESULTADOS[$inspeccion->resultado] ?? $inspeccion->resultado }}
                                                </span>
                                                @if ($inspeccion->hallazgos)
                                                    <div class="small text-muted text-break mt-1">{{ \Illuminate\Support\Str::limit($inspeccion->hallazgos, 70) }}</div>
                                                @endif
                                            </td>
                                            <td class="text-break">{{ $inspeccion->inspector ?: 'No registrado' }}</td>
                                            <td class="text-center text-nowrap">
                                                @can('productos.ver')
                                                    <a
                                                        href="{{ route('admin.productos.index', ['search' => $inspeccion->producto?->codigo_producto]) }}"
                                                        class="btn btn-sm btn-info me-1"
                                                        aria-label="Ver producto {{ $inspeccion->producto?->codigo_producto }}">
                                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                                    </a>
                                                @endcan
                                                @can('inspecciones_tecnicas.editar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-success me-1"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editInspeccionModal-{{ $inspeccion->id }}"
                                                        aria-label="Editar inspección {{ $inspeccion->id }}">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                                @can('inspecciones_tecnicas.eliminar')
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteInspeccionModal-{{ $inspeccion->id }}"
                                                        aria-label="Eliminar inspección {{ $inspeccion->id }}">
                                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No hay inspecciones registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $inspecciones->firstItem() ?? 0 }} a {{ $inspecciones->lastItem() ?? 0 }} de {{ $inspecciones->total() }} inspecciones
                            </p>
                            {{ $inspecciones->onEachSide(1)->links('admin.inspecciones-tecnicas.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createInspeccionModal" tabindex="-1" aria-labelledby="createInspeccionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.inspecciones_tecnicas.store') }}">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_inspeccion_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createInspeccionModalLabel">Registrar inspección técnica</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if (old('_inspeccion_form') === 'create' && $errors->any())
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        @include('admin.inspecciones-tecnicas._form', [
                            'prefix' => 'create',
                            'inspeccion' => null,
                            'productos' => $productos,
                            'mostrarErrores' => old('_inspeccion_form') === 'create',
                        ])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Registrar inspección</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($inspecciones as $inspeccion)
        @php
            $isEditingThisInspeccion = old('_inspeccion_form') === 'edit'
                && (string) old('_inspeccion_id') === (string) $inspeccion->id;
        @endphp

        <div
            class="modal fade"
            id="editInspeccionModal-{{ $inspeccion->id }}"
            tabindex="-1"
            aria-labelledby="editInspeccionModalLabel-{{ $inspeccion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.inspecciones_tecnicas.update', $inspeccion) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_inspeccion_form" value="edit">
                        <input type="hidden" name="_inspeccion_id" value="{{ $inspeccion->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editInspeccionModalLabel-{{ $inspeccion->id }}">Editar inspección técnica</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @if ($isEditingThisInspeccion && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            @include('admin.inspecciones-tecnicas._form', [
                                'prefix' => 'edit-'.$inspeccion->id,
                                'inspeccion' => $inspeccion,
                                'productos' => $productos,
                                'mostrarErrores' => $isEditingThisInspeccion,
                            ])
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
            id="deleteInspeccionModal-{{ $inspeccion->id }}"
            tabindex="-1"
            aria-labelledby="deleteInspeccionModalLabel-{{ $inspeccion->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.inspecciones_tecnicas.destroy', $inspeccion) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteInspeccionModalLabel-{{ $inspeccion->id }}">Eliminar inspección</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar la inspección del producto
                            <strong>{{ $inspeccion->producto?->codigo_producto }}</strong> del {{ $inspeccion->fecha?->format('d/m/Y') }}?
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
            $modalToOpen = old('_inspeccion_form') === 'edit'
                ? 'editInspeccionModal-'.old('_inspeccion_id')
                : 'createInspeccionModal';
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
