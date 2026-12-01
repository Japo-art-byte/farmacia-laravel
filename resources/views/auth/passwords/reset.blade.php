@extends('layouts.admin')

@section('title', __('Restablecer contraseña'))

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
                                <p class="auth-eyebrow">{{ __('Seguridad de la cuenta') }}</p>
                                <h1 class="auth-title">{{ __('Restablecer contraseña') }}</h1>
                                <p class="auth-subtitle">{{ __('Crea una contraseña nueva y segura para tu cuenta.') }}</p>
                            </header>

                            <form class="auth-form" method="POST" action="{{ route('password.update') }}">
                                @csrf
                                <input type="hidden" name="token" value="{{ $token }}">

                                <div class="form-group position-relative has-icon-left auth-field">
                                    <label class="visually-hidden" for="email">{{ __('Correo electrónico') }}</label>
                                    <input
                                        id="email"
                                        type="email"
                                        class="form-control form-control-xl auth-input @error('email') is-invalid @enderror"
                                        name="email"
                                        value="{{ $email ?? old('email') }}"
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
                                    @enderror
                                </div>

                                <div class="form-group position-relative has-icon-left auth-field">
                                    <label class="visually-hidden" for="password">{{ __('Nueva contraseña') }}</label>
                                    <input
                                        id="password"
                                        type="password"
                                        class="form-control form-control-xl auth-input @error('password') is-invalid @enderror"
                                        name="password"
                                        placeholder="{{ __('Nueva contraseña') }}"
                                        required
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
                                    <label class="visually-hidden" for="password-confirm">{{ __('Confirmar contraseña') }}</label>
                                    <input
                                        id="password-confirm"
                                        type="password"
                                        class="form-control form-control-xl auth-input"
                                        name="password_confirmation"
                                        placeholder="{{ __('Confirmar contraseña') }}"
                                        required
                                        autocomplete="new-password">
                                    <div class="form-control-icon">
                                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-block btn-lg auth-submit">
                                    {{ __('Guardar nueva contraseña') }}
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
                    <aside id="auth-right" aria-label="{{ __('Seguridad de la cuenta Japo') }}">
                        <div class="auth-visual-content">
                            <span class="auth-visual-kicker">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                {{ __('Protección de tu cuenta') }}
                            </span>
                            <h2>{{ __('Tu cuenta, siempre protegida.') }}</h2>
                            <p>{{ __('Elige una contraseña segura para mantener protegida la información de tu farmacia.') }}</p>
                        </div>
                    </aside>
                </div>
            </div>
@endsection
