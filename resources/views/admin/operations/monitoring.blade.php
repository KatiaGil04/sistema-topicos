@extends('layouts.admin.crud')

@section('title', 'Monitoreo en Tiempo Real - Proyecto RSU')

@section('css')
    @parent
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        .monitoring-layout {
            display: flex;
            height: calc(100vh - 140px);
            margin: 0 1.5rem 1rem;
            background: #fff;
            border: 1px solid #e1e5e9;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
        }

        .monitoring-sidebar {
            width: 360px;
            min-width: 320px;
            background: #f8fafc;
            border-right: 1px solid #e1e5e9;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .monitoring-map-container {
            flex: 1;
            position: relative;
        }

        #monitoring-map {
            width: 100%;
            height: 100%;
        }

        .op-active-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.85rem;
            margin-bottom: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .op-active-card:hover, .op-active-card.selected {
            border-color: #012549;
            box-shadow: 0 2px 8px rgba(1,37,73,0.1);
            transform: translateX(2px);
        }

        .live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #28a745;
            display: inline-block;
            margin-right: 6px;
            animation: pulse-dot 1.5s infinite;
        }

        @keyframes pulse-dot {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.4); opacity: 0.5; }
            100% { transform: scale(1); opacity: 1; }
        }

        @media (max-width: 991.98px) {
            .monitoring-layout {
                flex-direction: column;
                height: auto;
            }
            .monitoring-sidebar {
                width: 100%;
                max-height: 350px;
            }
            #monitoring-map {
                min-height: 450px;
            }
        }
    </style>
@stop

@section('crud-content')
    <div class="px-4 pt-3 pb-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: #012549;">
                <i class="bi bi-broadcast text-danger me-2"></i>Monitoreo en Tiempo Real
            </h4>
            <p class="text-muted small mb-0">Supervisión satelital en vivo de operaciones y vehículos activos en campo</p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-success-subtle text-success border border-success px-3 py-2 d-flex align-items-center">
                <span class="live-dot"></span> Polling automático cada 10s
            </span>
            <a href="{{ route('admin.operations.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Operación del día
            </a>
        </div>
    </div>

    <div class="monitoring-layout">
        {{-- Panel Lateral de Filtros y Operaciones Activas --}}
        <div class="monitoring-sidebar p-3">
            <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase mb-1">Buscar vehículo o zona</label>
                <input type="text" id="map-search" class="form-control form-control-sm" placeholder="Filtrar en mapa...">
            </div>

            <h6 class="fw-bold text-dark mb-2 small text-uppercase">
                Unidades en Recorrido (<span id="active-count">{{ $activeOperations->count() }}</span>)
            </h6>

            <div id="operations-list" class="overflow-auto pe-1">
                @forelse ($activeOperations as $op)
                    @php
                        $lastGps = $op->gpsPoints->first();
                    @endphp
                    <div class="op-active-card js-card-op"
                        data-id="{{ $op->id }}"
                        data-code="{{ $op->code }}"
                        data-vehicle="{{ $op->vehicle }}"
                        data-zone="{{ $op->zone }}"
                        data-lat="{{ $lastGps?->latitude ?? -12.046374 }}"
                        data-lng="{{ $lastGps?->longitude ?? -77.042793 }}"
                        data-compacted="{{ $op->compacted_count }}"
                        data-detail="{{ route('admin.operations.show', $op) }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-primary">{{ $op->code }}</span>
                            <span class="badge bg-primary-subtle text-primary small">{{ $op->compacted_count }} compactadas</span>
                        </div>
                        <div class="small fw-semibold text-dark"><i class="bi bi-truck text-muted me-1"></i>{{ $op->vehicle }}</div>
                        <div class="small text-muted mb-2"><i class="bi bi-geo-alt text-danger me-1"></i>{{ $op->zone }}</div>
                        <div class="d-flex justify-content-between align-items-center text-muted small pt-1 border-top">
                            <span><i class="bi bi-clock me-1"></i>Desde: {{ $op->real_start_time?->format('H:i') ?? '--:--' }}</span>
                            <a href="{{ route('admin.operations.show', $op) }}" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                Detalle <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="text-center p-4 text-muted bg-white rounded border">
                        <i class="bi bi-info-circle fs-3 d-block mb-2 text-secondary"></i>
                        No hay operaciones en recorrido actualmente.
                        <div class="mt-2">
                            <a href="{{ route('admin.operations.index') }}" class="btn btn-sm btn-primary">
                                Ver programaciones
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Mapa a Pantalla Completa --}}
        <div class="monitoring-map-container">
            <div id="monitoring-map"></div>
        </div>
    </div>
@stop

@push('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        window._AdminLTE_Ready(() => {
            // Inicializar mapa centrado en Lima / coordenadas de las operaciones
            const map = L.map('monitoring-map').setView([-12.046374, -77.042793], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const markers = {};
            const pollingUrl = @json(route('admin.operations.gps-polling'));

            // Icono personalizado para camión
            const truckIcon = L.divIcon({
                className: 'custom-truck-marker',
                html: '<div style="background: #012549; color: #fff; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.3); border: 2px solid #fff;"><i class="bi bi-truck" style="font-size: 16px;"></i></div>',
                iconSize: [34, 34],
                iconAnchor: [17, 17],
                popupAnchor: [0, -20]
            });

            // Cargar marcadores iniciales desde el DOM
            document.querySelectorAll('.js-card-op').forEach(card => {
                const id = card.dataset.id;
                const lat = parseFloat(card.dataset.lat);
                const lng = parseFloat(card.dataset.lng);
                const code = card.dataset.code;
                const vehicle = card.dataset.vehicle;
                const zone = card.dataset.zone;
                const compacted = card.dataset.compacted;
                const detailUrl = card.dataset.detail;

                if (!isNaN(lat) && !isNaN(lng)) {
                    const marker = L.marker([lat, lng], { icon: truckIcon }).addTo(map);
                    marker.bindPopup(`
                        <div style="min-width: 200px;">
                            <h6 style="color: #012549; font-weight: bold; margin-bottom: 4px;">${code}</h6>
                            <div style="font-size: 12px; color: #475569; margin-bottom: 2px;"><strong>Vehículo:</strong> ${vehicle}</div>
                            <div style="font-size: 12px; color: #475569; margin-bottom: 2px;"><strong>Zona:</strong> ${zone}</div>
                            <div style="font-size: 12px; color: #004085; font-weight: 600; margin-bottom: 8px;"><strong>Compactadas:</strong> ${compacted}</div>
                            <a href="${detailUrl}" class="btn btn-sm btn-primary w-100" style="font-size: 12px; padding: 3px 8px;">Ver detalle</a>
                        </div>
                    `);

                    markers[id] = marker;

                    card.addEventListener('click', () => {
                        map.flyTo([lat, lng], 15);
                        marker.openPopup();
                        document.querySelectorAll('.js-card-op').forEach(c => c.classList.remove('selected'));
                        card.classList.add('selected');
                    });
                }
            });

            // Polling periódico cada 10 segundos según SCRUM
            function pollGPS() {
                fetch(pollingUrl)
                    .then(res => res.json())
                    .then(data => {
                        if (data.operations) {
                            data.operations.forEach(op => {
                                if (markers[op.id]) {
                                    markers[op.id].setLatLng([op.lat, op.lng]);
                                }
                            });
                        }
                    })
                    .catch(err => console.error('Error en polling de GPS:', err));
            }

            setInterval(pollGPS, 10000);
        });
    </script>
@endpush
