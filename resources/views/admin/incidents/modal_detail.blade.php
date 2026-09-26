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

                            <dt class="col-sm-5 text-muted">Estado actual:</dt>
                            <dd class="col-sm-7" id="detail-status">-</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row mb-0">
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
                    <h6 class="fw-bold text-dark mb-1">Descripción reportada:</h6>
                    <div class="p-3 bg-light rounded border text-muted" id="detail-description">-</div>
                </div>

                <div class="mb-3" id="detail-photo-container" hidden>
                    <h6 class="fw-bold text-dark mb-1">Fotografía de evidencia:</h6>
                    <div class="text-center p-2 bg-light rounded border">
                        <img src="" id="detail-photo-img" class="img-fluid rounded" style="max-height: 250px;" alt="Evidencia">
                    </div>
                </div>

                <hr>

                {{-- Formulario para cambiar el estado con trazabilidad (Fila 7 / N° 10) --}}
                <div class="card border-primary-subtle bg-light mb-0">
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
            <div class="modal-footer">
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
            const detailStatus = document.getElementById('detail-status');
            const detailZone = document.getElementById('detail-zone');
            const detailVehicle = document.getElementById('detail-vehicle');
            const detailGps = document.getElementById('detail-gps');
            const detailDesc = document.getElementById('detail-description');
            const photoContainer = document.getElementById('detail-photo-container');
            const photoImg = document.getElementById('detail-photo-img');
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
                    detailStatus.textContent = button.dataset.statusLabel || '-';
                    detailZone.textContent = button.dataset.zone || '-';
                    detailVehicle.textContent = button.dataset.vehicle || '-';
                    detailDesc.textContent = button.dataset.description || '-';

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
                });
            }
        });
    </script>
@endpush
