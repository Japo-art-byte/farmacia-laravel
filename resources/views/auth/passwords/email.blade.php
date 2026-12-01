@extends('layouts.admin')

@section('title', __('Recuperar contraseña'))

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
                                <p class="auth-eyebrow">{{ __('Recuperación de acceso') }}</p>
                                <h1 class="auth-title">{{ __('Recupera tu contraseña') }}</h1>
                                <p class="auth-subtitle">
                                    {{ __('Escribe tu correo y la nueva contraseña. Solo se activará cuando un administrador autorice la solicitud.') }}
                                </p>
                            </header>

                            <form class="auth-form" method="POST" action="{{ route('password.email') }}">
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
                                        required
                                        autocomplete="email"
                                        autofocus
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
                                    <label class="visually-hidden" for="password">{{ __('Nueva contraseña') }}</label>
                                    <input
                                        id="password"
                                        type="password"
                                        class="form-control form-control-xl auth-input @error('password') is-invalid @enderror"
                                        name="password"
                                        placeholder="{{ __('Nueva contraseña (mínimo 8 caracteres)') }}"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        aria-describedby="password-error">
                                    <div class="form-control-icon">
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                    </div>
                                    @error('password')
                                        <p id="password-error" class="auth-field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="form-group position-relative has-icon-left auth-field auth-field-confirmation">
                                    <label class="visually-hidden" for="password-confirm">{{ __('Confirmar nueva contraseña') }}</label>
                                    <input
                                        id="password-confirm"
                                        type="password"
                                        class="form-control form-control-xl auth-input @error('password_confirmation') is-invalid @enderror"
                                        name="password_confirmation"
                                        placeholder="{{ __('Confirmar nueva contraseña') }}"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        aria-describedby="password-confirm-error">
                                    <div class="form-control-icon">
                                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                                    </div>
                                    @error('password_confirmation')
                                        <p id="password-confirm-error" class="auth-field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-primary btn-block btn-lg auth-submit">
                                    {{ __('Solicitar cambio de contraseña') }}
                                </button>
                            </form>

                            <div class="auth-footer">
                                <p>
                                    <a href="{{ route('login') }}">
                                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Volver a iniciar sesión') }}
                                    </a>
                                </p>
                            </div>
                        </div>
                    </main>
                </div>

                <div class="col-lg-7 d-none d-lg-block">
                    <aside id="auth-right" aria-label="{{ __('Recuperación segura de cuenta en Japo') }}">
                        <div class="auth-visual-content">
                            <span class="auth-visual-kicker">
                                <i class="bi bi-shield-check" aria-hidden="true"></i>
                                {{ __('Seguridad de tu cuenta') }}
                            </span>
                            <h2>{{ __('Vuelve a tu farmacia con seguridad.') }}</h2>
                            <p>{{ __('Te ayudaremos a recuperar el acceso de manera sencilla y segura.') }}</p>
                        </div>
                    </aside>
                </div>
            </div>
@endsection
