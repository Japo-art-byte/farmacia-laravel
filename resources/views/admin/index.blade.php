@extends('layouts.admin')

@section('title', 'Panel de control')

@section('content')
    @php
        $maxEmpleadosSucursal = max((int) $sucursales->max('empleados_count'), 1);
        $porcentajePersonalActivo = $stats['empleados'] > 0
            ? (int) round(($stats['empleadosActivos'] / $stats['empleados']) * 100)
            : 0;
    @endphp

    <div class="dashboard-shell">
        <section class="dashboard-hero mb-4">
            <div class="dashboard-hero-glow" aria-hidden="true"></div>
            <div class="row align-items-center g-4 position-relative">
                <div class="col-lg-8">
                    <span class="dashboard-eyebrow">
                        <i class="bi bi-stars"></i>
                        CENTRO DE OPERACIONES
                    </span>
                    <h1 class="dashboard-hero-title">
                        Hola, {{ auth()->user()->name }}
                    </h1>
                    <p class="dashboard-hero-copy">
                        Una vista clara de tu farmacia, tu equipo y cada punto de atención.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="dashboard-hero-tag">
                            <i class="bi bi-calendar3"></i>
                            {{ now()->format('d/m/Y') }}
                        </span>
                        @can('ajustes.ver')
                            @if (filled($ajuste?->nombre))
                                <span class="dashboard-hero-tag">
                                    <i class="bi bi-capsule"></i>
                                    {{ $ajuste->nombre }}
                                </span>
                            @else
                                <a class="dashboard-hero-tag dashboard-hero-tag-link" href="{{ route('admin.ajustes.index') }}">
                                    <i class="bi bi-exclamation-circle"></i>
                                    Completa los datos de tu farmacia
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dashboard-hero-summary">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <span class="dashboard-summary-label">PERSONAL ACTIVO</span>
                                <div class="dashboard-summary-value">{{ $stats['empleadosActivos'] }}</div>
                            </div>
                            <span class="dashboard-summary-icon"><i class="bi bi-person-check"></i></span>
                        </div>
                        <div class="dashboard-summary-track" role="progressbar"
                            aria-label="Porcentaje de personal activo"
                            aria-valuenow="{{ $porcentajePersonalActivo }}" aria-valuemin="0" aria-valuemax="100">
                            <span style="width: {{ $porcentajePersonalActivo }}%"></span>
                        </div>
                        <div class="d-flex justify-content-between dashboard-summary-foot">
                            <span>{{ $porcentajePersonalActivo }}% de la plantilla</span>
                            <span>{{ $stats['empleadosInactivos'] }} inactivos</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3 mb-4" aria-label="Indicadores principales">
            @can('usuarios.ver')
                <div class="col-sm-6 col-xl-3">
                    <a class="dashboard-stat-card" href="{{ route('admin.users.index') }}">
                        <span class="dashboard-stat-icon stat-icon-cyan"><i class="bi bi-people"></i></span>
                        <span class="dashboard-stat-label">Cuentas de usuario</span>
                        <span class="dashboard-stat-value">{{ number_format($stats['usuarios']) }}</span>
                        <span class="dashboard-stat-foot">Identidades con acceso al sistema <i class="bi bi-arrow-up-right"></i></span>
                    </a>
                </div>
            @endcan
            @can('empleados.ver')
                <div class="col-sm-6 col-xl-3">
                    <a class="dashboard-stat-card" href="{{ route('admin.empleados.index') }}">
                        <span class="dashboard-stat-icon stat-icon-green"><i class="bi bi-person-vcard"></i></span>
                        <span class="dashboard-stat-label">Equipo registrado</span>
                        <span class="dashboard-stat-value">{{ number_format($stats['empleados']) }}</span>
                        <span class="dashboard-stat-foot">{{ number_format($stats['empleadosActivos']) }} activos · {{ number_format($stats['empleadosInactivos']) }} inactivos <i class="bi bi-arrow-up-right"></i></span>
                    </a>
                </div>
            @endcan
            @can('sucursales.ver')
                <div class="col-sm-6 col-xl-3">
                    <a class="dashboard-stat-card" href="{{ route('admin.sucursales.index') }}">
                        <span class="dashboard-stat-icon stat-icon-purple"><i class="bi bi-shop"></i></span>
                        <span class="dashboard-stat-label">Sucursales activas</span>
                        <span class="dashboard-stat-value">{{ number_format($stats['sucursalesActivas']) }}<small> / {{ number_format($stats['sucursales']) }}</small></span>
                        <span class="dashboard-stat-foot">Puntos de atención habilitados <i class="bi bi-arrow-up-right"></i></span>
                    </a>
                </div>
            @endcan
            @can('roles.ver')
                <div class="col-sm-6 col-xl-3">
                    <a class="dashboard-stat-card" href="{{ route('admin.roles.index') }}">
                        <span class="dashboard-stat-icon stat-icon-orange"><i class="bi bi-shield-lock"></i></span>
                        <span class="dashboard-stat-label">Roles y permisos</span>
                        <span class="dashboard-stat-value">{{ number_format($stats['roles']) }}</span>
                        <span class="dashboard-stat-foot">{{ number_format($stats['permisos']) }} permisos disponibles <i class="bi bi-arrow-up-right"></i></span>
                    </a>
                </div>
            @endcan
        </section>

        <section class="row g-3 mb-4">
            @can('sucursales.ver')
            <div class="col-xl-7">
                <div class="card dashboard-panel h-100">
                    <div class="card-body p-4">
                        <div class="dashboard-section-heading">
                            <div>
                                <span class="dashboard-section-kicker">RED DE ATENCIÓN</span>
                                <h2 class="dashboard-section-title">Sucursales</h2>
                            </div>
                            <a class="dashboard-section-link" href="{{ route('admin.sucursales.index') }}">
                                Ver todas <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                        @forelse ($sucursales as $sucursal)
                            @php
                                $anchoSucursal = (int) round(($sucursal->empleados_count / $maxEmpleadosSucursal) * 100);
                                $porcentajeActivosSucursal = $sucursal->empleados_count > 0
                                    ? (int) round(($sucursal->empleados_activos_count / $sucursal->empleados_count) * 100)
                                    : 0;
                            @endphp
                            <div class="dashboard-branch-row">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div class="min-w-0">
                                        <div class="dashboard-row-title text-truncate">{{ $sucursal->nombre }}</div>
                                        <div class="dashboard-row-meta text-truncate">{{ $sucursal->direccion }}</div>
                                    </div>
                                    <span @class([
                                        'dashboard-status',
                                        'is-active' => $sucursal->estado,
                                        'is-inactive' => ! $sucursal->estado,
                                    ])>
                                        {{ $sucursal->estado ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </div>
                                <div class="dashboard-branch-track" role="progressbar"
                                    aria-label="Personal registrado en {{ $sucursal->nombre }}"
                                    aria-valuenow="{{ $anchoSucursal }}" aria-valuemin="0" aria-valuemax="100">
                                    <span style="width: {{ $anchoSucursal }}%"></span>
                                </div>
                                <div class="dashboard-row-meta d-flex justify-content-between">
                                    <span>{{ $sucursal->empleados_count }} integrantes · {{ $sucursal->empleados_activos_count }} activos</span>
                                    <span>{{ $porcentajeActivosSucursal }}% activos</span>
                                </div>
                            </div>
                        @empty
                            <div class="dashboard-empty-state">
                                <span class="dashboard-empty-icon"><i class="bi bi-shop-window"></i></span>
                                <strong>Aún no hay sucursales</strong>
                                <span>Registra tu primer punto de atención para comenzar.</span>
                                <a href="{{ route('admin.sucursales.index') }}">Crear sucursal <i class="bi bi-arrow-right"></i></a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endcan

            @can('roles.ver')
            <div class="col-xl-5">
                <div class="card dashboard-panel h-100">
                    <div class="card-body p-4">
                        <div class="dashboard-section-heading">
                            <div>
                                <span class="dashboard-section-kicker">CONTROL DE ACCESO</span>
                                <h2 class="dashboard-section-title">Roles del sistema</h2>
                            </div>
                            <a class="dashboard-section-link" href="{{ route('admin.roles.index') }}">
                                Administrar <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                        @forelse ($roles as $role)
                            <div class="dashboard-role-row">
                                <span class="dashboard-role-icon"><i class="bi bi-shield-check"></i></span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="dashboard-row-title text-truncate">{{ $role->name }}</div>
                                    <div class="dashboard-row-meta">{{ $role->permissions_count }} permisos</div>
                                </div>
                                <span class="dashboard-role-users">
                                    <i class="bi bi-person"></i> {{ $role->users_count }}
                                </span>
                            </div>
                        @empty
                            <div class="dashboard-empty-state dashboard-empty-compact">
                                <span class="dashboard-empty-icon"><i class="bi bi-shield-lock"></i></span>
                                <strong>Sin roles configurados</strong>
                                <span>Crea roles para organizar los accesos del equipo.</span>
                                <a href="{{ route('admin.roles.index') }}">Configurar roles <i class="bi bi-arrow-right"></i></a>
                            </div>
                        @endforelse

                        @if ($stats['roles'] > $roles->count())
                            <div class="dashboard-more-note">
                                + {{ $stats['roles'] - $roles->count() }} roles más
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endcan
        </section>

        <section class="row g-3">
            @can('empleados.ver')
            <div class="col-xl-7">
                <div class="card dashboard-panel h-100">
                    <div class="card-body p-4">
                        <div class="dashboard-section-heading">
                            <div>
                                <span class="dashboard-section-kicker">MOVIMIENTOS RECIENTES</span>
                                <h2 class="dashboard-section-title">Últimas incorporaciones</h2>
                            </div>
                            <a class="dashboard-section-link" href="{{ route('admin.empleados.index') }}">
                                Ver equipo <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                        @forelse ($empleadosRecientes as $empleado)
                            <div class="dashboard-employee-row">
                                <span class="dashboard-avatar">
                                    {{ mb_strtoupper(mb_substr($empleado->nombres, 0, 1).mb_substr($empleado->apellidos, 0, 1)) }}
                                </span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="dashboard-row-title text-truncate">{{ $empleado->nombres }} {{ $empleado->apellidos }}</div>
                                    <div class="dashboard-row-meta text-truncate">{{ $empleado->profesion }} · {{ $empleado->sucursal->nombre }}</div>
                                </div>
                                <div class="text-end">
                                    <span @class([
                                        'dashboard-status',
                                        'is-active' => $empleado->estado === 'activo',
                                        'is-inactive' => $empleado->estado !== 'activo',
                                    ])>
                                        {{ ucfirst($empleado->estado) }}
                                    </span>
                                    <div class="dashboard-row-meta mt-1">{{ $empleado->created_at->format('d/m/Y') }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="dashboard-empty-state">
                                <span class="dashboard-empty-icon"><i class="bi bi-person-plus"></i></span>
                                <strong>Tu equipo empieza aquí</strong>
                                <span>Los nuevos empleados aparecerán en este espacio.</span>
                                <a href="{{ route('admin.empleados.index') }}">Agregar empleado <i class="bi bi-arrow-right"></i></a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endcan

            @can('ajustes.ver')
            <div class="col-xl-5">
                <div class="card dashboard-panel dashboard-settings-panel h-100">
                    <div class="card-body p-4">
                        <div class="dashboard-section-heading">
                            <div>
                                <span class="dashboard-section-kicker">IDENTIDAD DEL NEGOCIO</span>
                                <h2 class="dashboard-section-title">Configuración</h2>
                            </div>
                            <a class="dashboard-section-link" href="{{ route('admin.ajustes.index') }}" aria-label="Editar configuración">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </div>

                        @if ($ajuste)
                            <div class="dashboard-setting-name">
                                <span class="dashboard-setting-logo"><i class="bi bi-capsule"></i></span>
                                <div class="min-w-0">
                                    <div class="dashboard-row-title text-truncate">{{ $ajuste->nombre }}</div>
                                    <div class="dashboard-row-meta text-truncate">{{ $ajuste->descripcion ?: 'Tu farmacia, lista para crecer.' }}</div>
                                </div>
                            </div>
                            <div class="dashboard-setting-list">
                                <div><i class="bi bi-geo-alt"></i><span>{{ $ajuste->direccion }}</span></div>
                                <div><i class="bi bi-telephone"></i><span>{{ $ajuste->telefono }}</span></div>
                                <div><i class="bi bi-envelope"></i><span>{{ $ajuste->email }}</span></div>
                                <div><i class="bi bi-currency-exchange"></i><span>Moneda: {{ $ajuste->divisa }}</span></div>
                                @if (filled($ajuste->web))
                                    <div><i class="bi bi-globe2"></i><span>{{ $ajuste->web }}</span></div>
                                @endif
                            </div>
                            <a class="dashboard-settings-cta" href="{{ route('admin.ajustes.index') }}">
                                Revisar datos del negocio <i class="bi bi-arrow-up-right"></i>
                            </a>
                        @else
                            <div class="dashboard-setup-callout">
                                <span class="dashboard-setup-icon"><i class="bi bi-magic"></i></span>
                                <strong>Personaliza tu centro de operaciones</strong>
                                <span>Agrega el nombre, contacto y moneda de tu farmacia para completar el panel.</span>
                                <a href="{{ route('admin.ajustes.index') }}" class="btn btn-primary">
                                    Configurar farmacia <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endcan
        </section>
    </div>
@endsection