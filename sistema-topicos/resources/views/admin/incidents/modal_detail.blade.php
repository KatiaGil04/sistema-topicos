<div class="modal fade" id="incident-detail-modal" tabindex="-1" aria-labelledby="incident-detail-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content crud-modal">
            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true">
                        <i class="bi bi-info-circle"></i>
                    </span>
                    <div>
                        <h2 class="modal-title" id="incident-detail-modal-title">Detalle de la Incidencia</h2>
                        <p class="crud-modal-description" id="detail-code-heading">Consulta completa y actualización de estado</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 text-muted">Tipo:</dt>
                            <dd class="col-sm-7 fw-bold" id="detail-type">-</dd>

                            <dt class="col-sm-5 text-muted">Urgencia:</dt>
                            <dd class="col-sm-7" id="detail-urgency">-</dd>

                            <dt class="col-sm-5 text-muted">Fecha y hora:</dt>
                            <dd class="col-sm-7" id="detail-reported-at">-</dd>

                            <dt class="col-sm-5 text-muted">Reportado por:</dt>
                            <dd class="col-sm-7" id="detail-reporter">-</dd>

                            <dt class="col-sm-5 text-muted">Estado actual:</dt>
                            <dd class="col-sm-7" id="detail-status">-</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 text-muted">Operación:</dt>
                            <dd class="col-sm-7" id="detail-operation">-</dd>

                            <dt class="col-sm-5 text-muted">Zona / Sector:</dt>
                            <dd class="col-sm-7" id="detail-zone">-</dd>

                            <dt class="col-sm-5 text-muted">Vehículo:</dt>
                            <dd class="col-sm-7" id="detail-vehicle">-</dd>

                            <dt class="col-sm-5 text-muted">Ubicación GPS:</dt>
                            <dd class="col-sm-7" id="detail-gps">-</dd>
                        </dl>
                    </div>
                </div>

                <div class="mb-3">
                    <h6 class="fw-bold mb-1" style="color: var(--crud-text-strong);">Descripción reportada:</h6>
                    <div class="p-3 rounded border" style="background: var(--crud-surface-muted); border-color: var(--crud-border) !important; color: var(--crud-text);" id="detail-description">-</div>
                </div>

                <div class="mb-3" id="detail-photo-container" hidden>
                    <h6 class="fw-bold mb-1" style="color: var(--crud-text-strong);">Fotografía de evidencia:</h6>
                    <div class="text-center p-2 rounded border" style="background: var(--crud-surface-muted); border-color: var(--crud-border) !important;">
                        <img src="" id="detail-photo-img" class="img-fluid rounded" style="max-height: 250px;" alt="Evidencia">
                    </div>
                </div>

                {{-- Historial de Trazabilidad en el Modal --}}
                <div class="mb-3">
                    <h6 class="fw-bold mb-2" style="color: var(--crud-text-strong);">
                        <i class="bi bi-clock-history me-1"></i> Historial de atención y trazabilidad
                    </h6>
                    <div class="table-responsive rounded border" style="border-color: var(--crud-border) !important;">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead style="background: var(--crud-thead-bg); color: var(--crud-thead-text);">
                                <tr>
                                    <th>Fecha / Hora</th>
                                    <th>Estado</th>
                                    <th>Comentario</th>
                                    <th>Usuario</th>
                                </tr>
                            </thead>
                            <tbody id="detail-histories-body">
                                <tr><td colspan="4" class="text-center text-muted py-2">Cargando historial...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <hr>

                {{-- Formulario para cambiar el estado con trazabilidad (Fila 7 / N° 10) --}}
                <div class="card border-primary-subtle mb-0" style="background: var(--crud-surface-muted);">
                    <div class="card-body">
                        <h6 class="fw-bold text-primary mb-2">
                            <i class="bi bi-arrow-repeat me-1"></i> Actualizar estado de atención y trazabilidad
                        </h6>
                        <form id="incident-status-form" action="" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="row align-items-end">
                                <div class="col-md-4 mb-2 mb-md-0">
                                    <label for="update-status-select" class="form-label small fw-semibold">Nuevo estado <span class="text-danger">*</span></label>
                                    <select id="update-status-select" name="status" class="form-select form-select-sm" required>
                                        <option value="abierta">Abierta</option>
                                        <option value="en_atencion">En atención</option>
                                        <option value="resuelta">Resuelta</option>
                                        <option value="cerrada">Cerrada</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <label for="update-status-comment" class="form-label small fw-semibold">Comentario o acción realizada</label>
                                    <input type="text" id="update-status-comment" name="comment" class="form-control form-control-sm"
                                        placeholder="Ej: Se envió cuadrilla de auxilio mecánico...">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="bi bi-check2"></i> Guardar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <a href="#" id="detail-full-page-link" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-map me-1"></i> Ver ficha completa y mapa
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const detailModal = document.getElementById('incident-detail-modal');
            const codeHeading = document.getElementById('detail-code-heading');
            const detailType = document.getElementById('detail-type');
            const detailUrgency = document.getElementById('detail-urgency');
            const detailReportedAt = document.getElementById('detail-reported-at');
            const detailReporter = document.getElementById('detail-reporter');
            const detailOperation = document.getElementById('detail-operation');
            const detailStatus = document.getElementById('detail-status');
            const detailZone = document.getElementById('detail-zone');
            const detailVehicle = document.getElementById('detail-vehicle');
            const detailGps = document.getElementById('detail-gps');
            const detailDesc = document.getElementById('detail-description');
            const photoContainer = document.getElementById('detail-photo-container');
            const photoImg = document.getElementById('detail-photo-img');
            const historiesBody = document.getElementById('detail-histories-body');
            const fullPageLink = document.getElementById('detail-full-page-link');
            const statusForm = document.getElementById('incident-status-form');
            const statusSelect = document.getElementById('update-status-select');

            if (detailModal) {
                detailModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    if (!button) return;

                    const code = button.dataset.code || '';
                    codeHeading.textContent = `Incidencia ${code}`;
                    detailType.textContent = button.dataset.type || '-';
                    detailUrgency.textContent = button.dataset.urgency || '-';
                    detailReportedAt.textContent = button.dataset.reportedAt || '-';
                    if (detailReporter) detailReporter.textContent = button.dataset.reporter || 'Operador de campo';
                    detailStatus.textContent = button.dataset.statusLabel || '-';
                    detailZone.textContent = button.dataset.zone || '-';
                    detailVehicle.textContent = button.dataset.vehicle || '-';
                    detailDesc.textContent = button.dataset.description || '-';

                    if (detailOperation) {
                        const opCode = button.dataset.operationCode;
                        const opUrl = button.dataset.operationUrl;
                        if (opCode && opUrl) {
                            detailOperation.innerHTML = `<a href="${opUrl}" class="fw-bold text-primary text-decoration-none"><i class="bi bi-link-45deg"></i> ${opCode}</a>`;
                        } else {
                            detailOperation.textContent = 'No vinculada';
                        }
                    }

                    const showUrl = button.dataset.showUrl || '';
                    if (fullPageLink && showUrl) {
                        fullPageLink.href = showUrl;
                    }

                    const lat = button.dataset.lat;
                    const lng = button.dataset.lng;
                    if (lat && lng) {
                        detailGps.innerHTML = `<a href="https://maps.google.com/?q=${lat},${lng}" target="_blank" class="text-primary text-decoration-none"><i class="bi bi-geo-alt-fill text-danger"></i> ${lat}, ${lng}</a>`;
                    } else {
                        detailGps.textContent = 'Sin GPS registrado';
                    }

                    const photo = button.dataset.photo;
                    if (photo && photo !== '') {
                        photoImg.src = photo;
                        photoContainer.hidden = false;
                    } else {
                        photoContainer.hidden = true;
                    }

                    statusForm.action = button.dataset.updateUrl || '';
                    statusSelect.value = button.dataset.status || 'abierta';

                    // Cargar trazabilidad vía AJAX desde show()
                    if (historiesBody && showUrl) {
                        historiesBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-2">Cargando trazabilidad...</td></tr>';
                        fetch(showUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(r => r.json())
                            .then(data => {
                                if (data.histories && data.histories.length > 0) {
                                    historiesBody.innerHTML = data.histories.map(h => `
                                        <tr>
                                            <td>${h.date}</td>
                                            <td><span class="badge bg-secondary-subtle text-secondary-emphasis border">${h.from} → ${h.to}</span></td>
                                            <td>${h.comment}</td>
                                            <td>${h.user}</td>
                                        </tr>
                                    `).join('');
                                } else {
                                    historiesBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-2">Sin movimientos registrados.</td></tr>';
                                }
                            })
                            .catch(() => {
                                historiesBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-2">No se pudo cargar el historial.</td></tr>';
                            });
                    }
                });
            }
        });
    </script>
@endpush
