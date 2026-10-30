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

                    <div class="mb-3">
                        <label for="inc-operation" class="form-label">Operación asociada (opcional)</label>
                        <select id="inc-operation" name="operation_id" class="form-select">
                            <option value="">-- Sin operación específica --</option>
                            @if (isset($activeOperations))
                                @foreach ($activeOperations as $opItem)
                                    <option value="{{ $opItem->id }}" data-zone="{{ $opItem->zone }}" data-vehicle="{{ $opItem->vehicle }}">
                                        {{ $opItem->code }} — {{ $opItem->zone }} ({{ $opItem->vehicle }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="inc-zone" class="form-label">Zona o Sector</label>
                            <input type="text" id="inc-zone" name="zone" list="modal-inc-zones" class="form-control"
                                placeholder="Ej: Zona Norte - Sector 2">
                            <datalist id="modal-inc-zones">
                                @if (isset($zones))
                                    @foreach ($zones as $zName)
                                        <option value="{{ $zName }}"></option>
                                    @endforeach
                                @endif
                            </datalist>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="inc-vehicle" class="form-label">Vehículo asignado</label>
                            <input type="text" id="inc-vehicle" name="vehicle" list="modal-inc-vehicles" class="form-control"
                                placeholder="Ej: Compactador #03 (GH-402)">
                            <datalist id="modal-inc-vehicles">
                                @if (isset($vehicles))
                                    @foreach ($vehicles as $vName)
                                        <option value="{{ $vName }}"></option>
                                    @endforeach
                                @endif
                            </datalist>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inc-description" class="form-label">Descripción detallada del suceso <span class="text-danger">*</span></label>
                        <textarea id="inc-description" name="description" class="form-control" rows="3"
                            placeholder="Detalle los hechos observados, causas y situación actual..." required></textarea>
                    </div>

                    <div class="row align-items-center">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fotografía de evidencia</label>
                            <div class="crud-logo-field">
                                <button type="button" id="inc-photo-trigger" class="crud-logo-preview" aria-label="Elegir fotografía" title="Haz clic para seleccionar o arrastra una imagen">
                                    <img id="inc-photo-preview-img" src="" alt="Vista previa de evidencia" hidden>
                                    <i id="inc-photo-placeholder-icon" class="bi bi-camera"></i>
                                </button>
                                <div>
                                    <input type="file" id="inc-photo" name="photo" accept="image/png,image/jpeg,image/webp" class="crud-file-hidden">
                                    <p class="crud-modal-description mb-1">Opcional. JPG, PNG o WEBP, máx. 5 MB.</p>
                                    <button type="button" id="inc-photo-clear" class="btn btn-sm btn-outline-secondary" hidden>
                                        <i class="bi bi-x"></i> Quitar fotografía
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="inc-coords" class="form-label mb-0">Ubicación GPS</label>
                                <button type="button" id="btn-default-gps" class="btn btn-link btn-xs p-0 text-decoration-none" style="font-size: 0.75rem; color: var(--crud-focus);" title="Usar coordenadas céntricas de José Leonardo Ortiz (Chiclayo)">
                                    📍 Usar JLO (Chiclayo)
                                </button>
                            </div>
                            <div class="input-group">
                                <input type="text" id="inc-coords" class="form-control" placeholder="Latitud, Longitud (ej: -6.762200, -79.841500)">
                                <input type="hidden" id="inc-lat" name="latitude">
                                <input type="hidden" id="inc-lng" name="longitude">
                                <button type="button" id="btn-get-gps" class="btn btn-primary" title="Detectar coordenadas GPS automáticamente">
                                    <i class="bi bi-geo-alt-fill" id="btn-gps-icon"></i> <span id="btn-gps-text">GPS</span>
                                </button>
                            </div>
                            <div id="gps-status" class="form-text text-muted">Clic en GPS o ingresa coordenadas manualmente</div>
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
            // Auto rellenar zona y vehículo al elegir operación activa
            const opSelect = document.getElementById('inc-operation');
            const zoneInput = document.getElementById('inc-zone');
            const vehicleInput = document.getElementById('inc-vehicle');
            if (opSelect) {
                opSelect.addEventListener('change', function() {
                    const opt = this.options[this.selectedIndex];
                    if (opt && opt.value) {
                        if (zoneInput && opt.dataset.zone) zoneInput.value = opt.dataset.zone;
                        if (vehicleInput && opt.dataset.vehicle) vehicleInput.value = opt.dataset.vehicle;
                    }
                });
            }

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

            // Subida de imagen estilo Franck (preview, selector oculto y paste)
            const photoInput = document.getElementById('inc-photo');
            const photoTrigger = document.getElementById('inc-photo-trigger');
            const photoImg = document.getElementById('inc-photo-preview-img');
            const photoIcon = document.getElementById('inc-photo-placeholder-icon');
            const photoClear = document.getElementById('inc-photo-clear');
            const modalRegister = document.getElementById('incident-register-modal');

            const showPhoto = (src) => {
                if (src) {
                    photoImg.src = src;
                    photoImg.hidden = false;
                    photoIcon.hidden = true;
                    photoClear.hidden = false;
                } else {
                    photoImg.hidden = true;
                    photoImg.src = '';
                    photoIcon.hidden = false;
                    photoClear.hidden = true;
                    if (photoInput) photoInput.value = '';
                }
            };

            if (photoTrigger && photoInput) {
                photoTrigger.addEventListener('click', () => {
                    if (!photoInput.disabled) photoInput.click();
                });

                photoInput.addEventListener('change', () => {
                    const file = photoInput.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => showPhoto(e.target.result);
                    reader.readAsDataURL(file);
                });

                if (photoClear) {
                    photoClear.addEventListener('click', () => showPhoto(''));
                }
            }

            // Pegar imagen del portapapeles (Ctrl+V)
            if (modalRegister && photoInput) {
                modalRegister.addEventListener('paste', (event) => {
                    const active = document.activeElement;
                    const isTextField = active && (active.tagName === 'TEXTAREA' || (active.tagName === 'INPUT' && active.type === 'text'));
                    if (isTextField || photoInput.disabled) return;

                    const item = Array.from(event.clipboardData?.items || []).find((i) => i.kind === 'file' && i.type.startsWith('image/'));
                    if (!item) return;

                    event.preventDefault();
                    const file = item.getAsFile();
                    if (!file) return;

                    const transfer = new DataTransfer();
                    transfer.items.add(new File([file], `evidencia.${file.type.split('/')[1] || 'png'}`, { type: file.type }));
                    photoInput.files = transfer.files;
                    photoInput.dispatchEvent(new Event('change'));
                });
            }

            // GPS automático con geolocalización y fallbacks inteligentes
            const btnGps = document.getElementById('btn-get-gps');
            const btnGpsIcon = document.getElementById('btn-gps-icon');
            const btnGpsText = document.getElementById('btn-gps-text');
            const btnDefaultGps = document.getElementById('btn-default-gps');
            const incCoords = document.getElementById('inc-coords');
            const incLat = document.getElementById('inc-lat');
            const incLng = document.getElementById('inc-lng');
            const gpsStatus = document.getElementById('gps-status');

            // Actualizar hidden fields al escribir manualmente en inc-coords
            if (incCoords && incLat && incLng) {
                incCoords.addEventListener('input', () => {
                    const val = incCoords.value.trim();
                    const parts = val.split(',');
                    if (parts.length === 2 && !isNaN(parts[0]) && !isNaN(parts[1])) {
                        incLat.value = parseFloat(parts[0]).toFixed(6);
                        incLng.value = parseFloat(parts[1]).toFixed(6);
                        gpsStatus.textContent = '✓ Coordenadas válidas ingresadas manualmente';
                        gpsStatus.className = 'form-text text-success';
                    }
                });
            }

            // Botón rápido: Coordenadas JLO (Chiclayo)
            if (btnDefaultGps && incCoords && incLat && incLng) {
                btnDefaultGps.addEventListener('click', () => {
                    incLat.value = '-6.762200';
                    incLng.value = '-79.841500';
                    incCoords.value = '-6.762200, -79.841500';
                    gpsStatus.textContent = '✓ Ubicación asignada: José Leonardo Ortiz (Chiclayo)';
                    gpsStatus.className = 'form-text text-success';
                });
            }

            // Detección automática por GPS/Wi-Fi
            if (btnGps && incCoords && incLat && incLng && gpsStatus) {
                btnGps.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        gpsStatus.textContent = 'Geolocalización no soportada. Ingrese coordenadas manualmente.';
                        gpsStatus.className = 'form-text text-warning';
                        return;
                    }

                    gpsStatus.textContent = 'Detectando ubicación satelital / red...';
                    gpsStatus.className = 'form-text text-info';
                    btnGps.disabled = true;
                    btnGpsText.textContent = 'Detectando...';
                    if (btnGpsIcon) btnGpsIcon.className = 'spinner-border spinner-border-sm me-1';

                    const restoreBtn = () => {
                        btnGps.disabled = false;
                        btnGpsText.textContent = 'GPS';
                        if (btnGpsIcon) btnGpsIcon.className = 'bi bi-geo-alt-fill';
                    };

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            restoreBtn();
                            const lat = position.coords.latitude.toFixed(6);
                            const lng = position.coords.longitude.toFixed(6);
                            incLat.value = lat;
                            incLng.value = lng;
                            incCoords.value = `${lat}, ${lng}`;
                            gpsStatus.textContent = '✓ Ubicación GPS capturada con éxito.';
                            gpsStatus.className = 'form-text text-success';
                        },
                        (error) => {
                            restoreBtn();
                            let msg = 'No se obtuvo señal GPS en este equipo.';
                            if (error.code === error.PERMISSION_DENIED) {
                                msg = 'Permiso de ubicación denegado en el navegador.';
                            } else if (error.code === error.TIMEOUT) {
                                msg = 'Tiempo de espera agotado.';
                            }
                            gpsStatus.innerHTML = `${msg} <a href="#" id="link-apply-jlo" class="text-decoration-underline ms-1">Usar Chiclayo</a>`;
                            gpsStatus.className = 'form-text text-warning';

                            const applyLink = document.getElementById('link-apply-jlo');
                            if (applyLink) {
                                applyLink.addEventListener('click', (e) => {
                                    e.preventDefault();
                                    btnDefaultGps?.click();
                                });
                            }
                        },
                        { enableHighAccuracy: false, timeout: 5000, maximumAge: 60000 }
                    );
                });
            }
        });
    </script>
@endpush
