@extends('adminlte::page')

@section('title', 'Inicio | Proyecto RSU')

@php
    use App\Models\Incident;
    use App\Models\Operation;
    use App\Models\Personnel;
    use App\Models\Vehicle;
    use App\Support\PermissionRegistry;
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();

    // Pantalla principal de cada grupo de permisos (Avance 01: accesos rápidos según los permisos del usuario).
    $groupRoutes = [
        'colors' => 'admin.vehicle-colors.index',
        'brands' => 'admin.brands.index',
        'brandmodels' => 'admin.brand-models.index',
        'vehicletypes' => 'admin.vehicle-types.index',
        'vehicles' => 'admin.vehicles.index',
        'maintenances' => 'admin.maintenances.index',
        'employeetypes' => 'admin.personnel-types.index',
        'employees' => 'admin.personnel.index',
        'contracttypes' => 'admin.contract-types.index',
        'contracts' => 'admin.contracts.index',
        'attendances' => 'admin.attendances.index',
        'vacations' => 'admin.vacations.index',
        'shifts' => 'admin.shifts.index',
        'zones' => 'admin.zones.index',
        'holidays' => 'admin.holidays.index',
        'employeegroups' => 'admin.personnel-groups.index',
        'scheduling' => 'admin.schedules.index',
        'dashboard' => 'admin.schedules.dashboard',
        'reasons' => 'admin.change-reasons.index',
        'scheduling-changes' => 'admin.schedule-changes.index',
        'operations' => 'admin.operations.index',
        'incidents' => 'admin.incidents.index',
        'incidenttypes' => 'admin.incident-types.index',
        'users' => 'admin.users.index',
        'usertypes' => 'admin.user-types.index',
    ];

    $modules = collect(PermissionRegistry::MODULES)
        ->map(function (array $module) use ($groupRoutes, $user) {
            $module['links'] = collect($module['groups'])
                ->filter(fn ($g) => isset($groupRoutes[$g['key']]) && Route::has($groupRoutes[$g['key']]) && $user->can("{$g['key']}.view"))
                ->map(fn ($g) => ['label' => $g['label'], 'icon' => $g['icon'], 'url' => route($groupRoutes[$g['key']])])
                ->values();

            return $module;
        })
        ->filter(fn ($module) => $module['links']->isNotEmpty())
        ->values();

    // Funcionalidades principales (como en la guía); cada una enlaza a su módulo si el usuario tiene permiso.
    $feature = fn (string $label, string $icon, string $color, string $ability, string $route) => [
        'label' => $label, 'icon' => $icon, 'color' => $color,
        'url' => $user->can($ability) && Route::has($route) ? route($route) : null,
    ];
    $features = [
        $feature('Gestión de Personal', 'bi bi-people-fill', '#1976d2', 'employees.view', 'admin.personnel.index'),
        $feature('Control de Vehículos', 'bi bi-truck', '#0288d1', 'vehicles.view', 'admin.vehicles.index'),
        $feature('Planificación de Rutas', 'bi bi-signpost-split-fill', '#f9a825', 'scheduling.view', 'admin.schedules.index'),
        $feature('Seguimiento de Asistencia', 'bi bi-clock-fill', '#2e7d32', 'attendances.view', 'admin.attendances.index'),
        $feature('Gestión de Contratos', 'bi bi-file-earmark-text-fill', '#c62828', 'contracts.view', 'admin.contracts.index'),
        $feature('Control de Vacaciones', 'bi bi-umbrella-fill', '#6a1b9a', 'vacations.view', 'admin.vacations.index'),
        $feature('Zonas de Recolección', 'bi bi-map-fill', '#00897b', 'zones.view', 'admin.zones.index'),
        $feature('Recorridos en Tiempo Real', 'bi bi-broadcast', '#e65100', 'operations.view', 'admin.operations.monitoring'),
    ];

    // Información general del día (cada indicador solo si el usuario puede ver ese módulo).
    $stats = [];
    if ($user->can('scheduling.view') || $user->can('operations.view')) {
        $today = Operation::whereDate('date', today())->where('status', '!=', Operation::STATUS_CANCELLED);
        $stats[] = ['label' => 'Programaciones de hoy', 'value' => (clone $today)->count(), 'icon' => 'bi-calendar-check', 'bg' => '#1976d2',
            'url' => $user->can('operations.view') ? route('admin.operations.index') : route('admin.schedules.index')];
        $stats[] = ['label' => 'En recorrido', 'value' => (clone $today)->where('status', Operation::STATUS_IN_PROGRESS)->count(), 'icon' => 'bi-truck', 'bg' => '#0288d1',
            'url' => $user->can('operations.view') ? route('admin.operations.monitoring') : null];
        $stats[] = ['label' => 'Finalizadas hoy', 'value' => (clone $today)->where('status', Operation::STATUS_FINISHED)->count(), 'icon' => 'bi-check-circle', 'bg' => '#2e7d32', 'url' => null];
    }
    if ($user->can('employees.view')) {
        $stats[] = ['label' => 'Personal activo', 'value' => Personnel::active()->count(), 'icon' => 'bi-people', 'bg' => '#5e35b1', 'url' => route('admin.personnel.index')];
    }
    if ($user->can('vehicles.view')) {
        $stats[] = ['label' => 'Vehículos activos', 'value' => Vehicle::active()->count(), 'icon' => 'bi-truck-front', 'bg' => '#0d1b3d', 'url' => route('admin.vehicles.index')];
    }
    if ($user->can('incidents.view')) {
        $stats[] = ['label' => 'Incidencias abiertas', 'value' => Incident::whereIn('status', ['abierta', 'en_atencion'])->count(), 'icon' => 'bi-exclamation-triangle', 'bg' => '#e65100', 'url' => route('admin.incidents.index')];
    }
@endphp

@section('css')
    <style>
        .welcome-hero {
            background: linear-gradient(135deg, #0d1b3d 0%, #12407a 55%, #1976d2 100%);
            border-radius: .9rem;
            color: #fff;
            padding: 1.75rem 1.5rem;
            text-align: center;
            box-shadow: 0 .5rem 1.25rem rgba(13, 27, 61, .18);
        }
        .welcome-hero h1 { font-size: 1.65rem; font-weight: 700; margin-bottom: .35rem; }
        .welcome-hero .welcome-sub { opacity: .92; font-weight: 500; }
        .welcome-hero .welcome-hint { font-size: .8rem; opacity: .8; margin-top: .45rem; }
        .welcome-card { border: 0; border-radius: .9rem; overflow: hidden; box-shadow: 0 .25rem .9rem rgba(0, 0, 0, .06); }
        .welcome-card > .card-header { background: #1976d2; color: #fff; font-weight: 600; font-size: .9rem; border: 0; }
        .welcome-figure {
            background: linear-gradient(180deg, #e8f5e9 0%, #f1f8e9 100%);
            border-radius: .75rem;
            display: flex; align-items: flex-end; justify-content: center;
            min-height: 260px; padding: 1rem;
        }
        [data-bs-theme='dark'] .welcome-figure { background: linear-gradient(180deg, #1b2e22 0%, #18261c 100%); }
        .welcome-figure img { max-height: 250px; max-width: 100%; object-fit: contain; }
        .welcome-title { color: #1565c0; font-weight: 700; font-size: 1.35rem; }
        [data-bs-theme='dark'] .welcome-title { color: #64b5f6; }
        .welcome-features { background: var(--bs-tertiary-bg); border-radius: .75rem; padding: .75rem 1rem; }
        .welcome-feature {
            display: flex; align-items: center; gap: .6rem;
            padding: .55rem .4rem; border-radius: .5rem;
            color: var(--bs-body-color); text-decoration: none; font-size: .88rem;
        }
        a.welcome-feature:hover { background: var(--bs-secondary-bg); }
        .welcome-feature i { font-size: 1.15rem; width: 1.4rem; text-align: center; }
        .welcome-feature.is-disabled { opacity: .45; }
        .welcome-tag { border-radius: 2rem; padding: .3rem .75rem; font-weight: 600; font-size: .78rem; color: #fff; }
        .stat-card { border: 0; border-radius: .75rem; color: #fff; text-decoration: none; overflow: hidden; position: relative; }
        .stat-card .stat-value { font-size: 1.9rem; font-weight: 700; line-height: 1; }
        .stat-card .stat-label { font-size: .8rem; opacity: .95; }
        .stat-card .stat-icon { position: absolute; right: .75rem; bottom: .35rem; font-size: 2.4rem; opacity: .25; }
        .stat-card:hover { filter: brightness(1.05); color: #fff; }
        .module-link { border: 0; border-radius: .75rem; box-shadow: 0 .15rem .6rem rgba(0, 0, 0, .05); text-decoration: none; }
        .module-link:hover { box-shadow: 0 .35rem .9rem rgba(0, 0, 0, .1); transform: translateY(-1px); }
    </style>
@stop

@section('content')
    <div class="welcome-hero mb-4">
        <h1><i class="bi bi-star-fill text-warning me-2" aria-hidden="true"></i>¡Bienvenido al Sistema RSU, {{ $user->name }}!</h1>
        <div class="welcome-sub">Sistema de Gestión de Residuos Sólidos Urbanos – Chiclayo Limpia</div>
        <div class="welcome-hint">
            <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>Utiliza el menú lateral para navegar entre los módulos del sistema
            · {{ now()->locale('es')->translatedFormat('l d \d\e F \d\e Y') }}
        </div>
    </div>

    <div class="card welcome-card mb-4">
        <div class="card-header"><i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>Sistema de Gestión de Residuos Sólidos Urbanos</div>
        <div class="card-body p-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5 text-center">
                    <div class="welcome-figure">
                        <img src="{{ asset('imagenes/persona_basura.png') }}" alt="Personal de recolección de Chiclayo Limpia">
                    </div>
                    <span class="badge bg-primary mt-3 px-3 py-2"><i class="bi bi-building me-1" aria-hidden="true"></i>Gobierno Local</span>
                </div>
                <div class="col-lg-7">
                    <div class="welcome-title mb-2"><i class="bi bi-building me-2" aria-hidden="true"></i>Municipalidad Provincial de Chiclayo</div>
                    <p class="text-secondary mb-3">
                        Sistema integral para la gestión eficiente del recojo de residuos sólidos de la ciudad: planifica los
                        recorridos de recolección, administra al personal y la flota, y sigue en tiempo real el trabajo de los
                        camiones para mejorar la calidad del servicio hacia la comunidad chiclayana.
                    </p>
                    <div class="welcome-features mb-3">
                        <div class="row g-1">
                            @foreach ($features as $feature)
                                <div class="col-sm-6">
                                    @if ($feature['url'])
                                        <a href="{{ $feature['url'] }}" class="welcome-feature">
                                            <i class="{{ $feature['icon'] }}" style="color: {{ $feature['color'] }}" aria-hidden="true"></i>{{ $feature['label'] }}
                                        </a>
                                    @else
                                        <span class="welcome-feature is-disabled" title="No tienes permiso para este módulo">
                                            <i class="{{ $feature['icon'] }}" style="color: {{ $feature['color'] }}" aria-hidden="true"></i>{{ $feature['label'] }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="welcome-tag" style="background:#2e7d32"><i class="bi bi-leaf-fill me-1" aria-hidden="true"></i>Eco-Friendly</span>
                        <span class="welcome-tag" style="background:#1976d2"><i class="bi bi-recycle me-1" aria-hidden="true"></i>Sostenible</span>
                        <span class="welcome-tag" style="background:#fbc02d;color:#3e2f00"><i class="bi bi-heart-fill me-1" aria-hidden="true"></i>Responsable</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($stats)
        <h2 class="h6 text-uppercase text-secondary fw-bold mb-2">Resumen del día</h2>
        <div class="row g-3 mb-4">
            @foreach ($stats as $stat)
                <div class="col-6 col-md-4 col-xl-2">
                    @php($tag = $stat['url'] ? 'a' : 'div')
                    <{{ $tag }} @if ($stat['url']) href="{{ $stat['url'] }}" @endif class="card stat-card h-100" style="background: {{ $stat['bg'] }}">
                        <div class="card-body py-3">
                            <div class="stat-value">{{ $stat['value'] }}</div>
                            <div class="stat-label mt-1">{{ $stat['label'] }}</div>
                            <i class="bi {{ $stat['icon'] }} stat-icon" aria-hidden="true"></i>
                        </div>
                    </{{ $tag }}>
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="h6 text-uppercase text-secondary fw-bold mb-2">Accesos rápidos</h2>
    @forelse ($modules as $module)
        <div class="mb-3">
            <div class="small fw-semibold text-secondary mb-2">
                <i class="{{ $module['icon'] }} me-1" aria-hidden="true"></i>{{ $module['module'] }}
            </div>
            <div class="row g-3">
                @foreach ($module['links'] as $link)
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <a href="{{ $link['url'] }}" class="card module-link h-100 text-center">
                            <div class="card-body py-3">
                                <i class="{{ $link['icon'] }} fs-2 text-primary" aria-hidden="true"></i>
                                <div class="mt-2 fw-semibold small text-body">{{ $link['label'] }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="alert alert-info">
            Tu usuario todavía no tiene permisos asignados. Pide al administrador que te habilite los módulos que necesitas.
        </div>
    @endforelse
@stop
