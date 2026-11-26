@extends('layouts.admin.crud')

@section('title', 'Dashboard de Programaciones - Proyecto RSU')

@section('css')
    @parent
    <style>
        .dash-wrapper {
            margin: 0 2.5rem 2rem;
        }
        .dash-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .dash-kpi-card {
            border-radius: 0.65rem;
            padding: 1.15rem 1.25rem;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            position: relative;
            overflow: hidden;
        }
        .dash-kpi-total { background: linear-gradient(135deg, #0284c7, #0369a1); }
        .dash-kpi-complete { background: linear-gradient(135deg, #16a34a, #15803d); }
        .dash-kpi-incomplete { background: linear-gradient(135deg, #dc2626, #b91c1c); }
        .dash-kpi-missing { background: linear-gradient(135deg, #f59e0b, #d97706); }

        .dash-kpi-val {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        .dash-kpi-lbl {
            font-size: 0.8rem;
            font-weight: 600;
            opacity: 0.95;
        }
        .dash-kpi-icon {
            font-size: 2.5rem;
            opacity: 0.28;
        }

        .dash-filter-bar {
            background: var(--crud-surface);
            border: 1px solid var(--crud-border);
            border-radius: 0.65rem;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--crud-shadow);
        }

        .dash-zones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.25rem;
        }

        .dash-zone-card {
            background: var(--crud-surface);
            border: 1px solid var(--crud-border);
            border-radius: 0.65rem;
            overflow: hidden;
            box-shadow: var(--crud-shadow);
            display: flex;
            flex-direction: column;
            transition: transform 0.15s ease;
        }
        .dash-zone-card:hover {
            transform: translateY(-2px);
        }

        .dash-zone-header {
            padding: 0.65rem 1rem;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .dash-zone-header.is-complete {
            background-color: #16a34a;
        }
        .dash-zone-header.is-incomplete {
            background-color: #dc2626;
        }

        .dash-zone-body {
            padding: 1rem;
            flex: 1;
            color: var(--crud-text);
        }

        .dash-meta-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            text-align: center;
            gap: 0.5rem;
            padding-bottom: 0.75rem;
            margin-bottom: 0.75rem;
            border-bottom: 1px solid var(--crud-border);
        }
        .dash-meta-lbl {
            font-size: 0.68rem;
            color: var(--crud-text-muted);
            text-transform: uppercase;
            font-weight: 600;
        }
        .dash-meta-val {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--crud-text-strong);
        }

        .dash-att-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.65rem;
            margin-top: 0.75rem;
        }
        .dash-att-box {
            border-radius: 0.45rem;
            padding: 0.5rem;
            text-align: center;
            color: #ffffff;
            font-weight: 700;
        }
        .dash-att-present {
            background-color: #16a34a;
        }
        .dash-att-missing {
            background-color: #dc2626;
        }

        .dash-zone-footer {
            padding: 0.65rem 1rem;
            background: var(--crud-surface-muted);
            border-top: 1px solid var(--crud-border);
        }

        .editor-block-header {
            padding: 0.6rem 1rem;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        @media (max-width: 767.98px) {
            .dash-wrapper {
                margin: 0 1rem 1.5rem;
            }
        }
    </style>
@stop

@section('crud-content')
    <x-admin.crud-header
        title="Dashboard General"
        description="Monitoreo y gestión de programaciones en tiempo real: presentes, faltantes y reemplazos rápidos"
        button-text="Ir al Módulo de Programación"
        button-route="{{ route('admin.schedules.index') }}"
    />

    <div class="dash-wrapper">
        {{-- 4 Indicadores superiores (Avance 06 - Fila 40) --}}
        <div class="dash-kpi-grid">
            <div class="dash-kpi-card dash-kpi-total">
                <div>
                    <div class="dash-kpi-val">{{ $totalSchedules }}</div>
                    <div class="dash-kpi-lbl">Total Programaciones</div>
                </div>
                <i class="bi bi-calendar2-check dash-kpi-icon"></i>
            </div>

            <div class="dash-kpi-card dash-kpi-complete">
                <div>
                    <div class="dash-kpi-val">{{ $completedSchedules }}</div>
                    <div class="dash-kpi-lbl">Programaciones Completas</div>
                </div>
                <i class="bi bi-check-circle-fill dash-kpi-icon"></i>
            </div>

            <div class="dash-kpi-card dash-kpi-incomplete">
                <div>
                    <div class="dash-kpi-val">{{ $incompleteSchedules }}</div>
                    <div class="dash-kpi-lbl">Programaciones Incompletas</div>
                </div>
                <i class="bi bi-exclamation-triangle-fill dash-kpi-icon"></i>
            </div>

            <div class="dash-kpi-card dash-kpi-missing">
                <div>
                    <div class="dash-kpi-val">{{ $missingPersonnelCount }}</div>
                    <div class="dash-kpi-lbl">Personal Faltante</div>
                </div>
                <i class="bi bi-person-x-fill dash-kpi-icon"></i>
            </div>
        </div>

        {{-- Barra de filtros por Fecha y Turno --}}
        <div class="dash-filter-bar">
            <form method="GET" action="{{ route('admin.schedules.dashboard') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1" style="color: var(--crud-text-strong);">
                        <i class="bi bi-calendar-event text-primary me-1"></i> Fecha:
                    </label>
                    <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm"
                        style="background-color: var(--crud-input-bg); border-color: var(--crud-border); color: var(--crud-text);">
                </div>

                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1" style="color: var(--crud-text-strong);">
                        <i class="bi bi-clock text-primary me-1"></i> Turno:
                    </label>
                    <select name="shift" class="form-select form-select-sm"
                        style="background-color: var(--crud-input-bg); border-color: var(--crud-border); color: var(--crud-text);">
                        <option value="">Todos los turnos</option>
                        @foreach ($shifts as $shiftItem)
                            <option value="{{ $shiftItem->name }}" {{ $selectedShift === $shiftItem->name ? 'selected' : '' }}>
                                {{ $shiftItem->name }} ({{ $shiftItem->start_time }} - {{ $shiftItem->end_time }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-info btn-sm text-white fw-bold w-100">
                        <i class="bi bi-search me-1"></i> Buscar
                    </button>
                </div>
            </form>
        </div>

        {{-- Tarjetas por Zona Programada --}}
        <div class="dash-zones-grid">
            @forelse ($cards as $card)
                @php
                    /** @var \App\Models\Operation $op */
                    $op = $card['operation'];
                    $isComplete = $card['is_complete'];
                @endphp
                <div class="dash-zone-card">
                    <div class="dash-zone-header {{ $isComplete ? 'is-complete' : 'is-incomplete' }}">
                        <i class="bi bi-geo-alt-fill"></i>
                        <span>Zona: {{ $card['zone_name'] }}</span>
                    </div>

                    <div class="dash-zone-body">
                        <div class="dash-meta-row">
                            <div>
                                <div class="text-primary mb-1"><i class="bi bi-clock"></i></div>
                                <div class="dash-meta-lbl">Turno</div>
                                <div class="dash-meta-val">{{ $card['shift_name'] }}</div>
                            </div>
                            <div>
                                <div class="text-info mb-1"><i class="bi bi-people-fill"></i></div>
                                <div class="dash-meta-lbl">Grupo</div>
                                <div class="dash-meta-val">{{ $card['group_name'] }}</div>
                            </div>
                            <div>
                                <div class="text-success mb-1"><i class="bi bi-truck"></i></div>
                                <div class="dash-meta-lbl">Vehículo</div>
                                <div class="dash-meta-val">{{ $card['vehicle_code'] }}</div>
                            </div>
                        </div>

                        <div class="text-center mb-2">
                            @if ($isComplete)
                                <span class="badge bg-success px-3 py-1">
                                    <i class="bi bi-check-lg me-1"></i> Completa
                                </span>
                            @else
                                <span class="badge bg-danger px-3 py-1">
                                    <i class="bi bi-exclamation-lg me-1"></i> Incompleta
                                </span>
                            @endif
                        </div>

                        <div class="dash-att-grid">
                            <div class="dash-att-box dash-att-present">
                                <div class="fs-6"><i class="bi bi-person-check-fill me-1"></i>{{ $card['present_count'] }}</div>
                                <div style="font-size: 0.72rem; font-weight: 500;">Presentes</div>
                            </div>
                            <div class="dash-att-box dash-att-missing">
                                <div class="fs-6"><i class="bi bi-person-x-fill me-1"></i>{{ $card['missing_count'] }}</div>
                                <div style="font-size: 0.72rem; font-weight: 500;">Faltantes</div>
                            </div>
                        </div>

                        @if ($card['crews']->isNotEmpty())
                            <div class="mt-3 pt-2 small" style="border-top: 1px dashed var(--crud-border);">
                                @foreach ($card['crews'] as $member)
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-truncate" style="max-width: 72%;">
                                            <i class="bi bi-person text-muted me-1"></i>{{ $member->person_name }}
                                            <small class="text-muted">({{ $member->role }})</small>
                                        </span>
                                        @if ($member->attendance_status === 'asistio')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">Presente</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.65rem;">Faltante</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="dash-zone-footer">
                        <button type="button" class="btn btn-info btn-sm text-white fw-bold w-100 js-open-schedule-editor"
                            data-editor-url="{{ route('admin.schedules.dashboard-editor', $op) }}">
                            <i class="bi bi-eye-fill me-1"></i> Ver Detalles
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="p-5 text-center rounded" style="background: var(--crud-surface); border: 1px solid var(--crud-border); color: var(--crud-text-muted);">
                        <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                        <h6 class="fw-bold" style="color: var(--crud-text-strong);">No hay programaciones registradas para la fecha seleccionada</h6>
                        <p class="small mb-3">Puedes seleccionar otra fecha o generar nuevas programaciones desde el módulo de Programación.</p>
                        <a href="{{ route('admin.schedules.index') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1"></i> Ir a Programaciones
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Modal: Editor de Programación (Avance 06 - Fila 41, Pág. 1) --}}
    <div class="modal fade" id="dashboard-editor-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content crud-modal">
                <form id="dashboard-editor-form" method="POST" action="">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-pencil-square me-2"></i>Editor de Programación — <span id="de-zone-title"></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div id="de-locked-alert" class="alert alert-warning d-flex align-items-center gap-2 py-2 small d-none" role="alert">
                            <i class="bi bi-lock-fill"></i><span></span>
                        </div>
                        <div class="row g-3 mb-3">
                            {{-- Bloque 0: Cambio de Fecha (Reprogramación de Día) --}}
                            <div class="col-md-12">
                                <div class="rounded border overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                                    <div class="editor-block-header" style="background-color: #8b5cf6;">
                                        <i class="bi bi-calendar-event-fill"></i>
                                        <span>Cambio de Fecha de Programación (Antes / Después)</span>
                                    </div>
                                    <div class="p-3">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold mb-1" style="color: #8b5cf6;">Fecha Actual (Antes)</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="bi bi-calendar-event" style="color: #8b5cf6;"></i></span>
                                                    <input type="text" id="de-current-date" class="form-control" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="de-new-date" class="form-label small fw-bold mb-1" style="color: #8b5cf6;">Nueva Fecha (Después — Opcional)</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="bi bi-calendar-check" style="color: #8b5cf6;"></i></span>
                                                    <input type="date" id="de-new-date" name="new_date" class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Bloque 1: Cambio de Turno --}}
                            <div class="col-md-6">
                                <div class="rounded border h-100 overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                                    <div class="editor-block-header" style="background-color: #0284c7;">
                                        <i class="bi bi-clock-fill"></i>
                                        <span>Cambio de Turno</span>
                                    </div>
                                    <div class="p-3">
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold text-primary mb-1">Turno Actual</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-clock text-primary"></i></span>
                                                <input type="text" id="de-current-shift" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="de-new-shift" class="form-label small fw-bold text-primary mb-1">Nuevo Turno</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-arrow-repeat text-primary"></i></span>
                                                <select id="de-new-shift" name="new_shift_id" class="form-select"></select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Bloque 2: Cambio de Vehículo --}}
                            <div class="col-md-6">
                                <div class="rounded border h-100 overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                                    <div class="editor-block-header" style="background-color: #16a34a;">
                                        <i class="bi bi-truck"></i>
                                        <span>Cambio de Vehículo</span>
                                    </div>
                                    <div class="p-3">
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold text-success mb-1">Vehículo Actual</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-truck text-success"></i></span>
                                                <input type="text" id="de-current-vehicle" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="de-new-vehicle" class="form-label small fw-bold text-success mb-1">Nuevo Vehículo</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-truck text-success"></i></span>
                                                <select id="de-new-vehicle" name="new_vehicle_id" class="form-select"></select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Bloque 3: Cambio de Personal --}}
                        <div class="rounded border overflow-hidden mb-3" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                            <div class="editor-block-header" style="background-color: #0891b2;">
                                <i class="bi bi-people-fill"></i>
                                <span>Cambio de Personal</span>
                            </div>
                            <div id="de-personnel-rows" class="p-3"></div>
                        </div>

                        {{-- Bloque 4: Motivo del Cambio (Catálogo Fila 42) --}}
                        <div class="rounded border overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                            <div class="px-3 py-2 fw-bold small" style="background: var(--crud-surface-muted); color: var(--crud-text-strong);">
                                <i class="bi bi-card-list text-primary me-1"></i> Motivo del Cambio (Catálogo)
                            </div>
                            <div class="p-3">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="de-reason-id" class="form-label small fw-bold mb-1">Motivo predefinido <span class="text-danger">*</span></label>
                                        <select id="de-reason-id" name="change_reason_id" class="form-select form-select-sm" required>
                                            <option value="">-- Seleccione un motivo --</option>
                                            @foreach ($changeReasons as $reason)
                                                <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="de-reason-detail" class="form-label small fw-bold mb-1">Observación / Detalle adicional</label>
                                        <input type="text" id="de-reason-detail" name="reason_detail" class="form-control form-control-sm"
                                            placeholder="Ej: Reemplazo por inasistencia del titular">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger btn-sm px-3" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                            <i class="bi bi-save me-1"></i> Guardar Cambios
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
            const editorModalEl = document.getElementById('dashboard-editor-modal');
            const editorForm = document.getElementById('dashboard-editor-form');
            const zoneTitle = document.getElementById('de-zone-title');
            const currentShiftInput = document.getElementById('de-current-shift');
            const newShiftSelect = document.getElementById('de-new-shift');
            const currentVehInput = document.getElementById('de-current-vehicle');
            const newVehSelect = document.getElementById('de-new-vehicle');
            const personnelContainer = document.getElementById('de-personnel-rows');

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.js-open-schedule-editor');
                if (!btn) return;

                const url = btn.dataset.editorUrl;
                if (!url) return;

                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        const op = data.operation;
                        editorForm.action = op.update_url;
                        zoneTitle.textContent = `${op.zone} (${op.code})`;

                        const currentDateInput = document.getElementById('de-current-date');
                        const newDateInput = document.getElementById('de-new-date');
                        if (currentDateInput) currentDateInput.value = op.date_formatted || op.date || '';
                        if (newDateInput) newDateInput.value = op.date || '';

                        currentShiftInput.value = op.shift_label;
                        newShiftSelect.innerHTML = `<option value="">-- Mantener turno actual --</option>` +
                            (data.available_shifts || []).map(s =>
                                `<option value="${s.id}" ${s.id === op.shift_id ? 'selected' : ''}>${s.name}</option>`
                            ).join('');

                        currentVehInput.value = op.vehicle_label;
                        newVehSelect.innerHTML = `<option value="">-- Mantener vehículo actual --</option>` +
                            (data.available_vehicles || []).map(v =>
                                `<option value="${v.id}" ${v.id === op.vehicle_id ? 'selected' : ''}>${v.label}</option>`
                            ).join('');

                        const drivers = data.available_drivers || [];
                        const assistants = data.available_assistants || [];
                        const crews = data.crews || [];

                        if (crews.length === 0) {
                            personnelContainer.innerHTML = '<div class="text-muted small text-center py-2">No hay tripulantes registrados en esta programación.</div>';
                        } else {
                            personnelContainer.innerHTML = crews.map(c => {
                                const pool = c.is_driver ? drivers : assistants;
                                const isMissing = c.attendance_status !== 'asistio';
                                const statusBadge = isMissing
                                    ? '<span class="badge bg-danger ms-2" style="font-size: 0.65rem;">Faltante</span>'
                                    : '<span class="badge bg-success ms-2" style="font-size: 0.65rem;">Presente</span>';

                                const optionsHtml = `<option value="">Seleccione un nuevo personal</option>` +
                                    pool.map(p => `<option value="${p.id}">${p.label}</option>`).join('');

                                return `
                                    <div class="row g-3 align-items-end mb-3 pb-3" style="border-bottom: 1px solid var(--crud-border);">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-info mb-1">
                                                Personal Actual ${statusBadge}
                                            </label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-person-fill text-info"></i></span>
                                                <input type="text" class="form-control" value="${c.display_current}" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-info mb-1">Nuevo Personal</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-person-plus-fill text-info"></i></span>
                                                <select name="replacements[${c.id}]" class="form-select">
                                                    ${optionsHtml}
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            }).join('');
                        }

                        // Programaciones iniciadas, finalizadas o canceladas: solo lectura (indicación del docente)
                        const lockAlert = document.getElementById('de-locked-alert');
                        lockAlert.classList.toggle('d-none', !op.is_locked);
                        lockAlert.querySelector('span').textContent = op.locked_message || '';
                        editorForm.querySelectorAll('select, input:not([readonly]):not([type="hidden"]), button[type="submit"]').forEach(el => {
                            el.disabled = !!op.is_locked;
                        });

                        const modal = new bootstrap.Modal(editorModalEl);
                        modal.show();
                    })
                    .catch(err => console.error('Error al cargar el editor de programación:', err));
            });
        });
    </script>
@endpush

