<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-sucursal" class="form-label">Sucursal</label>
        <select
            id="{{ $formType }}-empleado-sucursal"
            name="sucursal_id"
            class="form-select @if ($isActiveForm && $errors->has('sucursal_id')) is-invalid @endif"
            required>
            <option value="">Selecciona una sucursal</option>
            @foreach ($sucursales as $sucursal)
                <option
                    value="{{ $sucursal->id }}"
                    @selected((string) ($isActiveForm ? old('sucursal_id', $empleado?->sucursal_id ?? '') : ($empleado?->sucursal_id ?? '')) === (string) $sucursal->id)>
                    {{ $sucursal->nombre }}{{ $sucursal->estado ? '' : ' (Inactiva)' }}
                </option>
            @endforeach
        </select>
        @if ($isActiveForm)
            @error('sucursal_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-nombres" class="form-label">Nombres</label>
        <input
            id="{{ $formType }}-empleado-nombres"
            type="text"
            name="nombres"
            class="form-control @if ($isActiveForm && $errors->has('nombres')) is-invalid @endif"
            value="{{ $isActiveForm ? old('nombres', $empleado?->nombres ?? '') : ($empleado?->nombres ?? '') }}"
            maxlength="255"
            required>
        @if ($isActiveForm)
            @error('nombres')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-apellidos" class="form-label">Apellidos</label>
        <input
            id="{{ $formType }}-empleado-apellidos"
            type="text"
            name="apellidos"
            class="form-control @if ($isActiveForm && $errors->has('apellidos')) is-invalid @endif"
            value="{{ $isActiveForm ? old('apellidos', $empleado?->apellidos ?? '') : ($empleado?->apellidos ?? '') }}"
            maxlength="255"
            required>
        @if ($isActiveForm)
            @error('apellidos')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-email" class="form-label">Correo electrónico</label>
        <input
            id="{{ $formType }}-empleado-email"
            type="email"
            name="email"
            class="form-control @if ($isActiveForm && $errors->has('email')) is-invalid @endif"
            value="{{ $isActiveForm ? old('email', $empleado?->usuario?->email ?? '') : ($empleado?->usuario?->email ?? '') }}"
            maxlength="255"
            required>
        @if ($isActiveForm)
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
        @if ($formType === 'create')
            <div class="form-text">La contraseña inicial será el número de documento.</div>
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-tipo-doc" class="form-label">Tipo de documento</label>
        <select
            id="{{ $formType }}-empleado-tipo-doc"
            name="tipo_doc"
            class="form-select @if ($isActiveForm && $errors->has('tipo_doc')) is-invalid @endif"
            required>
            <option value="">Selecciona un tipo</option>
            @foreach (['CI', 'DNI', 'RUC', 'PASAPORTE', 'OTRO'] as $tipoDocumento)
                <option
                    value="{{ $tipoDocumento }}"
                    @selected(($isActiveForm ? old('tipo_doc', $empleado?->tipo_doc ?? '') : ($empleado?->tipo_doc ?? '')) === $tipoDocumento)>
                    {{ $tipoDocumento }}
                </option>
            @endforeach
        </select>
        @if ($isActiveForm)
            @error('tipo_doc')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-numero-doc" class="form-label">Número de documento</label>
        <input
            id="{{ $formType }}-empleado-numero-doc"
            type="text"
            name="numero_doc"
            class="form-control @if ($isActiveForm && $errors->has('numero_doc')) is-invalid @endif"
            value="{{ $isActiveForm ? old('numero_doc', $empleado?->numero_doc ?? '') : ($empleado?->numero_doc ?? '') }}"
            maxlength="50"
            required>
        @if ($isActiveForm)
            @error('numero_doc')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-telefono" class="form-label">Teléfono</label>
        <input
            id="{{ $formType }}-empleado-telefono"
            type="tel"
            name="telefono"
            class="form-control @if ($isActiveForm && $errors->has('telefono')) is-invalid @endif"
            value="{{ $isActiveForm ? old('telefono', $empleado?->telefono ?? '') : ($empleado?->telefono ?? '') }}"
            maxlength="50">
        @if ($isActiveForm)
            @error('telefono')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-profesion" class="form-label">Profesión</label>
        <input
            id="{{ $formType }}-empleado-profesion"
            type="text"
            name="profesion"
            class="form-control @if ($isActiveForm && $errors->has('profesion')) is-invalid @endif"
            value="{{ $isActiveForm ? old('profesion', $empleado?->profesion ?? '') : ($empleado?->profesion ?? '') }}"
            maxlength="150"
            required>
        @if ($isActiveForm)
            @error('profesion')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-12 mb-3">
        <label for="{{ $formType }}-empleado-direccion" class="form-label">Dirección</label>
        <textarea
            id="{{ $formType }}-empleado-direccion"
            name="direccion"
            class="form-control @if ($isActiveForm && $errors->has('direccion')) is-invalid @endif"
            rows="2"
            required>{{ $isActiveForm ? old('direccion', $empleado?->direccion ?? '') : ($empleado?->direccion ?? '') }}</textarea>
        @if ($isActiveForm)
            @error('direccion')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-fecha-nacimiento" class="form-label">Fecha de nacimiento</label>
        <input
            id="{{ $formType }}-empleado-fecha-nacimiento"
            type="date"
            name="fecha_nacimiento"
            class="form-control @if ($isActiveForm && $errors->has('fecha_nacimiento')) is-invalid @endif"
            value="{{ $isActiveForm ? old('fecha_nacimiento', $empleado?->fecha_nacimiento?->format('Y-m-d') ?? '') : ($empleado?->fecha_nacimiento?->format('Y-m-d') ?? '') }}"
            required>
        @if ($isActiveForm)
            @error('fecha_nacimiento')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-genero" class="form-label">Género</label>
        <select
            id="{{ $formType }}-empleado-genero"
            name="genero"
            class="form-select @if ($isActiveForm && $errors->has('genero')) is-invalid @endif"
            required>
            <option value="">Selecciona una opción</option>
            <option value="M" @selected(($isActiveForm ? old('genero', $empleado?->genero ?? '') : ($empleado?->genero ?? '')) === 'M')>Masculino</option>
            <option value="F" @selected(($isActiveForm ? old('genero', $empleado?->genero ?? '') : ($empleado?->genero ?? '')) === 'F')>Femenino</option>
        </select>
        @if ($isActiveForm)
            @error('genero')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-avatar" class="form-label">Avatar</label>
        <div class="border rounded p-3 mb-3 text-center">
            <img
                id="avatar-preview-{{ $formType }}"
                @if ($empleado?->avatar_url)
                    src="{{ $empleado->avatar_url }}"
                @endif
                data-avatar-placeholder="avatar-placeholder-{{ $formType }}"
                alt="Vista previa del avatar de {{ $empleado?->nombres ?? 'empleado' }}"
                class="img-fluid rounded {{ $empleado?->avatar_url ? '' : 'd-none' }}"
                style="max-width: 100%; max-height: 180px; object-fit: contain;">
            <div
                id="avatar-placeholder-{{ $formType }}"
                class="{{ $empleado?->avatar_url ? 'd-none' : '' }} py-4 text-muted">
                <i class="bi bi-person-circle fs-1" aria-hidden="true"></i>
                <p class="mb-0 mt-2">La vista previa del avatar aparecerá aquí</p>
            </div>
        </div>
        <input
            id="{{ $formType }}-empleado-avatar"
            type="file"
            name="avatar"
            accept="image/jpeg"
            data-avatar-preview="avatar-preview-{{ $formType }}"
            data-avatar-placeholder-target="avatar-placeholder-{{ $formType }}"
            class="form-control @if ($isActiveForm && $errors->has('avatar')) is-invalid @endif">
        <div class="form-text">Formato JPG. Máximo 2 MB; la imagen se optimiza antes de guardarse.</div>
        @if ($empleado?->avatar_url)
            <div class="form-text">Ya hay un avatar guardado; se reemplazará si seleccionas otra imagen.</div>
        @endif
        @if ($isActiveForm)
            @error('avatar')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formType }}-empleado-estado" class="form-label">Estado</label>
        <select
            id="{{ $formType }}-empleado-estado"
            name="estado"
            class="form-select @if ($isActiveForm && $errors->has('estado')) is-invalid @endif"
            required>
            <option
                value="activo"
                @selected(($isActiveForm ? old('estado', $empleado?->estado ?? 'activo') : ($empleado?->estado ?? 'activo')) === 'activo')>
                Activo
            </option>
            <option
                value="inactivo"
                @selected(($isActiveForm ? old('estado', $empleado?->estado ?? 'activo') : ($empleado?->estado ?? 'activo')) === 'inactivo')>
                Inactivo
            </option>
        </select>
        @if ($isActiveForm)
            @error('estado')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>
