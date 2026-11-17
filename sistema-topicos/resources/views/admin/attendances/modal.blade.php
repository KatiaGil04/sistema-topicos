<x-admin.crud-modal
    id="attendance-modal"
    crud
    icon="bi bi-clock-history"
    title="Registrar asistencia"
    edit-title="Editar asistencia"
    detail-title="Detalle de la asistencia"
    submit-text="Registrar asistencia"
    :form-action="route('admin.attendances.store')"
>
    <!-- Personal -->
    <div class="mb-3">
        <label for="attendance-personnel-id" class="form-label">Personal <span class="text-danger">*</span></label>
        <select id="attendance-personnel-id" name="personnel_id" data-field="personnel_id" required class="form-select select2" data-placeholder="Seleccione al personal...">
            <option value="">Seleccione al personal...</option>
            @foreach($personnel as $p)
                <option value="{{ $p->id }}">{{ $p->first_name }} {{ $p->last_name }} (DNI: {{ $p->dni }})</option>
            @endforeach
        </select>
    </div>

    <!-- Turno -->
    <div class="mb-3">
        <label for="attendance-shift-id" class="form-label">Turno <span class="text-danger">*</span></label>
        <select id="attendance-shift-id" name="shift_id" data-field="shift_id" class="form-select">
            <option value="">Detectar automáticamente según hora</option>
            @foreach($shifts as $s)
                <option value="{{ $s->id }}" data-start="{{ $s->start_time }}" data-end="{{ $s->end_time }}">
                    {{ $s->name }} ({{ substr((string) $s->start_time, 0, 5) }} - {{ substr((string) $s->end_time, 0, 5) }})
                </option>
            @endforeach
        </select>
        <div class="form-text small">
            Si el trabajador tiene turno en la mañana y luego en la noche, debe registrar su asistencia en cada turno correspondiente.
        </div>
    </div>

    <div class="row">
        <!-- Fecha -->
        <div class="col-md-6 mb-3">
            <label for="attendance-date" class="form-label">Fecha <span class="text-danger">*</span></label>
            <input type="date" id="attendance-date" name="date" data-field="date" class="form-control" required>
        </div>

        <!-- Hora -->
        <div class="col-md-6 mb-3">
            <label for="attendance-time" class="form-label">Hora <span class="text-danger">*</span></label>
            <input type="time" id="attendance-time" name="time" data-field="time" class="form-control" required>
        </div>
    </div>

    <!-- Estado -->
    <div class="mb-3">
        <label for="attendance-status" class="form-label">Estado de asistencia <span class="text-danger">*</span></label>
        <select id="attendance-status" name="status" data-field="status" required class="form-select">
            <option value="1" selected>Presente</option>
            <option value="0">Ausente</option>
        </select>
    </div>

    <!-- Notas adicionales -->
    <div class="mb-1">
        <label for="attendance-notes" class="form-label">Notas adicionales</label>
        <textarea id="attendance-notes" name="notes" data-field="notes" rows="3" maxlength="500" class="form-control"
            placeholder="Observaciones o notas adicionales (opcional)"></textarea>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Personal</dt>
        <dd class="col-sm-8" data-detail="personnel_name"></dd>
        <dt class="col-sm-4">DNI</dt>
        <dd class="col-sm-8" data-detail="dni"></dd>
        <dt class="col-sm-4">Turno asignado</dt>
        <dd class="col-sm-8" data-detail="shift_name"></dd>
        <dt class="col-sm-4">Fecha y Hora</dt>
        <dd class="col-sm-8">
            <span data-detail="date"></span> <span data-detail="time"></span>
        </dd>
        <dt class="col-sm-4">Tipo detectado</dt>
        <dd class="col-sm-8" data-detail="type_name"></dd>
        <dt class="col-sm-4">Estado</dt>
        <dd class="col-sm-8" data-detail="status_name"></dd>
        <dt class="col-sm-4">Notas</dt>
        <dd class="col-sm-8" data-detail="notes"></dd>
        <dt class="col-sm-4">Registro en sistema</dt>
        <dd class="col-sm-8" data-detail="created_at"></dd>
    </x-slot:details>
</x-admin.crud-modal>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalElement = document.getElementById('attendance-modal');

        if (!modalElement) return;

        modalElement.addEventListener('shown.bs.modal', () => {
            const isDetailOnly = modalElement.querySelector('.crud-modal-details')?.hidden === false;
            const formEl = modalElement.querySelector('form');
            const isEditMode = formEl?.querySelector('input[name="_method"]')?.value === 'PUT';

            if (!isDetailOnly && !isEditMode) {
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');

                const currentDateStr = `${year}-${month}-${day}`;
                const currentTimeShort = `${hours}:${minutes}`;
                const currentTimeFull = `${hours}:${minutes}:00`;

                const dateInput = document.getElementById('attendance-date');
                const timeInput = document.getElementById('attendance-time');
                const shiftSelect = document.getElementById('attendance-shift-id');

                if (dateInput && !dateInput.value) dateInput.value = currentDateStr;
                if (timeInput && !timeInput.value) timeInput.value = currentTimeShort;

                if (shiftSelect && !shiftSelect.value) {
                    const options = Array.from(shiftSelect.options);
                    for (const opt of options) {
                        const start = opt.dataset.start;
                        const end = opt.dataset.end;
                        if (!start || !end) continue;
                        if (start <= end) {
                            if (currentTimeFull >= start && currentTimeFull <= end) {
                                shiftSelect.value = opt.value;
                                break;
                            }
                        } else {
                            if (currentTimeFull >= start || currentTimeFull <= end) {
                                shiftSelect.value = opt.value;
                                break;
                            }
                        }
                    }
                }
            }
        });
    });
</script>
