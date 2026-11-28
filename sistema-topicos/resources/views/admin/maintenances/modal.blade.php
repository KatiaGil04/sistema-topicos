<x-admin.crud-modal
    id="maintenance-modal"
    crud
    icon="bi bi-tools"
    title="Registrar mantenimiento"
    edit-title="Editar mantenimiento"
    submit-text="Guardar"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.maintenances.store')"
>
    <div class="mb-3">
        <label for="maintenance-name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="maintenance-name" name="name" maxlength="100" required
            class="form-control" placeholder="Ej. MANT. DICIEMBRE 2026">
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="maintenance-start" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
            <input type="date" id="maintenance-start" name="start_date" required class="form-control">
        </div>
        <div class="col-12 col-md-6">
            <label for="maintenance-end" class="form-label">Fecha de fin <span class="text-danger">*</span></label>
            <input type="date" id="maintenance-end" name="end_date" required class="form-control">
        </div>
    </div>
</x-admin.crud-modal>
