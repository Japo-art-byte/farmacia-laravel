@php
    $isCreate = $producto === null;
    $isThisOldForm = old('_producto_form') === ($isCreate ? 'create' : 'edit') && ($isCreate || (string) old('_producto_id') === (string) $producto->id);
    $value = fn (string $field, $fallback = '') => $isThisOldForm ? old($field, $fallback) : ($producto?->{$field} ?? $fallback);
@endphp

@if ($isThisOldForm && $errors->any())
    <div class="alert alert-danger">Revisa los datos del formulario.</div>
@endif

<div class="row g-3">
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-codigo-producto">Código de producto</label>
        <input id="{{ $prefix }}-codigo-producto" type="text" name="codigo_producto" class="form-control @error('codigo_producto') is-invalid @enderror" value="{{ $value('codigo_producto') }}" maxlength="50" required>
        @error('codigo_producto')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-codigo-barra">Código de barras</label>
        <input id="{{ $prefix }}-codigo-barra" type="text" name="codigo_barra" class="form-control @error('codigo_barra') is-invalid @enderror" value="{{ $value('codigo_barra') }}" maxlength="50">
        @error('codigo_barra')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-nombre-comercial">Nombre comercial</label>
        <div class="producto-autocomplete">
            <input
                id="{{ $prefix }}-nombre-comercial"
                type="text"
                name="nombre_comercial"
                class="form-control js-producto-nombre-comercial @error('nombre_comercial') is-invalid @enderror"
                value="{{ $value('nombre_comercial') }}"
                maxlength="150"
                autocomplete="off"
                data-prefix="{{ $prefix }}"
                role="combobox"
                aria-autocomplete="list"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="{{ $prefix }}-nombre-comercial-options">
            <div
                id="{{ $prefix }}-nombre-comercial-options"
                class="producto-autocomplete-options"
                role="listbox"
                aria-label="Productos comerciales disponibles"
                hidden></div>
        </div>
        <div class="form-text">Escribe o selecciona un nombre para autocompletar datos relacionados.</div>
        @error('nombre_comercial')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-nombre-generico">Nombre genérico</label>
        <div class="producto-autocomplete">
            <input
                id="{{ $prefix }}-nombre-generico"
                type="text"
                name="nombre_generico"
                class="form-control js-producto-nombre-generico @error('nombre_generico') is-invalid @enderror"
                value="{{ $value('nombre_generico') }}"
                maxlength="150"
                autocomplete="off"
                data-prefix="{{ $prefix }}"
                role="combobox"
                aria-autocomplete="list"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="{{ $prefix }}-nombre-generico-options">
            <div
                id="{{ $prefix }}-nombre-generico-options"
                class="producto-autocomplete-options"
                role="listbox"
                aria-label="Nombres genéricos disponibles"
                hidden></div>
        </div>
        <div class="form-text">Escribe o selecciona un nombre genérico para autocompletar datos relacionados.</div>
        @error('nombre_generico')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <input type="hidden" id="{{ $prefix }}-producto-autocomplete-data" value='@json($productoAutocomplete)'>
    <input type="hidden" id="{{ $prefix }}-generico-autocomplete-data" value='@json($genericoAutocomplete)'>

    @foreach ($catalogSelects as $field => $catalog)
        <div class="col-sm-6">
            <label class="form-label" for="{{ $prefix }}-{{ $field }}">{{ $catalog['label'] }}</label>
            <select id="{{ $prefix }}-{{ $field }}" name="{{ $field }}" class="form-select @error($field) is-invalid @enderror">
                <option value="">Seleccione...</option>
                @foreach ($catalog['items'] as $item)
                    <option value="{{ $item->id }}" @selected((string) $value($field) === (string) $item->id)>
                        {{ $catalog['field'] === 'nombre' && $field === 'sinonimia_id'
                            ? $item->nombre.($item->denominacionComunInternacional ? ' ('.$item->denominacionComunInternacional->nombre.')' : '')
                            : $item->{$catalog['field']} }}
                    </option>
                @endforeach
            </select>
            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach

    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-concentracion">Concentración</label>
        <input id="{{ $prefix }}-concentracion" type="text" name="concentracion" class="form-control" value="{{ $value('concentracion') }}" maxlength="100">
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-unidad-medida">Unidad de medida</label>
        <input id="{{ $prefix }}-unidad-medida" type="text" name="unidad_medida" class="form-control" value="{{ $value('unidad_medida') }}" maxlength="50">
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-imagen">Imagen (JPG/JPEG)</label>
        <input
            id="{{ $prefix }}-imagen"
            type="file"
            name="imagen"
            class="form-control @error('imagen') is-invalid @enderror"
            accept=".jpg,.jpeg,image/jpeg">
        <div class="form-text">Máximo 2 MB. Si no subes imagen, se genera una ficha automáticamente con los datos del producto.</div>
        @error('imagen')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if (! $isCreate && ($value('imagen') || $producto?->tiene_imagen))
            <div class="mt-2">
                <img
                    src="{{ $producto?->imagen_url }}"
                    alt="Imagen actual del producto"
                    class="rounded border object-fit-contain"
                    width="96"
                    height="72"
                    loading="lazy">
                @if ($producto?->imagen_generada)
                    <span class="badge bg-info-subtle text-info-emphasis mt-1">Generada automáticamente</span>
                @endif
            </div>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="regenerar_imagen" value="1" id="{{ $prefix }}-regenerar-imagen">
                <label class="form-check-label" for="{{ $prefix }}-regenerar-imagen">Regenerar imagen con los datos actuales</label>
            </div>
        @endif
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-imagen-credito">Crédito de la imagen</label>
        <input
            id="{{ $prefix }}-imagen-credito"
            type="text"
            name="imagen_credito"
            class="form-control @error('imagen_credito') is-invalid @enderror"
            value="{{ $value('imagen_credito') }}"
            maxlength="500">
        <div class="form-text">Se muestra debajo de la imagen del producto.</div>
        @error('imagen_credito')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $prefix }}-accion-terapeutica">Acción terapéutica</label>
        <input id="{{ $prefix }}-accion-terapeutica" type="text" name="accion_terapeutica" class="form-control" value="{{ $value('accion_terapeutica') }}" maxlength="255">
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $prefix }}-extras">Extras</label>
        <textarea id="{{ $prefix }}-extras" name="extras" class="form-control" rows="3" maxlength="2000">{{ $value('extras') }}</textarea>
        <div class="form-text">Datos adicionales que aparecerán en la imagen generada.</div>
    </div>
    <div class="col-sm-6">
        <label class="form-label">Inspección técnica</label>
        <div class="border rounded p-2 small text-muted">
            @if (! $isCreate && $producto?->ultimaInspeccionTecnica)
                <div class="fw-semibold text-dark">
                    {{ \App\Models\InspeccionTecnica::RESULTADOS[$producto->ultimaInspeccionTecnica->resultado] ?? $producto->ultimaInspeccionTecnica->resultado }}
                    · {{ $producto->ultimaInspeccionTecnica->fecha?->format('d/m/Y') }}
                </div>
                <div>{{ $producto->ultimaInspeccionTecnica->resumen() }}</div>
            @else
                Sin inspecciones registradas.
            @endif
        </div>
        <div class="form-text">
            <a href="{{ route('admin.inspecciones_tecnicas.index', ['search' => $isCreate ? '' : $producto?->codigo_producto]) }}">Registrar o revisar inspecciones</a>
        </div>
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="{{ $prefix }}-usa-receta" type="checkbox" name="usa_receta" value="1" class="form-check-input" @checked((bool) $value('usa_receta', false))>
            <label class="form-check-label" for="{{ $prefix }}-usa-receta">Requiere receta</label>
        </div>
    </div>
</div>
