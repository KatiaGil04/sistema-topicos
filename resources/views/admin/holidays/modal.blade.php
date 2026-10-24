<x-admin.crud-modal
    id="holiday-modal"
    crud
    icon="bi bi-calendar-event-fill"
    title="Nuevo Día Feriado"
    edit-title="Editar Día Feriado"
    detail-title="Detalle del Feriado"
    submit-text="Guardar"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.holidays.store')"
>
    <div class="mb-3">
        <label for="holiday-date" class="form-label fw-semibold">Fecha del Feriado <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <span class="input-group-text"><i class="bi bi-calendar-date" aria-hidden="true"></i></span>
            <input type="date" id="holiday-date" name="date" required class="form-control">
            <div class="invalid-feedback"></div>
        </div>
        <div class="form-text text-primary fw-semibold" id="holiday-day-hint">
            Día: <span id="holiday-day-name">Seleccione una fecha</span>
        </div>
    </div>

    <div class="mb-3">
        <label for="holiday-name" class="form-label fw-semibold">Descripción <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <span class="input-group-text"><i class="bi bi-card-text" aria-hidden="true"></i></span>
            <input type="text" id="holiday-name" name="name" maxlength="150" required class="form-control"
                placeholder="Descripción del día feriado">
            <div class="invalid-feedback"></div>
        </div>
    </div>

    <div class="mb-3">
        <label for="holiday-status" class="form-label fw-semibold">Estado <span class="text-danger">*</span></label>
        <select id="holiday-status" name="status" required class="form-select">
            <option value="1" selected>Activo</option>
            <option value="0">Inactivo</option>
        </select>
        <div class="form-text text-muted small">Los feriados inactivos no se considerarán en las validaciones de programación.</div>
    </div>

    <div class="alert alert-info border-start border-4 border-info shadow-sm p-3 mb-2" role="note">
        <div class="d-flex align-items-center mb-1 fw-bold text-info-emphasis">
            <i class="bi bi-info-circle-fill me-2 fs-5"></i> Información:
        </div>
        <ul class="mb-0 ps-3 small text-muted">
            <li>Los días feriados afectan la programación de rutas.</li>
            <li>Puede cargar los feriados oficiales de Perú usando el botón "Cargar Feriados Perú".</li>
            <li>Los feriados inactivos no se consideran en las validaciones.</li>
        </ul>
    </div>
</x-admin.crud-modal>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const dateInput = document.getElementById('holiday-date');
        const dayHint = document.getElementById('holiday-day-name');

        const days = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

        const updateDayHint = () => {
            if (!dateInput.value) {
                dayHint.textContent = 'Seleccione una fecha';
                return;
            }
            const parts = dateInput.value.split('-');
            if (parts.length === 3) {
                const dateObj = new Date(parts[0], parts[1] - 1, parts[2]);
                dayHint.textContent = days[dateObj.getDay()] || 'Fecha no válida';
            }
        };

        dateInput.addEventListener('change', updateDayHint);
        dateInput.addEventListener('input', updateDayHint);

        const modalEl = document.getElementById('holiday-modal');
        modalEl.addEventListener('show.bs.modal', () => {
            setTimeout(updateDayHint, 100);
        });
    });
</script>
