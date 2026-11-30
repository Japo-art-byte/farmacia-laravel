@php
    $valor = function (string $campo, string $porDefecto = '') use ($inspeccion): string {
        return (string) old($campo, $inspeccion?->{$campo} ?? $porDefecto);
    };
@endphp

<div class="row g-3">
    <div class="col-12">
        <label class="form-label" for="{{ $prefix }}-producto">Producto</label>
        <select
            id="{{ $prefix }}-producto"
            name="producto_id"
            class="form-select @if ($mostrarErrores && $errors->has('producto_id')) is-invalid @endif"
            required>
            <option value="">Seleccione un producto</option>
            @foreach ($productos as $productoOpcion)
                <option value="{{ $productoOpcion->id }}" @selected($valor('producto_id') === (string) $productoOpcion->id)>
                    {{ $productoOpcion->codigo_producto }} — {{ $productoOpcion->nombre_comercial ?: 'Sin nombre comercial' }}
                </option>
            @endforeach
        </select>
        @if ($mostrarErrores)
            @error('producto_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $prefix }}-fecha">Fecha de la inspección</label>
        <input
            id="{{ $prefix }}-fecha"
            type="date"
            name="fecha"
            class="form-control @if ($mostrarErrores && $errors->has('fecha')) is-invalid @endif"
            value="{{ old('fecha', $inspeccion?->fecha?->toDateString() ?? now()->toDateString()) }}"
            required>
        @if ($mostrarErrores)
            @error('fecha')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $prefix }}-resultado">Resultado</label>
        <select
            id="{{ $prefix }}-resultado"
            name="resultado"
            class="form-select @if ($mostrarErrores && $errors->has('resultado')) is-invalid @endif"
            required>
            @foreach (\App\Models\InspeccionTecnica::RESULTADOS as $clave => $etiqueta)
                <option value="{{ $clave }}" @selected($valor('resultado', 'aprobado') === $clave)>{{ $etiqueta }}</option>
            @endforeach
        </select>
        @if ($mostrarErrores)
            @error('resultado')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-12">
        <label class="form-label" for="{{ $prefix }}-inspector">Inspector o responsable</label>
        <input
            id="{{ $prefix }}-inspector"
            type="text"
            name="inspector"
            class="form-control @if ($mostrarErrores && $errors->has('inspector')) is-invalid @endif"
            value="{{ $valor('inspector') }}"
            maxlength="150"
            placeholder="Nombre de quien realizó la inspección">
        @if ($mostrarErrores)
            @error('inspector')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-12">
        <label class="form-label" for="{{ $prefix }}-descripcion">Qué se revisó</label>
        <textarea
            id="{{ $prefix }}-descripcion"
            name="descripcion"
            class="form-control @if ($mostrarErrores && $errors->has('descripcion')) is-invalid @endif"
            rows="2"
            maxlength="2000">{{ $valor('descripcion') }}</textarea>
        @if ($mostrarErrores)
            @error('descripcion')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $prefix }}-hallazgos">Hallazgos</label>
        <textarea
            id="{{ $prefix }}-hallazgos"
            name="hallazgos"
            class="form-control @if ($mostrarErrores && $errors->has('hallazgos')) is-invalid @endif"
            rows="3"
            maxlength="2000">{{ $valor('hallazgos') }}</textarea>
        @if ($mostrarErrores)
            @error('hallazgos')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $prefix }}-recomendaciones">Recomendaciones</label>
        <textarea
            id="{{ $prefix }}-recomendaciones"
            name="recomendaciones"
            class="form-control @if ($mostrarErrores && $errors->has('recomendaciones')) is-invalid @endif"
            rows="3"
            maxlength="2000">{{ $valor('recomendaciones') }}</textarea>
        @if ($mostrarErrores)
            @error('recomendaciones')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>
</div>
