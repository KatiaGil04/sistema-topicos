<x-admin.crud-modal
    id="user-type-modal"
    crud
    icon="bi bi-person-vcard"
    title="Nuevo Tipo de Usuario"
    description="Después de guardarlo, configura sus permisos con el ícono de la llave"
    edit-title="Editar Tipo de Usuario"
    detail-title="Detalle del tipo de usuario"
    submit-text="Guardar tipo"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.user-types.store')"
>
    <div class="mb-3">
        <label for="utype-name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="utype-name" name="name" maxlength="50" required class="form-control"
            placeholder="Ej. Jefe de Operaciones">
        <div class="form-text">El tipo con acceso total (Administrador) no se puede renombrar.</div>
    </div>

    <div class="mb-3">
        <label for="utype-description" class="form-label">Descripción</label>
        <textarea id="utype-description" name="description" rows="3" maxlength="255" class="form-control"
            placeholder="Qué hace este perfil en el sistema"></textarea>
    </div>

    <div class="mb-1">
        <label for="utype-status" class="form-label">Estado <span class="text-danger">*</span></label>
        <select id="utype-status" name="status" required class="form-select">
            <option value="1" selected>Activo</option>
            <option value="0">Inactivo</option>
        </select>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Permisos por defecto</dt>
        <dd class="col-sm-8" data-detail="permissions_count"></dd>
        <dt class="col-sm-4">Usuarios con este tipo</dt>
        <dd class="col-sm-8" data-detail="users_count"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>
