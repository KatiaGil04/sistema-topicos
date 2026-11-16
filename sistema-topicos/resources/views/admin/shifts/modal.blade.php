<x-admin.crud-modal
    id="shift-modal"
    crud
    icon="bi bi-clock-fill"
    title="Nuevo turno"
    edit-title="Editar turno"
    detail-title="Detalle del turno"
    submit-text="Guardar"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.shifts.store')"
>
    <div class="mb-3">
        <label for="shift-name" class="form-label">Nombre del turno <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <span class="input-group-text"><i class="bi bi-tag-fill" aria-hidden="true"></i></span>
            <input type="text" id="shift-name" name="name" maxlength="50" required class="form-control"
                placeholder="Ingrese el nombre del turno">
            <div class="invalid-feedback"></div>
        </div>
        <div class="form-text">Ejemplo: Turno Mañana, Turno Tarde, Turno Noche</div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="shift-start-time" class="form-label">Hora de inicio <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-clock-fill" aria-hidden="true"></i></span>
                <input type="time" id="shift-start-time" name="start_time" required class="form-control">
                <div class="invalid-feedback"></div>
            </div>
            <div class="form-text">Formato de 24 horas</div>
        </div>

        <div class="col-md-6 mb-3">
            <label for="shift-end-time" class="form-label">Hora de término <span class="text-danger">*</span></label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-clock-fill" aria-hidden="true"></i></span>
                <input type="time" id="shift-end-time" name="end_time" required class="form-control">
                <div class="invalid-feedback"></div>
            </div>
            <div class="form-text">Formato de 24 horas</div>
        </div>
    </div>

    <div class="mb-3">
        <label for="shift-description" class="form-label">Descripción</label>
        <textarea id="shift-description" name="description" rows="3" maxlength="255" class="form-control"
            placeholder="Ingrese una descripción del turno (opcional)"></textarea>
    </div>

    {{-- Solo al editar: al crear, el turno queda activo por defecto --}}
    <div class="mb-3" data-crud-hide-on-create>
        <label for="shift-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="shift-status" name="status" required class="form-select">
            <option value="1" selected>Activo</option>
            <option value="0">Inactivo</option>
        </select>
    </div>

    <div class="alert alert-info mb-1" role="note">
        <strong>Nota:</strong> Configure los horarios de entrada y salida para este turno.
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>
