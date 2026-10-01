<x-admin.crud-modal
    id="color-modal"
    crud
    icon="bi bi-palette"
    title="Registrar color"
    edit-title="Editar color"
    detail-title="Detalle del color"
    submit-text="Guardar color"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.colors.store')"
>
    <div class="mb-3">
        <label for="color-name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="color-name" name="name" maxlength="100" required class="form-control"
            placeholder="Ej. Azul">
    </div>

    <div class="mb-3">
        <label for="color-picker" class="form-label">Código del color (RGB) <span class="text-danger">*</span></label>
        {{-- El propio selector ES el campo del formulario (name="rgb_code"): lo que se ve
             seleccionado es exactamente lo que se envía, sin un segundo campo que sincronizar. --}}
        <div class="crud-color-field">
            <input type="color" id="color-picker" name="rgb_code" class="form-control form-control-color" required>
            <span id="color-picker-value" class="crud-color-value">#104CAD</span>
        </div>
        <p class="crud-modal-description mt-1 mb-0">Haz clic en el cuadro para elegir el color desde la paleta.</p>
    </div>

    <div class="mb-3">
        <label for="color-description" class="form-label">Descripción</label>
        <textarea id="color-description" name="description" rows="3" maxlength="500" class="form-control"
            placeholder="Agregue una descripción del color"></textarea>
    </div>

    <div class="mb-1">
        <label for="color-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="color-status" name="status" required class="form-select">
            <option value="active" selected>Activo</option>
            <option value="inactive">Inactivo</option>
        </select>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>

<script>
    window._AdminLTE_Ready(() => {
        const modal = document.getElementById('color-modal');
        const picker = document.getElementById('color-picker');
        const value = document.getElementById('color-picker-value');

        const sync = () => { value.textContent = picker.value.toUpperCase(); };

        picker.addEventListener('input', sync);

        // 'shown.bs.modal' se dispara DESPUÉS de que crud.js terminó de rellenar el campo
        // (en 'show.bs.modal'), así que aquí el picker ya trae el valor correcto en cualquier modo.
        modal.addEventListener('shown.bs.modal', sync);
    });
</script>
