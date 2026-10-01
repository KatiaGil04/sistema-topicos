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
        <div class="crud-color-field">
            <input type="color" id="color-picker" class="form-control form-control-color" value="#104CAD">
            <input type="text" id="color-rgb" name="rgb_code" class="form-control" value="#104CAD"
                pattern="^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$" required
                placeholder="#104CAD">
        </div>
        <p class="crud-modal-description mt-1 mb-0">Haz clic en el selector de color o ingresa el código hexadecimal.</p>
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
        const text = document.getElementById('color-rgb');

        // El picker nativo solo acepta #RRGGBB de 6 dígitos; el campo de texto es la fuente real.
        picker.addEventListener('input', () => { text.value = picker.value.toUpperCase(); });
        text.addEventListener('input', () => {
            if (/^#([0-9A-Fa-f]{6})$/.test(text.value)) picker.value = text.value;
        });

        // Cuando crud.js rellena el campo oculto al abrir en editar/ver, sincroniza el picker visible.
        modal.addEventListener('show.bs.modal', () => {
            setTimeout(() => {
                if (/^#([0-9A-Fa-f]{6})$/.test(text.value)) picker.value = text.value;
            }, 0);
        });
    });
</script>
