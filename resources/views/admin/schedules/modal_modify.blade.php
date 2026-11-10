<div class="modal fade" id="modify-schedule-modal" tabindex="-1" aria-labelledby="modifyScheduleModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold" id="modifyScheduleModalLabel">
                    <i class="bi bi-arrow-repeat me-2"></i>Modificar Programación - <span id="mod-display-code" class="text-light"></span> (<span id="mod-display-date"></span>)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4">
                <p class="text-muted small mb-3">
                    Permite actualizar la programación de un día específico. Se puede cambiar el turno, el vehículo o el personal.
                    <span class="text-danger fw-semibold">Por cada cambio se debe especificar el motivo.</span>
                </p>

                @php
                    $dbReasons = \App\Models\ChangeReason::active()->orderBy('name')->get();
                @endphp

                <div class="row g-3 mb-4">
                    {{-- 0. Cambio de Fecha --}}
                    <div class="col-lg-3 col-md-6">
                        <div class="change-section-card shadow-sm h-100">
                            <div class="change-header-shift d-flex align-items-center" style="background-color: #8b5cf6;">
                                <i class="bi bi-calendar-event me-2"></i>
                                <span>Cambio de Fecha</span>
                            </div>
                            <div class="change-card-body">
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Fecha actual (Antes)</label>
                                    <input type="text" id="mod-current-date" class="form-control form-control-sm" readonly>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Nueva Fecha (Después)</label>
                                    <input type="date" id="mod-new-date" class="form-control form-control-sm">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo predefinido</label>
                                    <select id="mod-date-reason-preset" class="form-select form-select-sm">
                                        <option value="">Seleccione un motivo</option>
                                        @forelse ($dbReasons as $r)
                                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                                        @empty
                                            <option value="Reprogramación">Reprogramación</option>
                                            <option value="Imprevistos">Imprevistos</option>
                                            <option value="Otro">Otro</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo del cambio</label>
                                    <textarea id="mod-date-reason-desc" class="form-control form-control-sm" rows="2" placeholder="Ingrese el motivo o descripción del cambio de fecha"></textarea>
                                </div>
                                <button type="button" id="btn-stage-date" class="btn btn-primary btn-sm w-100 fw-bold">
                                    <i class="bi bi-plus-circle me-1"></i> Agregar cambio
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- 1. Cambio de Turno --}}
                    <div class="col-lg-3 col-md-6">
                        <div class="change-section-card shadow-sm h-100">
                            <div class="change-header-shift d-flex align-items-center">
                                <i class="bi bi-clock-history me-2"></i>
                                <span>Cambio de turno</span>
                            </div>
                            <div class="change-card-body">
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Turno actual</label>
                                    <input type="text" id="mod-current-shift" class="form-control form-control-sm" readonly>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Nuevo Turno</label>
                                    <select id="mod-new-shift" class="form-select form-select-sm">
                                        <option value="">Seleccione un nuevo turno</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo predefinido</label>
                                    <select id="mod-shift-reason-preset" class="form-select form-select-sm">
                                        <option value="">Seleccione un motivo</option>
                                        @forelse ($dbReasons as $r)
                                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                                        @empty
                                            <option value="Imprevistos">Imprevistos</option>
                                            <option value="Reprogramación">Reprogramación</option>
                                            <option value="Obras en la vía pública">Obras en la vía pública</option>
                                            <option value="Otro">Otro</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo del cambio</label>
                                    <textarea id="mod-shift-reason-desc" class="form-control form-control-sm" rows="2" placeholder="Ingrese el motivo o descripción del cambio de turno"></textarea>
                                </div>
                                <button type="button" id="btn-stage-shift" class="btn btn-primary btn-sm w-100 fw-bold">
                                    <i class="bi bi-plus-circle me-1"></i> Agregar cambio
                                </button>
                                <div id="feedback-shift-available" class="alert alert-success py-1 px-2 mt-2 mb-0 small text-center" style="display: none;">
                                    <i class="bi bi-check-circle-fill me-1"></i> Turno disponible para el cambio
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Cambio de Vehículo --}}
                    <div class="col-lg-3 col-md-6">
                        <div class="change-section-card shadow-sm h-100">
                            <div class="change-header-vehicle d-flex align-items-center">
                                <i class="bi bi-truck me-2"></i>
                                <span>Cambio de Vehículo</span>
                            </div>
                            <div class="change-card-body">
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Vehículo actual</label>
                                    <input type="text" id="mod-current-vehicle" class="form-control form-control-sm" readonly>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Nuevo vehículo</label>
                                    <select id="mod-new-vehicle" class="form-select form-select-sm">
                                        <option value="">Seleccione un nuevo vehículo</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo predefinido</label>
                                    <select id="mod-vehicle-reason-preset" class="form-select form-select-sm">
                                        <option value="">Seleccione un motivo</option>
                                        @forelse ($dbReasons as $r)
                                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                                        @empty
                                            <option value="Mantenimiento preventivo">Mantenimiento preventivo</option>
                                            <option value="Avería mecánica">Avería mecánica</option>
                                            <option value="Imprevistos">Imprevistos</option>
                                            <option value="Otro">Otro</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo del cambio</label>
                                    <textarea id="mod-vehicle-reason-desc" class="form-control form-control-sm" rows="2" placeholder="Ingrese el motivo o descripción del cambio de vehículo"></textarea>
                                </div>
                                <button type="button" id="btn-stage-vehicle" class="btn btn-primary btn-sm w-100 fw-bold">
                                    <i class="bi bi-plus-circle me-1"></i> Agregar cambio
                                </button>
                                <div id="feedback-vehicle-available" class="alert alert-success py-1 px-2 mt-2 mb-0 small text-center" style="display: none;">
                                    <i class="bi bi-check-circle-fill me-1"></i> Vehículo disponible para el cambio
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Cambio de Personal --}}
                    <div class="col-lg-3 col-md-6">
                        <div class="change-section-card shadow-sm h-100">
                            <div class="change-header-personnel d-flex align-items-center">
                                <i class="bi bi-people me-2"></i>
                                <span>Cambio de Personal</span>
                            </div>
                            <div class="change-card-body">
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Personal actual</label>
                                    <select id="mod-current-personnel" class="form-select form-select-sm">
                                        <option value="">Seleccione un personal</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Nuevo personal</label>
                                    <select id="mod-new-personnel" class="form-select form-select-sm">
                                        <option value="">Buscar empleado disponible...</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo predefinido</label>
                                    <select id="mod-personnel-reason-preset" class="form-select form-select-sm">
                                        <option value="">Seleccione un motivo</option>
                                        @forelse ($dbReasons as $r)
                                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                                        @empty
                                            <option value="Descanso médico">Descanso médico</option>
                                            <option value="Vacaciones">Vacaciones</option>
                                            <option value="Imprevistos">Imprevistos</option>
                                            <option value="Otro">Otro</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold schedule-text-muted mb-1">Motivo del cambio</label>
                                    <textarea id="mod-personnel-reason-desc" class="form-control form-control-sm" rows="2" placeholder="Ingrese el motivo o descripción del cambio de personal"></textarea>
                                </div>
                                <button type="button" id="btn-stage-personnel" class="btn btn-primary btn-sm w-100 fw-bold">
                                    <i class="bi bi-plus-circle me-1"></i> Agregar cambio
                                </button>
                                <div id="feedback-personnel-available" class="alert alert-success py-1 px-2 mt-2 mb-0 small text-center" style="display: none;">
                                    <i class="bi bi-check-circle-fill me-1"></i> Personal disponible para el cambio
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tabla de Cambios Registrados --}}
                <div class="card schedule-table-card border-0 shadow-sm overflow-hidden mb-3">
                    <div class="change-header-registered d-flex align-items-center justify-content-between">
                        <div>
                            <i class="bi bi-journal-check me-2"></i>
                            <span class="fw-bold">Cambios Registrados</span>
                        </div>
                        <span id="staged-count-badge" class="badge bg-secondary-subtle text-secondary-emphasis border">0 cambios pendientes</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="staged-changes-table">
                            <thead class="schedule-table-thead small text-uppercase">
                                <tr>
                                    <th style="width: 15%;">Tipo de cambio</th>
                                    <th style="width: 20%;">Valor anterior</th>
                                    <th style="width: 20%;">Valor nuevo</th>
                                    <th style="width: 15%;">Motivo</th>
                                    <th style="width: 20%;">Descripción</th>
                                    <th style="width: 10%;" class="text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="staged-changes-body">
                                <tr>
                                    <td colspan="6" class="text-center py-4 schedule-text-muted">
                                        <i class="bi bi-info-circle me-1"></i> No hay cambios registrados. Agregue cambios usando los botones superiores.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="alert schedule-modal-warning py-2 px-3 small d-flex align-items-center mb-0">
                    <i class="bi bi-info-circle-fill fs-5 me-2 text-warning"></i>
                    <div>
                        <strong>Aviso importante:</strong> Al guardar los cambios, la programación cambiará automáticamente su estado a
                        <span class="badge bg-warning text-dark"><i class="bi bi-arrow-repeat me-1"></i>Reprogramado</span>.
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancelar
                </button>
                <button type="button" id="btn-save-schedule-modifications" class="btn btn-primary px-4 fw-bold" disabled>
                    <i class="bi bi-check-lg me-1"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </div>
</div>
