<div class="modal fade" id="incident-register-modal" tabindex="-1" aria-labelledby="incident-register-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content crud-modal">
            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true">
                        <i class="bi bi-exclamation-triangle"></i>
                    </span>
                    <div>
                        <h2 class="modal-title" id="incident-register-modal-title">Registrar nueva incidencia</h2>
                        <p class="crud-modal-description">Reporte rápido de incidencia operativa para personal en campo y supervisión</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="{{ route('admin.incidents.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="inc-type" class="form-label">Tipo de incidencia <span class="text-danger">*</span></label>
                            <select id="inc-type" name="incident_type_id" class="form-select" required>
                                <option value="">-- Seleccionar del catálogo --</option>
                                @foreach ($incidentTypes as $type)
                                    <option value="{{ $type->id }}" data-urgency="{{ $type->suggested_urgency }}">
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="inc-urgency" class="form-label">Nivel de urgencia <span class="text-danger">*</span></label>
                            <select id="inc-urgency" name="urgency" class="form-select" required>
                                <option value="baja">Baja</option>
                                <option value="media" selected>Media</option>
                                <option value="alta">Alta</option>
                                <option value="critica">Crítica</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="inc-zone" class="form-label">Zona o Sector</label>
                            <input type="text" id="inc-zone" name="zone" class="form-control"
                                placeholder="Ej: Zona Norte - Sector 2">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="inc-vehicle" class="form-label">Vehículo asignado</label>
                            <input type="text" id="inc-vehicle" name="vehicle" class="form-control"
                                placeholder="Ej: Compactador #03 (GH-402)">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inc-description" class="form-label">Descripción detallada del suceso <span class="text-danger">*</span></label>
                        <textarea id="inc-description" name="description" class="form-control" rows="3"
                            placeholder="Detalle los hechos observados, causas y situación actual..." required></textarea>
                    </div>

                    <div class="row align-items-center">
                        <div class="col-md-6 mb-3">
                            <label for="inc-photo" class="form-label">Fotografía de evidencia</label>
                            <input type="file" id="inc-photo" name="photo" class="form-control" accept="image/*">
                            <div class="form-text">JPG, PNG o WEBP (máx. 5MB)</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ubicación GPS automática</label>
                            <div class="input-group">
                                <input type="text" id="inc-coords" class="form-control" placeholder="Latitud, Longitud" readonly>
                                <input type="hidden" id="inc-lat" name="latitude">
                                <input type="hidden" id="inc-lng" name="longitude">
                                <button type="button" id="btn-get-gps" class="btn btn-outline-primary" title="Obtener coordenadas actuales">
                                    <i class="bi bi-geo-alt"></i> GPS
                                </button>
                            </div>
                            <div id="gps-status" class="form-text text-muted">Haga clic en GPS para detectar automáticamente</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Registrar incidencia
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            // Auto seleccionar urgencia sugerida al cambiar el tipo
            const typeSelect = document.getElementById('inc-type');
            const urgencySelect = document.getElementById('inc-urgency');

            if (typeSelect && urgencySelect) {
                typeSelect.addEventListener('change', function() {
                    const selected = this.options[this.selectedIndex];
                    const suggested = selected.getAttribute('data-urgency');
                    if (suggested && suggested !== '') {
                        urgencySelect.value = suggested;
                    }
                });
            }

            // GPS automático con geolocalización del navegador
            const btnGps = document.getElementById('btn-get-gps');
            const incCoords = document.getElementById('inc-coords');
            const incLat = document.getElementById('inc-lat');
            const incLng = document.getElementById('inc-lng');
            const gpsStatus = document.getElementById('gps-status');

            if (btnGps) {
                btnGps.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        gpsStatus.textContent = 'La geolocalización no es soportada en este navegador.';
                        return;
                    }
                    gpsStatus.textContent = 'Detectando ubicación...';
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const lat = position.coords.latitude.toFixed(6);
                            const lng = position.coords.longitude.toFixed(6);
                            incLat.value = lat;
                            incLng.value = lng;
                            incCoords.value = `${lat}, ${lng}`;
                            gpsStatus.textContent = 'Ubicación GPS capturada con éxito.';
                            gpsStatus.className = 'form-text text-success';
                        },
                        (error) => {
                            gpsStatus.textContent = 'No se pudo obtener la ubicación GPS (permiso denegado).';
                            gpsStatus.className = 'form-text text-warning';
                        },
                        { enableHighAccuracy: true, timeout: 8000 }
                    );
                });
            }
        });
    </script>
@endpush
