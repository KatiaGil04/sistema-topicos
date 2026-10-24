@extends('layouts.admin.crud')

@section('title', 'Monitoreo en Tiempo Real - Proyecto RSU')

@section('css')
    @parent
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        .monitoring-layout {
            display: flex;
            height: calc(100vh - 160px);
            margin: 0 2.5rem 1.5rem;
            background: var(--crud-surface);
            border: 1px solid var(--crud-border);
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: var(--crud-shadow);
        }

        .monitoring-sidebar {
            width: 360px;
            min-width: 320px;
            background: var(--crud-surface-muted);
            border-right: 1px solid var(--crud-border);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            color: var(--crud-text);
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
            background: var(--crud-surface);
            border: 1px solid var(--crud-border);
            border-radius: 8px;
            padding: 0.85rem;
            margin-bottom: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--crud-text);
        }

        .op-active-card:hover, .op-active-card.selected {
            border-color: var(--crud-focus);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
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
                margin: 0 1rem 1rem;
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
    <x-admin.crud-header
        title="Monitoreo en tiempo real"
        description="Supervisión satelital en vivo de operaciones, compactadoras y cuadrillas activas en campo"
        button-text="Operación del día"
        button-route="{{ route('admin.operations.index') }}"
    />

    <div class="monitoring-layout">
        {{-- Panel Lateral de Filtros y Operaciones Activas --}}
        <div class="monitoring-sidebar p-3">
            <div class="mb-3">
                <label class="form-label small fw-bold text-uppercase mb-1" style="color: var(--crud-text-muted);">Buscar vehículo o zona</label>
                <input type="text" id="map-search" class="form-control form-control-sm" placeholder="Filtrar en mapa..."
                    style="background-color: var(--crud-input-bg); border-color: var(--crud-border); color: var(--crud-text);">
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0 small text-uppercase" style="color: var(--crud-text-strong);">
                    Unidades en Recorrido (<span id="active-count">{{ $activeOperations->count() }}</span>)
                </h6>
                <span class="badge bg-success-subtle text-success border border-success d-inline-flex align-items-center" style="font-size: 0.7rem;">
                    <span class="live-dot"></span> Polling 10s
                </span>
            </div>

            <div id="operations-list" class="overflow-auto pe-1">
                @forelse ($activeOperations as $op)
                    @php
                        $lastGps = $op->gpsPoints->first();
                        $zonePolygon = $op->getZonePolygon() ?? [];
                        $gpsPoints = $op->gpsPoints->sortBy('recorded_at')->map(fn($p) => [(float)$p->latitude, (float)$p->longitude])->values();
                        $minsWithoutSignal = $op->getMinutesSinceLastGps();
                        $hasSignalWarning = $minsWithoutSignal !== null && $minsWithoutSignal >= 10;
                    @endphp
                    <div class="op-active-card js-card-op"
                        data-id="{{ $op->id }}"
                        data-code="{{ $op->code }}"
                        data-vehicle="{{ $op->vehicle }}"
                        data-zone="{{ $op->zone }}"
                        data-lat="{{ $lastGps?->latitude ?? -6.7622 }}"
                        data-lng="{{ $lastGps?->longitude ?? -79.8415 }}"
                        data-compacted="{{ $op->compacted_count }}"
                        data-polygon="{{ json_encode($zonePolygon) }}"
                        data-gps="{{ json_encode($gpsPoints) }}"
                        data-detail="{{ route('admin.operations.show', $op) }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold" style="color: var(--crud-focus);">{{ $op->code }}</span>
                            <span class="badge bg-primary-subtle text-primary small">{{ $op->compacted_count }} compactadas</span>
                        </div>
                        <div class="small fw-semibold" style="color: var(--crud-text-strong);"><i class="bi bi-truck text-muted me-1"></i>{{ $op->vehicle }}</div>
                        <div class="small mb-2" style="color: var(--crud-text-muted);"><i class="bi bi-geo-alt text-danger me-1"></i>{{ $op->zone }}</div>

                        @if ($hasSignalWarning)
                            <div class="mb-2">
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle small px-2 py-1">
                                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Sin señal hace {{ $minsWithoutSignal }} min
                                </span>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center small pt-1" style="border-top: 1px solid var(--crud-border); color: var(--crud-text-muted);">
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
            // Inicializar mapa centrado en José Leonardo Ortiz, Chiclayo
            const map = L.map('monitoring-map').setView([-6.7622, -79.8415], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const markers = {};
            let activeZoneLayer = null;
            let activeTrajectoryLayer = null;
            const pollingUrl = @json(route('admin.operations.gps-polling'));

            // Icono personalizado para camión
            const truckIcon = L.divIcon({
                className: 'custom-truck-marker',
                html: '<div style="background: #012549; color: #fff; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.3); border: 2px solid #fff;"><i class="bi bi-truck" style="font-size: 16px;"></i></div>',
                iconSize: [34, 34],
                iconAnchor: [17, 17],
                popupAnchor: [0, -20]
            });

            // Función para dibujar la zona y trayectoria de una operación
            function focusOperation(card, lat, lng, marker) {
                // Limpiar capas previas de zona y ruta
                if (activeZoneLayer) {
                    map.removeLayer(activeZoneLayer);
                    activeZoneLayer = null;
                }
                if (activeTrajectoryLayer) {
                    map.removeLayer(activeTrajectoryLayer);
                    activeTrajectoryLayer = null;
                }

                // Dibujar polígono de la zona si existe
                try {
                    const polygonData = JSON.parse(card.dataset.polygon || '[]');
                    if (Array.isArray(polygonData) && polygonData.length >= 3) {
                        activeZoneLayer = L.polygon(polygonData, {
                            color: '#012549',
                            fillColor: '#3b82f6',
                            fillOpacity: 0.18,
                            weight: 2
                        }).addTo(map);
                        activeZoneLayer.bindTooltip(`Zona: ${card.dataset.zone}`, { sticky: true });
                    }
                } catch (e) {
                    console.warn('Error al dibujar polígono:', e);
                }

                // Dibujar trayectoria GPS realizada
                try {
                    const trajectory = JSON.parse(card.dataset.gps || '[]');
                    if (Array.isArray(trajectory) && trajectory.length > 1) {
                        activeTrajectoryLayer = L.polyline(trajectory, {
                            color: '#dc3545',
                            weight: 4,
                            opacity: 0.85,
                            dashArray: '6, 6'
                        }).addTo(map);
                    }
                } catch (e) {
                    console.warn('Error al dibujar trayectoria:', e);
                }

                if (activeZoneLayer) {
                    map.fitBounds(activeZoneLayer.getBounds(), { padding: [40, 40] });
                } else {
                    map.flyTo([lat, lng], 15);
                }

                if (marker) {
                    marker.openPopup();
                }

                document.querySelectorAll('.js-card-op').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            }

            // Cargar marcadores iniciales desde el DOM
            const cards = document.querySelectorAll('.js-card-op');
            cards.forEach((card, index) => {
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
                        focusOperation(card, lat, lng, marker);
                    });

                    // Seleccionar la primera operación activa al inicio
                    if (index === 0) {
                        focusOperation(card, lat, lng, marker);
                    }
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
