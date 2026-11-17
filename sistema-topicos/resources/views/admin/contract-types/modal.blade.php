<x-admin.crud-modal
    id="contract-type-modal"
    crud
    icon="bi bi-file-earmark-text"
    title="Registrar tipo de contrato"
    edit-title="Editar tipo de contrato"
    detail-title="Detalle del tipo de contrato"
    submit-text="Guardar tipo de contrato"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.contract-types.store')"
>
    <div class="mb-3">
        <label for="contract-type-name" class="form-label">Nombre del tipo de contrato <span class="text-danger">*</span></label>
        <input type="text" id="contract-type-name" name="name" maxlength="50" required class="form-control"
            placeholder="Ej. Nombrado, Contratado, CAS">
    </div>

    <div class="mb-3">
        <label for="contract-type-description" class="form-label">Descripción</label>
        <textarea id="contract-type-description" name="description" rows="3" maxlength="255" class="form-control"
            placeholder="Agregue una descripción breve"></textarea>
    </div>

    <div class="mb-3 form-check">
        <input type="checkbox" id="contract-type-has-end-date" name="has_end_date" value="1" class="form-check-input">
        <label for="contract-type-has-end-date" class="form-check-label">
            ¿Exige fecha de fin? <span class="text-muted small">(Marcar si este contrato tiene una vigencia determinada)</span>
        </label>
    </div>

    <div class="mb-1">
        <label for="contract-type-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="contract-type-status" name="status" required class="form-select">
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