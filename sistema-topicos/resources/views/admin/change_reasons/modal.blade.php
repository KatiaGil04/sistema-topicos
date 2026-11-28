<x-admin.crud-modal
    id="change-reason-modal"
    crud
    icon="bi bi-card-list"
    title="Nuevo Motivo"
    edit-title="Editar Motivo"
    detail-title="Detalle del Motivo"
    submit-text="Guardar"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.change-reasons.store')"
>
    <div class="mb-3">
        <label for="reason-name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="reason-name" name="name" class="form-control"
            placeholder="Nombre del motivo" maxlength="120" required>
    </div>

    <div class="mb-1">
        <label for="reason-description" class="form-label">Descripción <span class="text-danger">*</span></label>
        <textarea id="reason-description" name="description" class="form-control" rows="3" maxlength="500"
            placeholder="Agregue una descripción" required></textarea>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>
