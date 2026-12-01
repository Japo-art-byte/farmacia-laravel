@extends('layouts.admin')

@section('title', 'Ajustes de la farmacia')

@section('content')
    <div class="page-heading">
        <h3>Ajustes de la farmacia</h3>
        <p class="text-subtitle text-muted">Configura la información de tu farmacia.</p>
    </div>

    <div class="page-content">
        <form action="{{ route('admin.ajustes.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <fieldset class="border-0 p-0 m-0" @disabled(! auth()->user()->can('ajustes.editar'))>

            <div class="row">
                <div class="col-12 col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Información general</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label for="nombre">Nombre <b class="text-danger">(*)</b></label>
                                        <input
                                            id="nombre"
                                            type="text"
                                            class="form-control @error('nombre') is-invalid @enderror"
                                            name="nombre"
                                            value="{{ old('nombre', $limpiarFormulario ? '' : ($ajuste->nombre ?? '')) }}"
                                            placeholder="Escriba el nombre de la farmacia"
                                            maxlength="255"
                                            required>
                                        @error('nombre')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label for="telefono">Teléfono <b class="text-danger">(*)</b></label>
                                        <input
                                            id="telefono"
                                            type="tel"
                                            class="form-control @error('telefono') is-invalid @enderror"
                                            name="telefono"
                                            value="{{ old('telefono', $limpiarFormulario ? '' : ($ajuste->telefono ?? '')) }}"
                                            placeholder="Escriba el teléfono"
                                            maxlength="255"
                                            required>
                                        @error('telefono')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="descripcion">Descripción</label>
                                        <textarea
                                            id="descripcion"
                                            class="form-control @error('descripcion') is-invalid @enderror"
                                            name="descripcion"
                                            rows="3"
                                            maxlength="255"
                                            placeholder="Escriba una descripción">{{ old('descripcion', $limpiarFormulario ? '' : ($ajuste->descripcion ?? '')) }}</textarea>
                                        @error('descripcion')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-group">
                                        <label for="direccion">Dirección <b class="text-danger">(*)</b></label>
                                        <input
                                            id="direccion"
                                            type="text"
                                            class="form-control @error('direccion') is-invalid @enderror"
                                            name="direccion"
                                            value="{{ old('direccion', $limpiarFormulario ? '' : ($ajuste->direccion ?? '')) }}"
                                            placeholder="Escriba la dirección"
                                            maxlength="255"
                                            required>
                                        @error('direccion')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label for="email">Correo electrónico <b class="text-danger">(*)</b></label>
                                        <input
                                            id="email"
                                            type="email"
                                            class="form-control @error('email') is-invalid @enderror"
                                            name="email"
                                            value="{{ old('email', $limpiarFormulario ? '' : ($ajuste->email ?? '')) }}"
                                            placeholder="correo@ejemplo.com"
                                            maxlength="255"
                                            required>
                                        @error('email')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label for="web">Sitio web</label>
                                        <input
                                            id="web"
                                            type="text"
                                            class="form-control @error('web') is-invalid @enderror"
                                            name="web"
                                            value="{{ old('web', $limpiarFormulario ? '' : ($ajuste->web ?? '')) }}"
                                            placeholder="https://ejemplo.com"
                                            maxlength="255">
                                        @error('web')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label for="divisa">Divisa <b class="text-danger">(*)</b></label>
                                        <select
                                            id="divisa"
                                            class="form-control @error('divisa') is-invalid @enderror"
                                            name="divisa"
                                            required>
                                            <option value="" disabled @selected(old('divisa', $limpiarFormulario ? '' : ($ajuste->divisa ?? '')) === '')>
                                                Selecciona una divisa
                                            </option>
                                            @foreach ($divisas as $codigo => $divisa)
                                                <option
                                                    value="{{ $codigo }}"
                                                    @selected(old('divisa', $limpiarFormulario ? '' : ($ajuste->divisa ?? '')) === $codigo)>
                                                    {{ $codigo }} - {{ $divisa['name'] }} ({{ $divisa['symbol'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('divisa')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Logo</h4>
                        </div>
                        <div class="card-body">
                            <div class="border rounded p-3 mb-3 text-center">
                                <img
                                    id="logo-preview"
                                    @if ($logoExiste)
                                        src="{{ $ajuste?->logo_url }}"
                                    @endif
                                    alt="Vista previa del logo"
                                    class="img-fluid {{ $logoExiste ? '' : 'd-none' }}"
                                    style="max-height: 220px; object-fit: contain;">
                                <div id="logo-placeholder" class="{{ $logoExiste ? 'd-none' : '' }} py-5 text-muted">
                                    <i class="bi bi-image fs-1" aria-hidden="true"></i>
                                    <p class="mb-0 mt-2">La vista previa del logo aparecerá aquí</p>
                                </div>
                            </div>

                            <label for="logo" class="form-label">Seleccionar imagen</label>
                            <input
                                id="logo"
                                type="file"
                                class="form-control @error('logo') is-invalid @enderror"
                                name="logo"
                                accept="image/jpeg">
                            <small class="text-muted d-block mt-2">Formato JPG. Máximo 2 MB; la imagen se optimiza antes de guardarse.</small>
                            @error('logo')
                                <small class="text-danger d-block">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4">
                @can('ajustes.editar')
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1" aria-hidden="true"></i>
                        Guardar ajustes
                    </button>
                @endcan
            </div>
            </fieldset>
        </form>
    </div>

    <script>
        const logoInput = document.getElementById('logo');
        const logoPreview = document.getElementById('logo-preview');
        const logoPlaceholder = document.getElementById('logo-placeholder');
        let previewUrl;

        logoPreview.addEventListener('error', () => {
            logoPreview.classList.add('d-none');
            logoPlaceholder.classList.remove('d-none');
        });

        logoInput.addEventListener('change', (event) => {
            const [file] = event.target.files;

            if (!file) {
                return;
            }

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }

            previewUrl = URL.createObjectURL(file);
            logoPreview.src = previewUrl;
            logoPreview.classList.remove('d-none');
            logoPlaceholder.classList.add('d-none');
        });
    </script>
@endsection