@extends('layouts.admin')

@section('title', __('Iniciar sesión'))

@section('content')
    <div class="row g-0 min-vh-100 auth-layout">
        <div class="col-12 col-lg-5">
            <main id="auth-left">
                <div class="auth-content">
                    <a class="auth-brand" href="{{ url('/') }}" aria-label="Japo">
                        <img src="{{ asset('assets/static/images/japo-koi.png') }}" alt="" width="56" height="56">
                        <span>Japo</span>
                    </a>

                    <header class="auth-heading">
                        <p class="auth-eyebrow">{{ __('Acceso seguro') }}</p>
                        <h1 class="auth-title">{{ __('Iniciar sesión') }}</h1>
                        <p class="auth-subtitle">{{ __('Ingresa con los datos de tu cuenta.') }}</p>
                    </header>

                    <form class="auth-form" method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="form-group position-relative has-icon-left auth-field">
                            <label class="visually-hidden" for="email">{{ __('Correo electrónico') }}</label>
                            <input
                                id="email"
                                type="email"
                                class="form-control form-control-xl auth-input @error('email') is-invalid @enderror"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="{{ __('Correo electrónico') }}"
                                placeholder="{{ __('Correo electrónico') }}"
                                required
                                autocomplete="email"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-describedby="email-error">
                            <div class="form-control-icon">
                                <i class="bi bi-person" aria-hidden="true"></i>
                            </div>
                            @error('email')
                                <p id="email-error" class="auth-field-error" role="alert">{{ $message }}</p>
                            @else
                                <p id="email-error" class="auth-field-error" role="alert">
                                    {{ __('Escribe una dirección de correo electrónico válida.') }}
                                </p>
                            @enderror
                            <p class="auth-field-success" aria-live="polite">{{ __('Correo electrónico válido.') }}</p>
                        </div>

                        <div class="form-group position-relative has-icon-left auth-field">
                            <label class="visually-hidden" for="password">{{ __('Contraseña') }}</label>
                            <input
                                id="password"
                                type="password"
                                class="form-control form-control-xl auth-input @error('password') is-invalid @enderror"
                                name="password"
                                placeholder="{{ __('Contraseña') }}"
                                placeholder="{{ __('Contraseña') }}"
                                required
                                autocomplete="current-password"
                                aria-describedby="password-error">
                            <div class="form-control-icon">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                            </div>
                            @error('password')
                                <p id="password-error" class="auth-field-error" role="alert">{{ $message }}</p>
                            @else
                                <p id="password-error" class="auth-field-error" role="alert">
                                    {{ __('Este campo es obligatorio.') }}
                                </p>
                            @enderror
                            <p class="auth-field-success" aria-live="polite">{{ __('Campo completado.') }}</p>
                        </div>

                        @if (Route::has('password.request'))
                            <div class="auth-forgot">
                                <a href="{{ route('password.request') }}">{{ __('¿Olvidaste tu contraseña?') }}</a>
                            </div>
                        @endif

                        <div class="form-check auth-remember">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remember"
                                id="remember"
                                {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label" for="remember">
                                {{ __('Mantener sesión iniciada') }}
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg auth-submit">
                            {{ __('Iniciar sesión') }}
                        </button>
                    </form>

                    <div class="auth-footer">
                        @if (Route::has('register'))
                            <p>
                                {{ __('¿No tienes una cuenta?') }}
                                <a href="{{ route('register') }}">{{ __('Regístrate') }}</a>.
                            </p>
                        @endif
                    </div>
                </div>
            </main>
        </div>

        <div class="col-lg-7 d-none d-lg-block">
            <aside id="auth-right" aria-label="{{ __('Japo, plataforma para gestionar tu farmacia') }}">
                <div class="auth-visual-content">
                    <span class="auth-visual-kicker">
                        <i class="bi bi-heart-pulse" aria-hidden="true"></i>
                        {{ __('Cuidado que conecta') }}
                    </span>
                    <h2>{{ __('Tu farmacia, en buenas manos.') }}</h2>
                    <p>{{ __('Un espacio seguro y sencillo para gestionar tu día a día.') }}</p>
                </div>
            </aside>
        </div>
    </div>
@endsection
