<x-admin.crud-modal
    id="personnel-type-modal"
    crud
    icon="bi bi-person-badge"
    title="Registrar tipo de personal"
    edit-title="Editar tipo de personal"
    detail-title="Detalle del tipo de personal"
    submit-text="Guardar tipo de personal"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.personnel-types.store')"
>
    <div class="mb-3">
        <label for="personnel-type-name" class="form-label">Nombre del tipo de personal <span class="text-danger">*</span></label>
        <input type="text" id="personnel-type-name" name="name" maxlength="30" required class="form-control"
            placeholder="Ej. Docente, Administrativo">
    </div>

    <div class="mb-3">
        <label for="personnel-type-description" class="form-label">Descripción</label>
        <textarea id="personnel-type-description" name="description" rows="3" maxlength="50" class="form-control"
            placeholder="Agregue una descripción breve"></textarea>
    </div>

    <div class="mb-1">
        <label for="personnel-type-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="personnel-type-status" name="status" required class="form-select">
            <option value="1" selected>Activo</option>
            <option value="0">Inactivo</option>
        </select>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>