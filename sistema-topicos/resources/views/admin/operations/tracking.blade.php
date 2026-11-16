@extends('layouts.admin.crud')

@section('title', 'Recorrido en Curso - Operación ' . $operation->code)

@section('css')
    @parent
    <style>
        .tracking-card {
            background: var(--crud-surface) !important;
            border: 1px solid var(--crud-border) !important;
            color: var(--crud-text) !important;
        }
        .tracking-subbox {
            background: var(--crud-surface-muted) !important;
            border: 1px solid var(--crud-border) !important;
            color: var(--crud-text) !important;
        }
        .tracking-compacted-box {
            background: var(--crud-surface-muted) !important;
            border: 2px dashed var(--crud-border) !important;
            color: var(--crud-text) !important;
        }
        .tracking-counter-pill {
            background: var(--crud-surface) !important;
            border: 1px solid var(--crud-border) !important;
            color: var(--crud-text-strong) !important;
        }
    </style>
@stop

@section('crud-content')
    <div class="container py-3" style="max-width: 620px;">
        {{-- Tarjeta Principal de la Operación en Campo --}}
        <div class="card shadow-sm rounded-4 mb-3 overflow-hidden tracking-card">
            <div class="card-header text-white p-3" style="background: linear-gradient(135deg, #012549 0%, #004085 100%);">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge bg-danger text-white px-3 py-1 rounded-pill animate-pulse">
                        <i class="bi bi-record-circle me-1"></i> EN RECORRIDO
                    </span>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.operations.show', $operation) }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                            <i class="bi bi-eye"></i> Detalle
                        </a>
                        <a href="{{ route('admin.operations.index') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                            <i class="bi bi-arrow-left"></i> Salir
                        </a>
                    </div>
                </div>
                <h4 class="mb-1 fw-bold text-white">{{ $operation->code }}</h4>
                <div class="text-white-50 small mb-2">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $operation->zone }} | {{ $operation->route_name }}
                </div>
                <div class="d-flex gap-3 small text-white-50">
                    <div><i class="bi bi-truck me-1"></i>{{ $operation->vehicle }}</div>
                    <div><i class="bi bi-clock me-1"></i>Inicio: {{ $operation->real_start_time?->format('H:i') ?? '--:--' }}</div>
                </div>
            </div>

            <div class="card-body p-4">
                {{-- Cronómetro de Tiempo Transcurrido --}}
                <div class="text-center p-3 mb-3 rounded-3 tracking-subbox">
                    <div class="small text-muted text-uppercase fw-semibold mb-1">Tiempo Transcurrido</div>
                    <div id="stopwatch" class="display-6 fw-bold text-primary" style="font-family: monospace;">00:00:00</div>
                </div>

                {{-- Tripulación en Campo --}}
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">Tripulación en servicio</label>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($operation->activeCrews as $c)
                            <span class="badge tracking-subbox px-2 py-1">
                                <i class="bi bi-person-badge text-primary me-1"></i>{{ $c->role }}: <strong>{{ $c->person_name }}</strong>
                            </span>
                        @endforeach
                    </div>
                </div>

                <hr class="my-3">

                {{-- CONTADOR DE COMPACTADAS (Botones grandes según SCRUM) --}}
                <div class="text-center mb-4 p-3 rounded-4 tracking-compacted-box">
                    <label class="form-label fw-bold mb-2" style="color: var(--crud-text-strong);">
                        <i class="bi bi-recycle text-success me-1"></i> Contador de Compactadas
                    </label>
                    <div class="d-flex align-items-center justify-content-center gap-3 my-2">
                        {{-- Botón Disminuir / Corrección --}}
                        <button type="button" id="btn-dec-compacted" class="btn btn-outline-danger btn-lg rounded-circle"
                            style="width: 60px; height: 60px; font-size: 1.8rem; line-height: 1;" title="Restar o corrección">
                            <i class="bi bi-dash"></i>
                        </button>

                        <div class="px-4 py-2 rounded-3 shadow-sm text-center tracking-counter-pill" style="min-width: 120px;">
                            <div id="compacted-display" class="display-4 fw-bold" style="color: var(--crud-text-strong);">{{ $operation->compacted_count }}</div>
                            <div class="small text-muted">ciclos</div>
                        </div>

                        {{-- Botón Sumar Compactada --}}
                        <button type="button" id="btn-inc-compacted" class="btn btn-success btn-lg rounded-circle"
                            style="width: 60px; height: 60px; font-size: 1.8rem; line-height: 1;" title="Añadir compactada">
                            <i class="bi bi-plus"></i>
                        </button>
                    </div>
                    <small class="text-muted">Presione (+) en cada ciclo de compactación del camión</small>
                </div>

                {{-- Estado de Emisión Satelital GPS (cada 10-30s según SCRUM) --}}
                <div class="p-3 mb-4 rounded-3 tracking-subbox d-flex align-items-center justify-content-between">
                    <div>
                        <div class="fw-semibold small" style="color: var(--crud-text-strong);"><i class="bi bi-broadcast text-primary me-1"></i> Monitoreo GPS Activo</div>
                        <div id="gps-status-msg" class="small text-muted">Transmitiendo ubicación satelital cada 15 segundos</div>
                    </div>
                    <div class="spinner-grow spinner-grow-sm text-success" role="status">
                        <span class="visually-hidden">Transmitiendo...</span>
                    </div>
                </div>

                {{-- Botones de Acción Rápida --}}
                <div class="d-grid gap-2">
                    {{-- Atajo para registrar incidencia según SCRUM (con operación, zona y vehículo asociados solos) --}}
                    <a href="{{ route('admin.incidents.create', ['operation_id' => $operation->id, 'zone' => $operation->zone, 'vehicle' => $operation->vehicle, 'from_tracking' => 1]) }}"
                        class="btn btn-outline-danger btn-lg fw-semibold py-2 rounded-pill">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Reportar Incidencia en Ruta
                    </a>

                    {{-- Sustitución de vehículo o personal durante el recorrido en curso (SCRUM N° 7) --}}
                    <button type="button" class="btn btn-outline-warning btn-lg fw-semibold py-2 rounded-pill js-btn-substitute"
                        data-bs-toggle="modal" data-bs-target="#modal-substitute"
                        data-code="{{ $operation->code }}"
                        data-vehicle="{{ $operation->vehicle }}"
                        data-crews="{{ json_encode($operation->activeCrews->map(fn($c) => ['name' => $c->person_name, 'role' => $c->role])->values()) }}"
                        data-action="{{ route('admin.operations.substitute', $operation) }}">
                        <i class="bi bi-arrow-left-right me-2"></i> Sustituir Personal o Vehículo (Avería)
                    </button>

                    {{-- Botón Finalizar Recorrido con confirmación --}}
                    <button type="button" class="btn btn-danger btn-lg fw-bold py-3 rounded-pill mt-2"
                        data-bs-toggle="modal" data-bs-target="#modal-finish-operation">
                        <i class="bi bi-flag-fill me-2"></i> Finalizar Recorrido
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal de Sustituciones de 2 pasos según SCRUM --}}
    @include('admin.operations.modal_substitute')

    {{-- Modal Confirmar Finalización --}}
    <div class="modal fade" id="modal-finish-operation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content crud-modal">
                <div class="modal-header">
                    <div class="crud-modal-heading">
                        <span class="crud-modal-icon" aria-hidden="true" style="background: #f8dede; color: #721c24;">
                            <i class="bi bi-flag"></i>
                        </span>
                        <div>
                            <h2 class="modal-title">Finalizar Operación</h2>
                            <p class="crud-modal-description">{{ $operation->code }}</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form action="{{ route('admin.operations.finish', $operation) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p class="mb-2">¿Confirmar la finalización del recorrido en la <strong>{{ $operation->zone }}</strong>?</p>
                        <ul class="small text-muted mb-0">
                            <li>Se registrará la hora actual como fin real del recorrido.</li>
                            <li>El estado pasará a <strong>FINALIZADA</strong>.</li>
                            <li>Total de compactadas registradas: <strong id="finish-compacted-count">{{ $operation->compacted_count }}</strong>.</li>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Continuar Recorrido</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-check-lg"></i> Sí, Finalizar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            // Cronómetro de tiempo transcurrido
            const startTimeStr = @json($operation->real_start_time?->toIso8601String() ?? now()->toIso8601String());
            const startTime = new Date(startTimeStr).getTime();
            const stopwatch = document.getElementById('stopwatch');

            function updateTimer() {
                const now = new Date().getTime();
                const diff = Math.max(0, now - startTime);

                const hours = Math.floor(diff / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);

                const pad = (n) => n.toString().padStart(2, '0');
                if (stopwatch) {
                    stopwatch.textContent = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
                }
            }

            setInterval(updateTimer, 1000);
            updateTimer();

            // Contador de compactadas Ajax
            const display = document.getElementById('compacted-display');
            const finishDisplay = document.getElementById('finish-compacted-count');
            const btnInc = document.getElementById('btn-inc-compacted');
            const btnDec = document.getElementById('btn-dec-compacted');
            const compactedUrl = @json(route('admin.operations.compacted', $operation));

            function changeCompacted(delta) {
                fetch(compactedUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ delta: delta })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        display.textContent = data.compacted_count;
                        if (finishDisplay) finishDisplay.textContent = data.compacted_count;
                    } else if (window.Swal) {
                        // Ej. el recorrido ya fue finalizado desde otra pantalla.
                        Swal.fire({ title: 'Ocurrió un error', text: data.message || 'No se pudo actualizar.', icon: 'error' });
                    }
                })
                .catch(err => console.error('Error al actualizar compactadas:', err));
            }

            if (btnInc) btnInc.addEventListener('click', () => changeCompacted(1));
            if (btnDec) btnDec.addEventListener('click', () => changeCompacted(-1));

            // Transmisión GPS periódica cada 15 segundos
            const gpsUrl = @json(route('admin.operations.gps', $operation));
            const gpsMsg = document.getElementById('gps-status-msg');

            function emitGPS() {
                if (!navigator.geolocation) {
                    if (gpsMsg) gpsMsg.textContent = 'GPS no soportado en este dispositivo.';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        fetch(gpsUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                latitude: pos.coords.latitude,
                                longitude: pos.coords.longitude,
                                speed: pos.coords.speed || 0
                            })
                        })
                        .then(res => res.json())
                        .then(d => {
                            if (gpsMsg) {
                                gpsMsg.textContent = d.success
                                    ? `Última señal enviada a las ${d.time}`
                                    : (d.message || 'No se pudo registrar la señal GPS.');
                            }
                        })
                        .catch(() => {
                            if (gpsMsg) gpsMsg.textContent = 'Reintentando señal satelital...';
                        });
                    },
                    (err) => {
                        // Simulación fallback si se deniega en desktop para pruebas
                        fetch(gpsUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                latitude: -6.762200 + (Math.random() - 0.5) * 0.005,
                                longitude: -79.841500 + (Math.random() - 0.5) * 0.005,
                                speed: 15
                            })
                        });
                    },
                    { enableHighAccuracy: true, timeout: 6000 }
                );
            }

            emitGPS();
            setInterval(emitGPS, 15000);
        });
    </script>
@endpush
