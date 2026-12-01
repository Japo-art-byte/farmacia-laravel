@extends('layouts.admin')

@section('title', 'Productos')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0"><i class="bi bi-capsule me-2" aria-hidden="true"></i>Productos</h3>
            @can('productos.crear')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProductoModal">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nuevo producto
                </button>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-0">
            <h4 class="card-title">Listado de productos</h4>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.productos.index') }}" class="mb-3">
                <div class="input-group">
                    <input type="search" name="search" class="form-control" value="{{ $search }}" placeholder="Buscar por código o nombre" maxlength="255">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                    @if ($search !== '')
                        <a href="{{ route('admin.productos.index') }}" class="btn btn-light-secondary">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 72px;">Imagen</th>
                            <th>Código</th>
                            <th>Nombre comercial</th>
                            <th>Nombre genérico</th>
                            <th>Categoría</th>
                            <th>Forma</th>
                            <th>Presentación</th>
                            <th>Laboratorio</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $producto)
                            <tr>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="btn p-0 border-0"
                                        data-bs-toggle="modal"
                                        data-bs-target="#verProductoModal-{{ $producto->id }}"
                                        aria-label="Visualizar producto {{ $producto->codigo_producto }}">
                                        @if ($producto->tiene_imagen)
                                            <img
                                                src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=="
                                                data-src="{{ $producto->imagen_url }}"
                                                alt="Imagen de {{ $producto->nombre_comercial ?: $producto->codigo_producto }}"
                                                class="rounded border object-fit-contain imagen-producto-diferida"
                                                width="48"
                                                height="48"
                                                loading="lazy">
                                        @else
                                            <span class="text-muted" aria-label="Sin imagen">
                                                <i class="bi bi-image fs-4"></i>
                                            </span>
                                        @endif
                                    </button>
                                </td>
                                <td class="text-nowrap">{{ $producto->codigo_producto }}</td>
                                <td>
                                    <strong>{{ $producto->nombre_comercial ?: $producto->sinonimia?->nombre ?: '-' }}</strong>
                                </td>
                                <td>{{ $producto->nombre_generico ?: $producto->sinonimia?->denominacionComunInternacional?->nombre ?: '-' }}</td>
                                <td>{{ $producto->categoria?->nombre ?? '-' }}</td>
                                <td>{{ $producto->formaFarmaceutica?->etiqueta ?? '-' }}</td>
                                <td>{{ $producto->presentacion?->nombre ?? '-' }}</td>
                                <td>{{ $producto->laboratorio?->nombre ?? '-' }}</td>
                                <td class="text-center text-nowrap">
                                    @can('productos.editar')
                                        <button type="button" class="btn btn-sm btn-success me-1" data-bs-toggle="modal" data-bs-target="#editProductoModal-{{ $producto->id }}" aria-label="Editar producto {{ $producto->codigo_producto }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endcan
                                    @can('productos.eliminar')
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteProductoModal-{{ $producto->id }}" aria-label="Eliminar producto {{ $producto->codigo_producto }}">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No hay productos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                <p class="text-muted mb-0">
                    Mostrando {{ $productos->firstItem() ?? 0 }} a {{ $productos->lastItem() ?? 0 }} de {{ $productos->total() }} productos
                </p>
                {{ $productos->onEachSide(1)->links('admin.productos.pagination') }}
            </div>
        </div>
    </div>

    @foreach ($productos as $producto)
        <div
            class="modal fade"
            id="verProductoModal-{{ $producto->id }}"
            tabindex="-1"
            aria-labelledby="verProductoModalLabel-{{ $producto->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title" id="verProductoModalLabel-{{ $producto->id }}">
                            <i class="bi bi-eye me-2" aria-hidden="true"></i>{{ $producto->nombre_comercial ?: $producto->codigo_producto }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-5 text-center">
                                @if ($producto->tiene_imagen)
                                    <img
                                        src="{{ $producto->imagen_url }}"
                                        alt="Imagen de {{ $producto->nombre_comercial ?: $producto->codigo_producto }}"
                                        class="img-fluid rounded border object-fit-contain"
                                        style="max-height: 320px;"
                                        loading="lazy">
                                @else
                                    <div class="border rounded d-flex align-items-center justify-content-center text-muted" style="min-height: 240px;">
                                        <div>
                                            <i class="bi bi-image fs-1 d-block"></i>
                                            <span>Sin imagen registrada</span>
                                        </div>
                                    </div>
                                @endif
                                @if ($producto->imagen_generada)
                                    <div class="mt-2">
                                        <span class="badge bg-info-subtle text-info-emphasis">Imagen generada automáticamente</span>
                                    </div>
                                @endif
                                @if ($producto->imagen_credito)
                                    <p class="small text-muted mt-2 mb-0">{{ $producto->imagen_credito }}</p>
                                @endif
                            </div>
                            <div class="col-md-7">
                                <dl class="row mb-0">
                                    <dt class="col-sm-4">Código</dt>
                                    <dd class="col-sm-8">{{ $producto->codigo_producto }}</dd>

                                    <dt class="col-sm-4">Código de barras</dt>
                                    <dd class="col-sm-8">{{ $producto->codigo_barra ?: '-' }}</dd>

                                    <dt class="col-sm-4">Nombre comercial</dt>
                                    <dd class="col-sm-8">{{ $producto->nombre_comercial ?: '-' }}</dd>

                                    <dt class="col-sm-4">Sinonimia</dt>
                                    <dd class="col-sm-8">{{ $producto->sinonimia?->nombre ?: '-' }}</dd>

                                    <dt class="col-sm-4">Denominación internacional</dt>
                                    <dd class="col-sm-8">{{ $producto->sinonimia?->denominacionComunInternacional?->nombre ?: $producto->nombre_generico ?: '-' }}</dd>

                                    <dt class="col-sm-4">Forma farmacéutica</dt>
                                    <dd class="col-sm-8">{{ $producto->formaFarmaceutica?->etiqueta ?: '-' }}</dd>

                                    <dt class="col-sm-4">Presentación</dt>
                                    <dd class="col-sm-8">{{ $producto->presentacion?->nombre ?: '-' }}</dd>

                                    <dt class="col-sm-4">Concentración</dt>
                                    <dd class="col-sm-8">{{ trim($producto->concentracion.' '.$producto->unidad_medida) ?: '-' }}</dd>

                                    <dt class="col-sm-4">Laboratorio</dt>
                                    <dd class="col-sm-8">{{ $producto->laboratorio?->nombre ?: '-' }}</dd>

                                    <dt class="col-sm-4">Categoría</dt>
                                    <dd class="col-sm-8">{{ $producto->categoria?->nombre ?: '-' }}</dd>

                                    <dt class="col-sm-4">Acción terapéutica</dt>
                                    <dd class="col-sm-8">{{ $producto->accion_terapeutica ?: '-' }}</dd>

                                    <dt class="col-sm-4">Extras</dt>
                                    <dd class="col-sm-8">{{ $producto->extras ?: '-' }}</dd>

                                    <dt class="col-sm-4">Requiere receta</dt>
                                    <dd class="col-sm-8">{{ $producto->usa_receta ? 'Sí' : 'No' }}</dd>

                                    <dt class="col-sm-4">Última inspección</dt>
                                    <dd class="col-sm-8">
                                        @if ($producto->ultimaInspeccionTecnica)
                                            @php
                                                $resultado = $producto->ultimaInspeccionTecnica->resultado;
                                                $clase = match ($resultado) {
                                                    'aprobado' => 'success',
                                                    'observado' => 'warning',
                                                    default => 'danger',
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $clase }}-subtle text-{{ $clase }}-emphasis">
                                                {{ \App\Models\InspeccionTecnica::RESULTADOS[$resultado] ?? $resultado }}
                                            </span>
                                            <div class="small text-muted mt-1">
                                                {{ $producto->ultimaInspeccionTecnica->fecha?->format('d/m/Y') }} · {{ $producto->ultimaInspeccionTecnica->resumen() }}
                                            </div>
                                        @else
                                            <span class="text-muted">Sin inspecciones registradas</span>
                                        @endif
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="{{ route('admin.inspecciones_tecnicas.index', ['search' => $producto->codigo_producto]) }}" class="btn btn-outline-primary me-auto">
                            <i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>Ver inspecciones
                        </a>
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @php
        $catalogSelects = [
            'categoria_id' => ['label' => 'Categoría', 'items' => $categorias, 'field' => 'nombre'],
            'forma_farmaceutica_id' => ['label' => 'Forma farmacéutica', 'items' => $formasFarmaceuticas, 'field' => 'etiqueta'],
            'presentacion_id' => ['label' => 'Presentación', 'items' => $presentaciones, 'field' => 'nombre'],
            'laboratorio_id' => ['label' => 'Laboratorio', 'items' => $laboratorios, 'field' => 'nombre'],
        ];
    @endphp

    <div class="modal fade" id="createProductoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.productos.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_producto_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Crear producto</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @include('admin.productos._form', ['producto' => null, 'prefix' => 'create'])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($productos as $producto)
        <div class="modal fade" id="editProductoModal-{{ $producto->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.productos.update', $producto) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_producto_form" value="edit">
                        <input type="hidden" name="_producto_id" value="{{ $producto->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title">Editar producto</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            @include('admin.productos._form', ['producto' => $producto, 'prefix' => 'edit-'.$producto->id])
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="deleteProductoModal-{{ $producto->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.productos.destroy', $producto) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title">Eliminar producto</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar el producto <strong>{{ $producto->codigo_producto }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar producto</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if ($errors->any() && old('_producto_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('createProductoModal')).show());
        </script>
    @endif
    @if ($errors->any() && old('_producto_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById(`editProductoModal-{{ old('_producto_id') }}`);
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
            });
        </script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const miniaturas = Array.from(document.querySelectorAll('img.imagen-producto-diferida'));
            let indice = 0;

            const cargarSiguiente = () => {
                const miniatura = miniaturas[indice++];

                if (! miniatura) {
                    return;
                }

                miniatura.src = miniatura.dataset.src;
                window.setTimeout(cargarSiguiente, 300);
            };

            if (miniaturas.length > 0) {
                cargarSiguiente();
            }

            const setFieldValue = (prefix, field, value) => {
                const input = document.getElementById(`${prefix}-${field}`);
                if (! input) {
                    return;
                }

                if (input.type === 'checkbox') {
                    input.checked = Boolean(value);
                    return;
                }

                input.value = value === null || value === undefined ? '' : String(value);
            };

            const bindAutocomplete = (selector, dataId) => {
                document.querySelectorAll(selector).forEach((input) => {
                    const prefix = input.dataset.prefix;
                    const dataInput = document.getElementById(`${prefix}-${dataId}`);
                    const optionsList = document.getElementById(`${input.id}-options`);
                    if (! dataInput || ! optionsList) {
                        return;
                    }

                    let options = [];
                    try {
                        options = JSON.parse(dataInput.value || '[]');
                    } catch (error) {
                        console.error('No se pudieron cargar las sugerencias de productos.', error);
                        return;
                    }

                    let visibleOptions = [];
                    let activeOptionIndex = -1;
                    const modalBody = input.closest('.modal-body');

                    const closeOptions = () => {
                        optionsList.hidden = true;
                        optionsList.classList.remove('is-above');
                        input.setAttribute('aria-expanded', 'false');
                        input.removeAttribute('aria-activedescendant');
                        activeOptionIndex = -1;
                    };

                    const positionOptions = () => {
                        if (optionsList.hidden || ! modalBody) {
                            return;
                        }

                        optionsList.classList.remove('is-above');
                        const inputBounds = input.getBoundingClientRect();
                        const bodyBounds = modalBody.getBoundingClientRect();
                        const availableBelow = bodyBounds.bottom - inputBounds.bottom;
                        const availableAbove = inputBounds.top - bodyBounds.top;
                        const listHeight = Math.min(optionsList.scrollHeight, 256);

                        if (availableBelow < listHeight && availableAbove > availableBelow) {
                            optionsList.classList.add('is-above');
                        }
                    };

                    const applyOption = (option) => {
                        input.value = String(option.label || '');
                        setFieldValue(prefix, 'nombre-comercial', option.nombre_comercial);
                        setFieldValue(prefix, 'nombre-generico', option.nombre_generico);
                        setFieldValue(prefix, 'sinonimia_id', option.sinonimia_id);
                        setFieldValue(prefix, 'categoria_id', option.categoria_id);
                        setFieldValue(prefix, 'forma_farmaceutica_id', option.forma_farmaceutica_id);
                        setFieldValue(prefix, 'presentacion_id', option.presentacion_id);
                        setFieldValue(prefix, 'laboratorio_id', option.laboratorio_id);
                        setFieldValue(prefix, 'concentracion', option.concentracion);
                        setFieldValue(prefix, 'unidad-medida', option.unidad_medida);
                        setFieldValue(prefix, 'accion-terapeutica', option.accion_terapeutica);
                        setFieldValue(prefix, 'extras', option.extras);
                        setFieldValue(prefix, 'usa-receta', option.usa_receta);
                    };

                    const exactMatch = () => {
                        const typed = input.value.trim().toLowerCase();

                        return typed
                            ? options.find((option) => String(option.label || '').trim().toLowerCase() === typed)
                            : null;
                    };

                    const renderOptions = () => {
                        const typed = input.value.trim().toLowerCase();
                        visibleOptions = options.filter((option) => {
                            const searchableText = [
                                option.label,
                                option.nombre_comercial,
                                option.nombre_generico,
                                option.concentracion,
                                option.unidad_medida,
                            ]
                                .filter((value) => value !== null && value !== undefined)
                                .join(' ')
                                .toLowerCase();

                            return typed === '' || searchableText.includes(typed);
                        });

                        optionsList.replaceChildren();
                        activeOptionIndex = -1;

                        if (visibleOptions.length === 0) {
                            const emptyMessage = document.createElement('div');
                            emptyMessage.className = 'producto-autocomplete-empty';
                            emptyMessage.textContent = 'Sin coincidencias. Puedes conservar el texto escrito.';
                            optionsList.append(emptyMessage);
                        } else {
                            visibleOptions.forEach((option, index) => {
                                const button = document.createElement('button');
                                button.type = 'button';
                                button.id = `${optionsList.id}-option-${index}`;
                                button.className = 'producto-autocomplete-option';
                                button.setAttribute('role', 'option');
                                button.setAttribute('aria-selected', 'false');

                                const name = document.createElement('span');
                                name.className = 'producto-autocomplete-name';
                                name.textContent = String(option.label || '');
                                button.append(name);

                                const relatedName = option.nombre_comercial === option.label
                                    ? option.nombre_generico
                                    : option.nombre_comercial;
                                const concentration = [option.concentracion, option.unidad_medida]
                                    .filter((value) => value !== null && value !== undefined && String(value).trim() !== '')
                                    .join(' ');
                                const details = [relatedName, concentration]
                                    .filter((value) => value !== null && value !== undefined && String(value).trim() !== '')
                                    .join(' · ');

                                if (details !== '') {
                                    const description = document.createElement('span');
                                    description.className = 'producto-autocomplete-details';
                                    description.textContent = details;
                                    button.append(description);
                                }

                                button.addEventListener('mousedown', (event) => event.preventDefault());
                                button.addEventListener('click', () => {
                                    applyOption(option);
                                    closeOptions();
                                });
                                optionsList.append(button);
                            });
                        }

                        optionsList.hidden = false;
                        input.setAttribute('aria-expanded', 'true');
                        positionOptions();
                    };

                    const activateOption = (index) => {
                        const optionButtons = Array.from(optionsList.querySelectorAll('[role="option"]'));
                        if (optionButtons.length === 0) {
                            return;
                        }

                        activeOptionIndex = (index + optionButtons.length) % optionButtons.length;
                        optionButtons.forEach((button, buttonIndex) => {
                            button.setAttribute('aria-selected', String(buttonIndex === activeOptionIndex));
                        });
                        input.setAttribute('aria-activedescendant', optionButtons[activeOptionIndex].id);
                        optionButtons[activeOptionIndex].scrollIntoView({ block: 'nearest' });
                    };

                    input.addEventListener('focus', renderOptions);
                    input.addEventListener('input', () => {
                        const match = exactMatch();
                        if (match) {
                            applyOption(match);
                        }
                        renderOptions();
                    });
                    input.addEventListener('change', () => {
                        const match = exactMatch();
                        if (match) {
                            applyOption(match);
                        }
                        closeOptions();
                    });
                    input.addEventListener('blur', closeOptions);
                    input.addEventListener('keydown', (event) => {
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            if (optionsList.hidden) {
                                renderOptions();
                            }
                            activateOption(activeOptionIndex + 1);
                        } else if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            if (optionsList.hidden) {
                                renderOptions();
                            }
                            activateOption(activeOptionIndex < 0 ? visibleOptions.length - 1 : activeOptionIndex - 1);
                        } else if (event.key === 'Enter' && activeOptionIndex >= 0) {
                            event.preventDefault();
                            applyOption(visibleOptions[activeOptionIndex]);
                            closeOptions();
                        } else if (event.key === 'Escape') {
                            closeOptions();
                        }
                    });

                    if (modalBody) {
                        modalBody.addEventListener('scroll', positionOptions);
                    }
                    window.addEventListener('resize', positionOptions);
                });
            };

            bindAutocomplete('.js-producto-nombre-comercial', 'producto-autocomplete-data');
            bindAutocomplete('.js-producto-nombre-generico', 'generico-autocomplete-data');
        });
    </script>
@endsection
