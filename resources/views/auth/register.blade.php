@extends('layouts.admin')

@section('title', __('Crear cuenta'))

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
                        <p class="auth-eyebrow">{{ __('Únete a Japo') }}</p>
                        <h1 class="auth-title">{{ __('Crear una cuenta') }}</h1>
                        <p class="auth-subtitle">{{ __('Completa tus datos para crear tu acceso.') }}</p>
                    </header>

                    <form class="auth-form" method="POST" action="{{ route('register') }}">
                        @csrf

                        <div class="form-group position-relative has-icon-left auth-field">
                            <label class="visually-hidden" for="name">{{ __('Nombre completo') }}</label>
                            <input
                                id="name"
                                type="text"
                                class="form-control form-control-xl auth-input @error('name') is-invalid @enderror"
                                name="name"
                                value="{{ old('name') }}"
                                placeholder="{{ __('Nombre completo') }}"
                                required
                                maxlength="255"
                                autocomplete="name"
                                aria-describedby="name-error">
                            <div class="form-control-icon">
                                <i class="bi bi-person" aria-hidden="true"></i>
                            </div>
                            @error('name')
                                <p id="name-error" class="auth-field-error" role="alert">{{ $message }}</p>
                            @else
                                <p id="name-error" class="auth-field-error" role="alert">
                                    {{ __('Escribe tu nombre para continuar.') }}
                                </p>
                            @enderror
                            <p class="auth-field-success" aria-live="polite">{{ __('Campo completado.') }}</p>
                        </div>

                        <div class="form-group position-relative has-icon-left auth-field">
                            <label class="visually-hidden" for="email">{{ __('Correo electrónico') }}</label>
                            <input
                                id="email"
                                type="email"
                                class="form-control form-control-xl auth-input @error('email') is-invalid @enderror"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="{{ __('Correo electrónico') }}"
                                required
                                maxlength="255"
                                autocomplete="email"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-describedby="email-error">
                            <div class="form-control-icon">
                                <i class="bi bi-envelope" aria-hidden="true"></i>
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
                                required
                                minlength="8"
                                autocomplete="new-password"
                                aria-describedby="password-error">
                            <div class="form-control-icon">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                            </div>
                            @error('password')
                                <p id="password-error" class="auth-field-error" role="alert">{{ $message }}</p>
                            @else
                                <p id="password-error" class="auth-field-error" role="alert">
                                    {{ __('La contraseña debe tener al menos 8 caracteres.') }}
                                </p>
                            @enderror
                            <p class="auth-field-success" aria-live="polite">{{ __('Campo completado.') }}</p>
                        </div>

                        <div class="form-group position-relative has-icon-left auth-field auth-field-confirmation">
                            <label class="visually-hidden" for="password-confirm">{{ __('Confirmar contraseña') }}</label>
                            <input
                                id="password-confirm"
                                type="password"
                                class="form-control form-control-xl auth-input"
                                name="password_confirmation"
                                placeholder="{{ __('Confirmar contraseña') }}"
                                required
                                autocomplete="new-password"
                                aria-describedby="password-confirm-error">
                            <div class="form-control-icon">
                                <i class="bi bi-shield-check" aria-hidden="true"></i>
                            </div>
                            <p id="password-confirm-error" class="auth-field-error" role="alert">
                                {{ __('Confirma tu contraseña para continuar.') }}
                            </p>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg auth-submit">
                            {{ __('Crear cuenta') }}
                        </button>
                    </form>

                    <div class="auth-footer">
                        <p>
                            {{ __('¿Ya tienes una cuenta?') }}
                            <a href="{{ route('login') }}">{{ __('Inicia sesión') }}</a>.
                        </p>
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
