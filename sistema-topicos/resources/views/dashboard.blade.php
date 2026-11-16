@extends('adminlte::page')

@section('title', 'Inicio | Proyecto RSU')

@section('content_header')
    <h1 class="fs-3 mb-0">Bienvenido, {{ auth()->user()->name }}</h1>
@stop

@section('content')
    <p class="text-secondary mb-4">
        Sistema informático para la gestión del recojo de residuos sólidos.
        Usa el menú lateral o los accesos rápidos para empezar.
    </p>

    <div class="row g-3">
        @foreach ([
            ['Colores', 'admin.vehicle-colors.index', 'bi-palette'],
            ['Marcas', 'admin.brands.index', 'bi-tag'],
            ['Modelos', 'admin.brand-models.index', 'bi-wrench'],
            ['Tipos de vehículo', 'admin.vehicle-types.index', 'bi-truck-front'],
            ['Vehículos', 'admin.vehicles.index', 'bi-truck-front-fill'],
        ] as [$label, $route, $icon])
            <div class="col-6 col-md-4 col-xl">
                <a href="{{ route($route) }}" class="card h-100 text-center text-decoration-none">
                    <div class="card-body py-4">
                        <i class="bi {{ $icon }} fs-1 text-primary" aria-hidden="true"></i>
                        <div class="mt-2 fw-semibold">{{ $label }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@stop
