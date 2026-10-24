@extends('layouts.admin.crud')

@section('title', 'Registrar Incidencia en Campo - Móvil')

@section('crud-content')
    <div class="container py-3" style="max-width: 600px;">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-primary text-white py-3 rounded-top-4" style="background-color: #012549 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-bold"><i class="bi bi-shield-exclamation me-2"></i>Registrar Incidencia</h5>
                        <small class="text-white-50">Reporte rápido en campo</small>
                    </div>
                    <a href="{{ route('admin.incidents.index') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('admin.incidents.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- Tipo de incidencia --}}
                    <div class="mb-3">
                        <label for="mobile-inc-type" class="form-label fw-bold text-dark">
                            Tipo de incidencia <span class="text-danger">*</span>
                        </label>
                        <select id="mobile-inc-type" name="incident_type_id" class="form-select form-select-lg" required>
                            <option value="">-- Seleccione del catálogo --</option>
                            @foreach ($incidentTypes as $type)
                                <option value="{{ $type->id }}" data-urgency="{{ $type->suggested_urgency }}">
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Nivel de Urgencia --}}
                    <div class="mb-3">
                        <label for="mobile-inc-urgency" class="form-label fw-bold text-dark">
                            Nivel de urgencia <span class="text-danger">*</span>
                        </label>
                        <select id="mobile-inc-urgency" name="urgency" class="form-select form-select-lg" required>
                            <option value="baja">Baja</option>
                            <option value="media" selected>Media</option>
                            <option value="alta">Alta</option>
                            <option value="critica">Crítica</option>
                        </select>
                    </div>

                    {{-- Zona y Vehículo --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted">Zona / Sector</label>
                            <input type="text" name="zone" list="list-incident-zones" class="form-control"
                                value="{{ request('zone') }}" placeholder="Zona de operación">
                            <datalist id="list-incident-zones">
                                @if (isset($zones))
                                    @foreach ($zones as $z)
                                        <option value="{{ $z->name }}"></option>
                                    @endforeach
                                @endif
                            </datalist>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted">Vehículo</label>
                            <input type="text" name="vehicle" list="list-incident-vehicles" class="form-control"
                                value="{{ request('vehicle') }}" placeholder="Vehículo asignado">
                            <datalist id="list-incident-vehicles">
                                @if (isset($vehicles))
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->code }} ({{ $v->plate_number }})"></option>
                                    @endforeach
                                @endif
                            </datalist>
                        </div>
                    </div>

                    {{-- Descripción --}}
                    <div class="mb-3">
                        <label for="mobile-inc-desc" class="form-label fw-bold text-dark">
                            Descripción de los hechos <span class="text-danger">*</span>
                        </label>
                        <textarea id="mobile-inc-desc" name="description" class="form-control" rows="4"
                            placeholder="Describa brevemente qué ocurrió..." required></textarea>
                    </div>

                    {{-- Foto de evidencia --}}
                    <div class="mb-3">
                        <label for="mobile-inc-photo" class="form-label fw-bold text-dark">
                            <i class="bi bi-camera me-1"></i> Fotografía de evidencia
                        </label>
                        <input type="file" id="mobile-inc-photo" name="photo" class="form-control" accept="image/*" capture="environment">
                        <div class="form-text">Puede tomar una foto directa o adjuntar desde galería.</div>
                    </div>

                    {{-- GPS automático --}}
                    <div class="mb-4 p-3 bg-light rounded-3 border">
                        <label class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-geo-alt-fill text-danger me-1"></i> Ubicación GPS automática
                        </label>
                        <div class="input-group mb-1">
                            <input type="text" id="mobile-coords" class="form-control form-control-sm" placeholder="Coordenadas GPS" readonly>
                            <input type="hidden" id="mobile-lat" name="latitude">
                            <input type="hidden" id="mobile-lng" name="longitude">
                            <button type="button" id="mobile-btn-gps" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-crosshair"></i> Detectar
                            </button>
                        </div>
                        <div id="mobile-gps-msg" class="small text-muted">Detectando ubicación satelital...</div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 py-3 fw-bold rounded-pill" style="background-color: #012549; border-color: #012549;">
                        <i class="bi bi-send-check me-2"></i> Enviar Incidencia
                    </button>
                </form>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            // Auto seleccionar urgencia sugerida
            const typeSel = document.getElementById('mobile-inc-type');
            const urgSel = document.getElementById('mobile-inc-urgency');
            if (typeSel && urgSel) {
                typeSel.addEventListener('change', function() {
                    const opt = this.options[this.selectedIndex];
                    const urg = opt.getAttribute('data-urgency');
                    if (urg && urg !== '') {
                        urgSel.value = urg;
                    }
                });
            }

            // GPS automático inmediato al cargar la pantalla
            const coords = document.getElementById('mobile-coords');
            const latInput = document.getElementById('mobile-lat');
            const lngInput = document.getElementById('mobile-lng');
            const msg = document.getElementById('mobile-gps-msg');
            const btnGps = document.getElementById('mobile-btn-gps');

            function getGPS() {
                if (!navigator.geolocation) {
                    if (msg) msg.textContent = 'GPS no disponible.';
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude.toFixed(6);
                        const lng = pos.coords.longitude.toFixed(6);
                        if (latInput) latInput.value = lat;
                        if (lngInput) lngInput.value = lng;
                        if (coords) coords.value = `${lat}, ${lng}`;
                        if (msg) {
                            msg.textContent = 'Coordenadas capturadas con éxito.';
                            msg.className = 'small text-success fw-bold';
                        }
                    },
                    (err) => {
                        if (msg) {
                            msg.textContent = 'Activa el GPS en tu dispositivo para adjuntar ubicación.';
                            msg.className = 'small text-warning';
                        }
                    },
                    { enableHighAccuracy: true, timeout: 7000 }
                );
            }

            getGPS();
            if (btnGps) {
                btnGps.addEventListener('click', getGPS);
            }
        });
    </script>
@endpush
