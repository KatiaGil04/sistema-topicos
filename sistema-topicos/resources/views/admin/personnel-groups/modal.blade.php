<x-admin.crud-modal
    id="personnel-group-modal"
    crud
    icon="bi bi-people-fill"
    title="Nuevo Grupo de Personal"
    edit-title="Editar Grupo de Personal"
    detail-title="Detalle de Grupo de Personal"
    submit-text="Guardar"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.personnel-groups.store')"
>
    <div class="row g-3 mb-2">
        <div class="col-md-6">
            <label for="group-name" class="form-label fw-semibold">Nombre del Grupo <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-tag" aria-hidden="true"></i></span>
                <input type="text" id="group-name" name="name" maxlength="100" required class="form-control"
                    placeholder="Ej. Grupo A">
                <div class="invalid-feedback"></div>
            </div>
        </div>

        <div class="col-md-6">
            <label for="group-shift" class="form-label fw-semibold">Turno <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-clock" aria-hidden="true"></i></span>
                <select id="group-shift" name="shift_id" required class="form-select">
                    <option value="">Seleccione un turno</option>
                    @foreach ($shifts as $s)
                        <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})</option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-2">
        <div class="col-md-6">
            <label for="group-zone" class="form-label fw-semibold">Zona <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                <select id="group-zone" name="zone_id" required class="form-select">
                    <option value="">Seleccione una zona</option>
                    @foreach ($zones as $z)
                        <option value="{{ $z->id }}">{{ $z->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>
        </div>

        <div class="col-md-6">
            <label for="group-vehicle" class="form-label fw-semibold">Vehículo <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-truck" aria-hidden="true"></i></span>
                <select id="group-vehicle" name="vehicle_id" required class="form-select">
                    <option value="">Seleccione un vehículo</option>
                    @foreach ($vehicles as $v)
                        @php
                            $cap = $v->occupant_capacity ?? 3;
                            $ayudantes = max(1, $cap - 1);
                        @endphp
                        <option value="{{ $v->id }}" data-capacity="{{ $cap }}" data-desc="Capacidad: {{ $cap }} personas (1 conductor + {{ $ayudantes }} ayudantes)">
                            {{ $v->plate }} - {{ $v->code }} (Capacidad: {{ $cap }})
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>
            <div class="form-text text-primary small fw-semibold" id="vehicle-capacity-hint">
                Seleccione un vehículo para ver su capacidad
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold mb-1">Días de trabajo <span class="text-danger">*</span></label>
        <div class="d-flex flex-wrap gap-3 py-1">
            @php
                $weekDays = [
                    'lunes' => 'Lunes',
                    'martes' => 'Martes',
                    'miercoles' => 'Miércoles',
                    'jueves' => 'Jueves',
                    'viernes' => 'Viernes',
                    'sabado' => 'Sábado',
                    'domingo' => 'Domingo'
                ];
            @endphp
            @foreach ($weekDays as $val => $label)
                <div class="form-check">
                    <input class="form-check-input group-day-checkbox" type="checkbox" name="work_days[]" value="{{ $val }}" id="day-{{ $val }}">
                    <label class="form-check-label" for="day-{{ $val }}">{{ $label }}</label>
                </div>
            @endforeach
        </div>
        <div class="form-text text-muted small">
            Seleccione los días disponibles para este grupo. Estos datos son para pre configuración no son obligatorios.
        </div>
    </div>

    {{-- Conductor --}}
    <div class="mb-3">
        <label for="group-driver" class="form-label fw-semibold">Conductor <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <span class="input-group-text"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
            <select id="group-driver" name="driver_id" required class="form-select">
                <option value="">Escriba o seleccione un conductor...</option>
                @foreach ($drivers as $d)
                    <option value="{{ $d->id }}" data-name="{{ $d->first_name }} {{ $d->last_name }}" data-dni="{{ $d->dni }}">
                        {{ $d->first_name }} {{ $d->last_name }} (DNI: {{ $d->dni }})
                    </option>
                @endforeach
            </select>
            <div class="invalid-feedback"></div>
        </div>
        <div id="driver-card-preview" class="card p-2 mt-2 bg-success text-white border-0 shadow-sm d-none">
            <div class="d-flex align-items-center mb-1">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <strong id="driver-card-name" class="fs-6"></strong>
            </div>
            <div class="small ps-4" id="driver-card-dni"></div>
            <div class="small ps-4 text-white-50"><i class="bi bi-check me-1"></i>Disponible para los días seleccionados</div>
        </div>
    </div>

    {{-- Ayudantes --}}
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="group-assistant1" class="form-label fw-semibold">Ayudante 1 <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                <select id="group-assistant1" name="assistant1_id" required class="form-select">
                    <option value="">Buscar ayudante 1...</option>
                    @foreach ($assistants as $a)
                        <option value="{{ $a->id }}" data-name="{{ $a->first_name }} {{ $a->last_name }}" data-dni="{{ $a->dni }}">
                            {{ $a->first_name }} {{ $a->last_name }} (DNI: {{ $a->dni }})
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>
            <div id="assistant1-card-preview" class="card p-2 mt-2 bg-success text-white border-0 shadow-sm d-none">
                <div class="d-flex align-items-center mb-1">
                    <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                    <strong id="assistant1-card-name" class="fs-6"></strong>
                </div>
                <div class="small ps-4" id="assistant1-card-dni"></div>
                <div class="small ps-4 text-white-50"><i class="bi bi-check me-1"></i>Disponible para los días seleccionados</div>
            </div>
        </div>

        <div class="col-md-6">
            <label for="group-assistant2" class="form-label fw-semibold">Ayudante 2</label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                <select id="group-assistant2" name="assistant2_id" class="form-select">
                    <option value="">Buscar ayudante 2 (opcional)...</option>
                    @foreach ($assistants as $a)
                        <option value="{{ $a->id }}" data-name="{{ $a->first_name }} {{ $a->last_name }}" data-dni="{{ $a->dni }}">
                            {{ $a->first_name }} {{ $a->last_name }} (DNI: {{ $a->dni }})
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>
            <div id="assistant2-card-preview" class="card p-2 mt-2 bg-success text-white border-0 shadow-sm d-none">
                <div class="d-flex align-items-center mb-1">
                    <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                    <strong id="assistant2-card-name" class="fs-6"></strong>
                </div>
                <div class="small ps-4" id="assistant2-card-dni"></div>
                <div class="small ps-4 text-white-50"><i class="bi bi-check me-1"></i>Disponible para los días seleccionados</div>
            </div>
        </div>
    </div>

    {{-- Estado --}}
    <div class="mb-3">
        <label for="group-status" class="form-label fw-semibold">Estado <span class="text-danger">*</span></label>
        <select id="group-status" name="status" required class="form-select">
            <option value="1" selected>Activo</option>
            <option value="0">Inactivo</option>
        </select>
    </div>
</x-admin.crud-modal>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('personnel-group-modal');
        const vehicleSelect = document.getElementById('group-vehicle');
        const vehicleHint = document.getElementById('vehicle-capacity-hint');

        const driverSelect = document.getElementById('group-driver');
        const driverCard = document.getElementById('driver-card-preview');
        const driverName = document.getElementById('driver-card-name');
        const driverDni = document.getElementById('driver-card-dni');

        const a1Select = document.getElementById('group-assistant1');
        const a1Card = document.getElementById('assistant1-card-preview');
        const a1Name = document.getElementById('assistant1-card-name');
        const a1Dni = document.getElementById('assistant1-card-dni');

        const a2Select = document.getElementById('group-assistant2');
        const a2Card = document.getElementById('assistant2-card-preview');
        const a2Name = document.getElementById('assistant2-card-name');
        const a2Dni = document.getElementById('assistant2-card-dni');

        const updateVehicleDesc = () => {
            const opt = vehicleSelect.options[vehicleSelect.selectedIndex];
            if (opt && opt.dataset.desc) {
                vehicleHint.textContent = opt.dataset.desc;
            } else {
                vehicleHint.textContent = 'Seleccione un vehículo para ver su capacidad';
            }
        };

        const updatePreviewCard = (select, card, nameEl, dniEl, role) => {
            const opt = select.options[select.selectedIndex];
            if (opt && opt.value) {
                nameEl.textContent = opt.dataset.name || opt.text;
                dniEl.textContent = `DNI: ${opt.dataset.dni || ''} | ${role}`;
                card.classList.remove('d-none');
            } else {
                card.classList.add('d-none');
            }
        };

        vehicleSelect.addEventListener('change', updateVehicleDesc);
        driverSelect.addEventListener('change', () => updatePreviewCard(driverSelect, driverCard, driverName, driverDni, 'Conductor'));
        a1Select.addEventListener('change', () => updatePreviewCard(a1Select, a1Card, a1Name, a1Dni, 'Ayudante'));
        a2Select.addEventListener('change', () => updatePreviewCard(a2Select, a2Card, a2Name, a2Dni, 'Ayudante'));

        // Al abrir el modal en modo crear o editar
        modal.addEventListener('show.bs.modal', (e) => {
            setTimeout(() => {
                updateVehicleDesc();
                updatePreviewCard(driverSelect, driverCard, driverName, driverDni, 'Conductor');
                updatePreviewCard(a1Select, a1Card, a1Name, a1Dni, 'Ayudante');
                updatePreviewCard(a2Select, a2Card, a2Name, a2Dni, 'Ayudante');

                const btn = e.relatedTarget;
                if (btn && btn.dataset.record) {
                    try {
                        const rec = JSON.parse(btn.dataset.record);
                        if (rec.work_days && Array.isArray(rec.work_days)) {
                            document.querySelectorAll('.group-day-checkbox').forEach(cb => {
                                cb.checked = rec.work_days.includes(cb.value);
                            });
                        }
                    } catch (err) {}
                } else if (!btn || !btn.dataset.crudMode) {
                    // Modo crear: premarcar Lunes a Viernes por defecto
                    ['lunes', 'miercoles', 'viernes'].forEach(d => {
                        const cb = document.getElementById(`day-${d}`);
                        if (cb) cb.checked = true;
                    });
                }
            }, 100);
        });
    });
</script>
