{{-- Modal 1: Nuevo Cambio Masivo (Avance 06 - Fila 44) --}}
<div class="modal fade" id="massive-change-modal" tabindex="-1" aria-labelledby="massiveChangeModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content crud-modal">
            <form id="massive-change-form" action="{{ route('admin.schedule-changes.store-massive') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="massiveChangeModalLabel">
                        <i class="bi bi-arrow-left-right me-2"></i>Cambio Masivo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="mc-start-date" class="form-label fw-bold small">Fecha de Inicio <span
                                    class="text-danger">*</span></label>
                            <input type="date" id="mc-start-date" name="start_date"
                                class="form-control form-control-sm" value="{{ today()->format('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-3">
                            <label for="mc-end-date" class="form-label fw-bold small">Fecha de Fin <span
                                    class="text-danger">*</span></label>
                            <input type="date" id="mc-end-date" name="end_date" class="form-control form-control-sm"
                                value="{{ today()->addDays(7)->format('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-3">
                            <label for="mc-zones" class="form-label fw-bold small">Zonas (Opcional)</label>
                            <select id="mc-zones" name="zone_ids[]" class="form-select form-select-sm" multiple
                                size="1">
                                @foreach ($zones as $z)
                                    <option value="{{ $z->id }}">{{ $z->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" style="font-size: 0.7rem;">Dejar vacío para aplicar a todas las zonas
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label for="mc-type" class="form-label fw-bold small">Tipo de Cambio <span
                                    class="text-danger">*</span></label>
                            <select id="mc-type" name="type" class="form-select form-select-sm" required>
                                <option value="turno">Cambio de Turno</option>
                                <option value="fecha">Cambio de Fecha (Reprogramación)</option>
                                <option value="vehiculo">Cambio de Vehículo</option>
                                <option value="conductor">Cambio de Conductor</option>
                                <option value="ocupante">Cambio de Ocupante</option>
                            </select>
                        </div>

                        {{-- Recurso a Reemplazar y Nuevo Recurso (dinámico según Tipo de Cambio) --}}
                        <div class="col-md-6" id="mc-old-resource-wrapper">
                            <label id="mc-old-label" for="mc-old-resource" class="form-label fw-bold small">Turno a
                                Reemplazar <span class="text-danger">*</span></label>
                            <select id="mc-old-resource" name="old_resource_id" class="form-select form-select-sm"
                                required></select>
                        </div>

                        <div class="col-md-6" id="mc-new-resource-wrapper">
                            <label id="mc-new-label" for="mc-new-resource" class="form-label fw-bold small">Nuevo Turno
                                <span class="text-danger">*</span></label>
                            <select id="mc-new-resource" name="new_resource_id" class="form-select form-select-sm"
                                required></select>
                        </div>

                        {{-- Nueva Fecha de Programación (para Cambio de Fecha o Reprogramación conjunta) --}}
                        <div class="col-md-12">
                            <label for="mc-new-target-date" class="form-label fw-bold small">
                                <i class="bi bi-calendar-check me-1 text-info"></i>Nueva Fecha de Programación <span id="mc-target-date-req" class="text-muted">(Opcional — permite reprogramar a otra fecha)</span>
                            </label>
                            <input type="date" id="mc-new-target-date" name="new_target_date" class="form-control form-control-sm">
                            <div class="form-text" style="font-size: 0.7rem;">
                                Si se especifica, quedará registrado de qué fecha era antes la programación y a qué fecha se cambió.
                            </div>
                        </div>

                        {{-- Motivo Predefinido y Descripción Adicional --}}
                        <div class="col-md-6">
                            <label for="mc-reason" class="form-label fw-bold small">Motivo Predefinido <span
                                    class="text-danger">*</span></label>
                            <select id="mc-reason" name="change_reason_id" class="form-select form-select-sm" required>
                                <option value="">-- Seleccione un motivo --</option>
                                @foreach ($changeReasons as $reasonItem)
                                    <option value="{{ $reasonItem->id }}" data-name="{{ $reasonItem->name }}">
                                        {{ $reasonItem->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text" style="font-size: 0.7rem;">Seleccione un motivo predefinido para el
                                cambio</div>
                        </div>

                        <div class="col-md-6">
                            <label for="mc-additional" class="form-label fw-bold small">Descripción Adicional
                                (Opcional)</label>
                            <input type="text" id="mc-additional" name="additional_description"
                                class="form-control form-control-sm" placeholder="Complemento al motivo predefinido">
                            <div class="form-text" style="font-size: 0.7rem;">Complemento al motivo predefinido</div>
                        </div>

                        <div class="col-12">
                            <label for="mc-full-description" class="form-label fw-bold small">Descripción Completa del
                                Cambio <span class="text-danger">*</span></label>
                            <textarea id="mc-full-description" name="full_description" class="form-control form-control-sm" rows="2"
                                placeholder="Se completa automáticamente con el motivo seleccionado + detalles adicionales" readonly required></textarea>
                            <div class="form-text" style="font-size: 0.7rem;">Este campo se completa automáticamente
                                con el motivo seleccionado + detalles adicionales</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-danger btn-sm px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i> Cancelar
                    </button>
                    <button type="button" id="btn-open-mc-summary" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-save me-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: Confirmación "Resumen de la operación" (Avance 06 - Pág. 4) --}}
<div class="modal fade" id="massive-change-summary-modal" tabindex="-1" aria-hidden="true"
    data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content crud-modal">
            <div class="modal-header flex-column align-items-center text-center py-3">
                <h5 class="modal-title fw-bold mb-0">Resumen de la operación</h5>
                <small class="text-white-50">Revise cuidadosamente los detalles antes de proceder</small>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    {{-- Configuración General --}}
                    <div class="col-md-6">
                        <div class="rounded border h-100 overflow-hidden"
                            style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                            <div class="px-3 py-2 text-white fw-bold small" style="background-color: #012549;">
                                <i class="bi bi-gear-fill me-1"></i> Configuración General
                            </div>
                            <div class="p-3 small">
                                <div class="mb-3">
                                    <div class="text-muted"><i class="bi bi-arrow-left-right me-1"></i> Tipo de Cambio
                                    </div>
                                    <div id="sum-type" class="fw-bold fs-6 text-center mt-1"
                                        style="color: var(--crud-text-strong);">Cambio de Turno</div>
                                </div>
                                <hr class="my-2">
                                <div class="mb-3">
                                    <div class="text-muted mb-1"><i class="bi bi-calendar3 me-1"></i> Período</div>
                                    <div class="d-flex justify-content-between">
                                        <span>Inicio (Fecha Antes):</span>
                                        <span id="sum-start" class="fw-bold text-info">—</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Fin:</span>
                                        <span id="sum-end" class="fw-bold text-info">—</span>
                                    </div>
                                    <div class="d-flex justify-content-between mt-1 pt-1 border-top">
                                        <span>Nueva Fecha (Después):</span>
                                        <span id="sum-target-date" class="fw-bold text-success">Misma fecha</span>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div>
                                    <div class="text-muted mb-1"><i class="bi bi-geo-alt-fill me-1"></i> Ámbito de
                                        Aplicación</div>
                                    <div class="text-center mt-1">
                                        <span id="sum-zones"
                                            class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1">Todas
                                            las zonas</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Gestión de Recursos --}}
                    <div class="col-md-6">
                        <div class="rounded border h-100 overflow-hidden"
                            style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                            <div class="px-3 py-2 text-white fw-bold small" style="background-color: #0284c7;">
                                <i class="bi bi-people-fill me-1"></i> Gestión de Recursos
                            </div>
                            <div class="p-3 small">
                                <div class="mb-3">
                                    <div class="text-muted"><i class="bi bi-arrow-left-right me-1"></i> Recurso a
                                        Reemplazar</div>
                                    <div id="sum-old-res" class="fw-bold text-danger text-center mt-1">—</div>
                                </div>
                                <hr class="my-2">
                                <div class="mb-3">
                                    <div class="text-muted"><i class="bi bi-person-plus-fill me-1"></i> Nuevo Recurso
                                    </div>
                                    <div id="sum-new-res" class="fw-bold text-success text-center mt-1">—</div>
                                </div>
                                <hr class="my-2">
                                <div>
                                    <div class="text-muted mb-1"><i class="bi bi-file-earmark-text me-1"></i> Motivo
                                        Predefinido</div>
                                    <div id="sum-reason" class="p-2 rounded text-center fst-italic fw-semibold"
                                        style="background: var(--crud-surface-muted); border-left: 3px solid #0284c7; color: var(--crud-text-strong);">
                                        —
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Advertencia del Sistema --}}
                <div class="p-3 rounded text-center" style="background-color: #f59e0b; color: #1e293b;">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Advertencia del
                        Sistema</div>
                    <div class="small fw-semibold">
                        Esta operación modificará múltiples programaciones y es irreversible. Requiere confirmación
                        expresa.
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-center">
                <button type="button" id="btn-confirm-mc-submit" class="btn btn-primary px-4 fw-bold">
                    <i class="bi bi-check-circle-fill me-1"></i> Confirmar
                </button>
                <button type="button" id="btn-cancel-mc-summary" class="btn btn-outline-danger px-4 fw-bold">
                    <i class="bi bi-slash-circle me-1"></i> Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

@php
    $mcResourcesData = [
        'turno' => $shifts
            ->map(
                fn($s) => [
                    'id' => $s->id,
                    'label' => "{$s->name} ({$s->start_time} - {$s->end_time})",
                ],
            )
            ->values(),
        'vehiculo' => $vehicles
            ->map(
                fn($v) => [
                    'id' => $v->id,
                    'label' => "{$v->code} - {$v->plate}",
                ],
            )
            ->values(),
        'conductor' => $drivers
            ->map(
                fn($p) => [
                    'id' => $p->id,
                    'label' => "{$p->first_name} {$p->last_name} ({$p->dni})",
                ],
            )
            ->values(),
        'ocupante' => $assistants
            ->map(
                fn($p) => [
                    'id' => $p->id,
                    'label' => "{$p->first_name} {$p->last_name} ({$p->dni})",
                ],
            )
            ->values(),
    ];
@endphp

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const resourcesByType = @json($mcResourcesData);

            const typeSelect = document.getElementById('mc-type');
            const oldSelect = document.getElementById('mc-old-resource');
            const newSelect = document.getElementById('mc-new-resource');
            const oldLabel = document.getElementById('mc-old-label');
            const newLabel = document.getElementById('mc-new-label');
            const reasonSelect = document.getElementById('mc-reason');
            const additionalInput = document.getElementById('mc-additional');
            const fullDescTextarea = document.getElementById('mc-full-description');

            const typeTitles = {
                turno: {
                    old: 'Turno a Reemplazar',
                    new: 'Nuevo Turno',
                    summary: 'Cambio de Turno'
                },
                fecha: {
                    old: 'Fecha Anterior (Rango)',
                    new: 'Nueva Fecha Programada',
                    summary: 'Cambio de Fecha (Reprogramación)'
                },
                vehiculo: {
                    old: 'Vehículo a Reemplazar',
                    new: 'Nuevo Vehículo',
                    summary: 'Cambio de Vehículo'
                },
                conductor: {
                    old: 'Conductor a Reemplazar',
                    new: 'Nuevo Conductor',
                    summary: 'Cambio de Conductor'
                },
                ocupante: {
                    old: 'Ocupante a Reemplazar',
                    new: 'Nuevo Ocupante',
                    summary: 'Cambio de Ocupante'
                },
            };

            const oldWrapper = document.getElementById('mc-old-resource-wrapper');
            const newWrapper = document.getElementById('mc-new-resource-wrapper');
            const targetDateInput = document.getElementById('mc-new-target-date');
            const targetDateReq = document.getElementById('mc-target-date-req');

            function populateResourceSelects() {
                const type = typeSelect.value;
                const labels = typeTitles[type] || typeTitles.turno;

                if (type === 'fecha') {
                    if (oldWrapper) oldWrapper.classList.add('d-none');
                    if (newWrapper) newWrapper.classList.add('d-none');
                    oldSelect.removeAttribute('required');
                    newSelect.removeAttribute('required');
                    if (targetDateInput) targetDateInput.setAttribute('required', 'required');
                    if (targetDateReq) {
                        targetDateReq.textContent = '* (Requerido para Cambio de Fecha)';
                        targetDateReq.className = 'text-danger';
                    }
                    return;
                }

                if (oldWrapper) oldWrapper.classList.remove('d-none');
                if (newWrapper) newWrapper.classList.remove('d-none');
                oldSelect.setAttribute('required', 'required');
                newSelect.setAttribute('required', 'required');
                if (targetDateInput) targetDateInput.removeAttribute('required');
                if (targetDateReq) {
                    targetDateReq.textContent = '(Opcional — permite reprogramar a otra fecha)';
                    targetDateReq.className = 'text-muted';
                }

                const items = resourcesByType[type] || [];

                oldLabel.innerHTML = `${labels.old} <span class="text-danger">*</span>`;
                newLabel.innerHTML = `${labels.new} <span class="text-danger">*</span>`;

                const optionsHtml = items.map(item => `<option value="${item.id}">${item.label}</option>`).join('');
                oldSelect.innerHTML = optionsHtml;
                newSelect.innerHTML = optionsHtml;
                if (newSelect.options.length > 1) {
                    newSelect.selectedIndex = 1;
                }
            }

            function updateFullDescription() {
                const selectedOpt = reasonSelect.options[reasonSelect.selectedIndex];
                const reasonName = selectedOpt && selectedOpt.dataset.name ? selectedOpt.dataset.name : '';
                const extra = (additionalInput.value || '').trim();

                if (reasonName && extra) {
                    fullDescTextarea.value = `${reasonName} - ${extra}`;
                } else if (reasonName) {
                    fullDescTextarea.value = reasonName;
                } else {
                    fullDescTextarea.value = extra;
                }
            }

            if (typeSelect) {
                typeSelect.addEventListener('change', populateResourceSelects);
                populateResourceSelects();
            }

            if (reasonSelect) reasonSelect.addEventListener('change', updateFullDescription);
            if (additionalInput) additionalInput.addEventListener('input', updateFullDescription);

            const form = document.getElementById('massive-change-form');
            const openSummaryBtn = document.getElementById('btn-open-mc-summary');
            const confirmSubmitBtn = document.getElementById('btn-confirm-mc-submit');
            const cancelSummaryBtn = document.getElementById('btn-cancel-mc-summary');

            if (openSummaryBtn) {
                openSummaryBtn.addEventListener('click', () => {
                    updateFullDescription();
                    if (!form.reportValidity()) {
                        return;
                    }
                    const type = typeSelect.value;
                    if (type !== 'fecha' && oldSelect.value && oldSelect.value === newSelect.value) {
                        Swal.fire({
                            title: 'Recursos idénticos',
                            text: 'El nuevo recurso debe ser distinto al recurso a reemplazar.',
                            icon: 'warning'
                        });
                        return;
                    }

                    const startVal = document.getElementById('mc-start-date').value;
                    const endVal = document.getElementById('mc-end-date').value;
                    const targetDateVal = targetDateInput ? targetDateInput.value : '';

                    document.getElementById('sum-type').textContent = (typeTitles[type] || typeTitles.turno)
                        .summary;
                    document.getElementById('sum-start').textContent = startVal;
                    document.getElementById('sum-end').textContent = endVal;
                    const sumTargetDate = document.getElementById('sum-target-date');
                    if (sumTargetDate) {
                        sumTargetDate.textContent = targetDateVal || 'Misma fecha original';
                    }

                    const zoneSelect = document.getElementById('mc-zones');
                    const selectedZones = Array.from(zoneSelect.selectedOptions).map(o => o.text);
                    document.getElementById('sum-zones').textContent = selectedZones.length > 0 ?
                        selectedZones.join(', ') :
                        'Todas las zonas';

                    if (type === 'fecha') {
                        document.getElementById('sum-old-res').textContent = `${startVal} al ${endVal}`;
                        document.getElementById('sum-new-res').textContent = targetDateVal || '—';
                    } else {
                        document.getElementById('sum-old-res').textContent = oldSelect.options[oldSelect
                            .selectedIndex]?.text || '—';
                        document.getElementById('sum-new-res').textContent = newSelect.options[newSelect
                            .selectedIndex]?.text || '—';
                    }
                    document.getElementById('sum-reason').textContent = fullDescTextarea.value || '—';

                    const mainModal = bootstrap.Modal.getInstance(document.getElementById(
                        'massive-change-modal'));
                    if (mainModal) mainModal.hide();

                    const summaryModal = new bootstrap.Modal(document.getElementById(
                        'massive-change-summary-modal'));
                    summaryModal.show();
                });
            }

            if (cancelSummaryBtn) {
                cancelSummaryBtn.addEventListener('click', () => {
                    const summaryModal = bootstrap.Modal.getInstance(document.getElementById(
                        'massive-change-summary-modal'));
                    if (summaryModal) summaryModal.hide();

                    const mainModal = new bootstrap.Modal(document.getElementById('massive-change-modal'));
                    mainModal.show();
                });
            }

            if (confirmSubmitBtn) {
                confirmSubmitBtn.addEventListener('click', () => {
                    form.submit();
                });
            }
        });
    </script>
@endpush
