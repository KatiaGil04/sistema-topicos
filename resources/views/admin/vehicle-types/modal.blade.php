<x-admin.crud-modal
    id="vehicle-type-modal"
    crud
    icon="bi bi-truck"
    title="Registrar tipo de vehículo"
    edit-title="Editar tipo de vehículo"
    detail-title="Detalle del tipo de vehículo"
    submit-text="Guardar tipo"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.vehicle-types.store')"
    :data-reopen="!empty($reopen) ? json_encode($reopen) : null"
>
    <div class="mb-3">
        <label for="vehicle-type-name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="vehicle-type-name" name="name" maxlength="100" required
            class="form-control @error('name') is-invalid @enderror" placeholder="Ej. Compactadora">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="vehicle-type-description" class="form-label">Descripción</label>
        <textarea id="vehicle-type-description" name="description" rows="3" maxlength="500"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Para qué se usa este tipo de unidad"></textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-1">
        <label for="vehicle-type-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="vehicle-type-status" name="status" required
            class="form-select @error('status') is-invalid @enderror">
            <option value="active" selected>Activo</option>
            <option value="inactive">Inactivo</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at"></dd>
    </x-slot:details>
</x-admin.crud-modal>
