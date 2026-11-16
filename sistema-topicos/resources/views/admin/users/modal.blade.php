<x-admin.crud-modal
    id="user-modal"
    crud
    icon="bi bi-person-plus"
    title="Nuevo Usuario"
    description="Los campos con * son obligatorios"
    edit-title="Editar Usuario"
    detail-title="Detalle del usuario"
    submit-text="Guardar usuario"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.users.store')"
>
    <div class="row g-2">
        <div class="col-md-6 mb-3">
            <label for="usr-name" class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" id="usr-name" name="name" maxlength="100" required class="form-control"
                placeholder="Ej. Juan Carlos">
        </div>
        <div class="col-md-6 mb-3">
            <label for="usr-last-name" class="form-label">Apellidos <span class="text-danger">*</span></label>
            <input type="text" id="usr-last-name" name="last_name" maxlength="100" required class="form-control"
                placeholder="Ej. Pérez Gómez">
        </div>
    </div>

    <div class="row g-2">
        <div class="col-md-6 mb-3">
            <label for="usr-dni" class="form-label">DNI <span class="text-danger">*</span></label>
            <input type="text" id="usr-dni" name="dni" maxlength="8" inputmode="numeric" pattern="\d{8}" required
                class="form-control" placeholder="8 dígitos">
        </div>
        <div class="col-md-6 mb-3">
            <label for="usr-birth-date" class="form-label">Fecha de Nacimiento <span class="text-danger">*</span></label>
            <input type="date" id="usr-birth-date" name="birth_date" required class="form-control"
                max="{{ now()->subYears(\App\Http\Requests\Admin\UserRequest::MIN_AGE)->format('Y-m-d') }}">
        </div>
    </div>

    <div class="row g-2">
        <div class="col-md-6 mb-3">
            <label for="usr-email" class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" id="usr-email" name="email" maxlength="255" required class="form-control"
                placeholder="usuario@ejemplo.com" autocomplete="off">
        </div>
        <div class="col-md-6 mb-3">
            <label for="usr-phone" class="form-label">Teléfono</label>
            <input type="text" id="usr-phone" name="phone" maxlength="9" inputmode="numeric" class="form-control"
                placeholder="Ej. 987654321">
        </div>
    </div>

    <div class="row g-2">
        <div class="col-md-6 mb-3">
            <label for="usr-type" class="form-label">Tipo de Usuario <span class="text-danger">*</span></label>
            <select id="usr-type" name="user_type_id" required class="form-select">
                <option value="" disabled selected>Seleccione un tipo</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
            <small class="crud-subtext">Asigna los permisos por defecto de ese tipo (también al cambiarlo). Luego puedes personalizarlos.</small>
        </div>
        <div class="col-md-6 mb-3">
            <label for="usr-status" class="form-label">Estado <span class="text-danger">*</span></label>
            <select id="usr-status" name="status" required class="form-select">
                <option value="1" selected>Activo</option>
                <option value="0">Inactivo</option>
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label for="usr-address" class="form-label">Dirección <span class="text-danger">*</span></label>
        <input type="text" id="usr-address" name="address" maxlength="255" required class="form-control"
            placeholder="Ej. Av. Balta 123, Chiclayo">
    </div>

    <div class="mb-3">
        <label for="usr-password" class="form-label">
            Contraseña <span class="text-danger js-password-required">*</span>
        </label>
        <input type="password" id="usr-password" name="password" minlength="8" class="form-control"
            placeholder="Mínimo 8 caracteres" autocomplete="new-password">
        <small class="crud-subtext js-password-hint" hidden>Déjala vacía para conservar la actual.</small>
    </div>

    <div class="mb-1">
        <label class="form-label" for="usr-photo">Foto de Perfil</label>
        <div id="usr-photo-drop" class="crud-dropzone crud-photo-drop" tabindex="0" role="button"
            aria-label="Seleccionar foto de perfil">
            <input type="file" id="usr-photo" name="photo" accept="image/jpeg,image/png,image/webp"
                class="crud-file-hidden">
            <img id="usr-photo-preview" class="crud-photo-preview" src="" alt="Vista previa de la foto" hidden>
            <i class="bi bi-cloud-arrow-up"></i>
            <p class="mb-1 crud-photo-hint"><strong>Arrastra y suelta una imagen aquí</strong></p>
            <p class="crud-modal-description mb-0 js-photo-caption">
                o haz clic para seleccionarla. JPG, PNG o WEBP, máx. 2 MB.
            </p>
        </div>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">DNI</dt>
        <dd class="col-sm-8" data-detail="dni"></dd>
        <dt class="col-sm-4">Nacimiento</dt>
        <dd class="col-sm-8" data-detail="birth_date_display"></dd>
        <dt class="col-sm-4">Tipo de usuario</dt>
        <dd class="col-sm-8" data-detail="user_type_name"></dd>
        <dt class="col-sm-4">Permisos asignados</dt>
        <dd class="col-sm-8" data-detail="permissions_count"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>

<script>
    (() => {
        const modal = document.getElementById('user-modal');
        const drop = document.getElementById('usr-photo-drop');
        const input = document.getElementById('usr-photo');
        const preview = document.getElementById('usr-photo-preview');
        const caption = drop.querySelector('.js-photo-caption');
        const defaultCaption = caption.textContent.trim();
        const password = document.getElementById('usr-password');
        const passwordRequired = modal.querySelector('.js-password-required');
        const passwordHint = modal.querySelector('.js-password-hint');

        let locked = false;

        function showPhoto(url, label) {
            preview.src = url || '';
            preview.hidden = !url;
            drop.classList.toggle('has-photo', !!url);
            caption.textContent = url ? (label || 'Clic para cambiar la foto.') : defaultCaption;
        }

        function useFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            const reader = new FileReader();
            reader.onload = () => showPhoto(reader.result, `${file.name} — clic para cambiarla.`);
            reader.readAsDataURL(file);
        }

        drop.addEventListener('click', () => { if (!locked) input.click(); });
        drop.addEventListener('keydown', (e) => {
            if (!locked && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                input.click();
            }
        });
        input.addEventListener('change', () => useFile(input.files[0]));

        ['dragenter', 'dragover'].forEach((type) => drop.addEventListener(type, (e) => {
            e.preventDefault();
            if (!locked) drop.classList.add('is-dragover');
        }));
        ['dragleave', 'drop'].forEach((type) => drop.addEventListener(type, (e) => {
            e.preventDefault();
            drop.classList.remove('is-dragover');
        }));
        drop.addEventListener('drop', (e) => { if (!locked) useFile(e.dataTransfer.files[0]); });

        // Igual que en marcas: se puede pegar una imagen con Ctrl + V mientras el modal está abierto.
        modal.addEventListener('paste', (e) => {
            if (locked) return;
            const item = [...(e.clipboardData?.items || [])].find((i) => i.type.startsWith('image/'));
            if (item) useFile(item.getAsFile());
        });

        modal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            let record = {};
            try {
                record = JSON.parse((trigger && trigger.dataset.record) || '{}');
            } catch (e) {
                record = {};
            }
            const mode = (trigger && trigger.dataset.crudMode) || 'create';
            locked = mode === 'view';

            // setTimeout 0: crud.js primero resetea y rellena el formulario.
            setTimeout(() => {
                input.value = '';
                showPhoto(record.photo_url || null, locked ? '' : 'Clic o arrastra otra imagen para cambiarla.');
                drop.classList.toggle('is-disabled', locked);

                // Al editar, la contraseña es opcional (vacía = se conserva).
                const isCreate = mode === 'create';
                password.required = isCreate;
                password.value = '';
                passwordRequired.hidden = !isCreate;
                passwordHint.hidden = isCreate || locked;
            }, 0);
        });
    })();
</script>
