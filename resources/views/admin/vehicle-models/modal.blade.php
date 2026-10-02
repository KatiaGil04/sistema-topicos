<x-admin.crud-modal
    id="vehicle-model-modal"
    crud
    icon="bi bi-wrench"
    title="Registrar modelo"
    edit-title="Editar modelo"
    detail-title="Detalle del modelo"
    submit-text="Guardar modelo"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.vehicle-models.store')"
>
    <div class="mb-3">
        <label for="vm-name" class="form-label">Nombre del modelo <span class="text-danger">*</span></label>
        <input type="text" id="vm-name" name="name" maxlength="100" required class="form-control"
            placeholder="Ej. Corolla, Civic, Focus">
    </div>

    <div class="mb-3">
        <label for="vm-code" class="form-label">Código del modelo <span class="text-danger">*</span></label>
        <input type="text" id="vm-code" name="code" maxlength="50" required class="form-control"
            placeholder="Ej. COR-2023">
        <p class="crud-modal-description mt-1 mb-0">Código único para identificar el modelo.</p>
    </div>

    <div class="mb-3">
        <label for="vm-brand" class="form-label">Marca <span class="text-danger">*</span></label>
        <select id="vm-brand" name="brand_id" required class="form-select">
            <option value="" disabled selected>Seleccione una marca</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label for="vm-description" class="form-label">Descripción</label>
        <textarea id="vm-description" name="description" rows="3" maxlength="500" class="form-control"
            placeholder="Agregue una descripción del modelo"></textarea>
    </div>

    <div class="mb-1">
        <label for="vm-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="vm-status" name="status" required class="form-select">
            <option value="active" selected>Activo</option>
            <option value="inactive">Inactivo</option>
        </select>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Marca</dt>
        <dd class="col-sm-8" data-detail="brand_name"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>
