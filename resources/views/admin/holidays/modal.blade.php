<x-admin.crud-modal
    id="holiday-modal"
    crud
    icon="bi bi-calendar-event"
    title="Registrar feriado"
    edit-title="Editar feriado"
    detail-title="Detalle del feriado"
    submit-text="Guardar feriado"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.holidays.store')"
>
    <div class="mb-3">
        <label for="holiday-date" class="form-label">Fecha del feriado <span class="text-danger">*</span></label>
        <input type="date" id="holiday-date" name="date" required class="form-control">
    </div>

    <div class="mb-3">
        <label for="holiday-description" class="form-label">Descripción <span class="text-danger">*</span></label>
        <input type="text" id="holiday-description" name="description" maxlength="180" required
            class="form-control" placeholder="Ej. Día del Trabajo">
    </div>

    <div class="mb-1">
        <label for="holiday-status" class="form-label">Estado <span class="text-danger">*</span></label>
        <select id="holiday-status" name="is_active" required class="form-select">
            <option value="1" selected>Activo</option>
            <option value="0">Inactivo</option>
        </select>
        <small class="form-text text-muted">Los feriados inactivos no se consideran en las validaciones de programación.</small>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Día</dt>
        <dd class="col-sm-8" data-detail="day_name"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>
