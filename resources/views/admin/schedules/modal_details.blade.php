<div class="modal fade" id="group-details-modal" tabindex="-1" aria-labelledby="groupDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold" id="groupDetailsModalLabel">
                    <i class="bi bi-info-circle me-2"></i>Detalles del Grupo - <span id="det-group-title" class="text-info"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4">
                {{-- Resumen de la Programación --}}
                <div class="schedule-summary-box mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <span class="schedule-text-muted small text-uppercase fw-bold d-block">Código de Programación</span>
                        <span id="det-op-code" class="fw-bold fs-6 text-primary"></span>
                    </div>
                    <div>
                        <span class="schedule-text-muted small text-uppercase fw-bold d-block">Fecha de Servicio</span>
                        <span id="det-op-date" class="fw-bold fs-6 schedule-text-strong"></span>
                    </div>
                    <div>
                        <span class="schedule-text-muted small text-uppercase fw-bold d-block">Zona / Turno</span>
                        <span id="det-op-zone-shift" class="fw-semibold schedule-text-strong"></span>
                    </div>
                    <div>
                        <span class="schedule-text-muted small text-uppercase fw-bold d-block">Estado</span>
                        <span id="det-op-status"></span>
                    </div>
                </div>

                {{-- Sección 1: Personal Asignado --}}
                <div class="card schedule-table-card border-0 shadow-sm overflow-hidden mb-4">
                    <div class="details-section-assigned d-flex align-items-center">
                        <i class="bi bi-people-fill me-2 fs-5"></i>
                        <span class="fw-bold">Personal Asignado</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="schedule-table-thead small text-uppercase">
                                <tr>
                                    <th style="width: 30%;">ROL</th>
                                    <th style="width: 70%;">NOMBRE</th>
                                </tr>
                            </thead>
                            <tbody id="det-crews-body">
                                <tr>
                                    <td colspan="2" class="text-center py-3 schedule-text-muted">Cargando personal asignado...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Sección 2: Historial de Cambios --}}
                <div class="card schedule-table-card border-0 shadow-sm overflow-hidden mb-2">
                    <div class="details-section-history d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-clock-history me-2 fs-5"></i>
                            <span class="fw-bold">Historial de Cambios</span>
                        </div>
                        <span id="det-history-count" class="badge bg-secondary-subtle text-secondary-emphasis border">0 cambios</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="schedule-table-thead small text-uppercase">
                                <tr>
                                    <th style="width: 18%;">FECHA</th>
                                    <th style="width: 15%;">TIPO</th>
                                    <th style="width: 22%;">ANTERIOR</th>
                                    <th style="width: 22%;">NUEVO</th>
                                    <th style="width: 23%;">MOTIVO</th>
                                </tr>
                            </thead>
                            <tbody id="det-history-body">
                                <tr>
                                    <td colspan="5" class="text-center py-4 schedule-text-muted">
                                        <i class="bi bi-info-circle me-1"></i> No se registran modificaciones para esta programación.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2 px-4 justify-content-between">
                <a href="#" id="det-op-full-link" class="btn btn-outline-primary px-3">
                    <i class="bi bi-file-earmark-bar-graph me-1"></i> Ver Detalle Completo (Planificado vs Ejecutado)
                </a>
                <button type="button" class="btn btn-danger px-4" data-bs-dismiss="modal">
                    <i class="bi bi-x me-1"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
