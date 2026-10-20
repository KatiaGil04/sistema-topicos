<x-admin.crud-modal
    id="personnel-modal"
    crud
    icon="bi bi-people"
    title="Registrar personal"
    edit-title="Editar personal"
    detail-title="Detalle del personal"
    submit-text="Guardar personal"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.personnel.store')"
>
    <!-- Foto -->
    <div class="mb-3">
        <label for="personnel-photo-input" class="form-label">Fotografía</label>
        <div class="crud-logo-field">
            <button type="button" id="personnel-photo-trigger" class="crud-logo-preview" aria-label="Elegir fotografía">
                <img id="personnel-photo-preview-img" src="" alt="" hidden>
                <i id="personnel-photo-placeholder-icon" class="bi bi-person"></i>
            </button>
            <div>
                <input type="file" id="personnel-photo-input" name="photo" accept="image/png,image/jpeg,image/webp" class="crud-file-hidden">
                <p class="crud-modal-description mb-1">Opcional. JPG, PNG o WEBP, máx. 2 MB.</p>
                <button type="button" id="personnel-photo-clear" class="btn btn-sm btn-outline-secondary" hidden>
                    Quitar imagen seleccionada
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- DNI -->
        <div class="col-md-6 mb-3">
            <label for="personnel-dni" class="form-label">DNI <span class="text-danger">*</span></label>
            <input type="text" id="personnel-dni" name="dni" maxlength="8" minlength="8" required class="form-control"
                placeholder="8 dígitos">
        </div>

        <!-- Tipo de Personal -->
        <div class="col-md-6 mb-3">
            <label for="personnel-type-id" class="form-label">Tipo de personal <span class="text-danger">*</span></label>
            <select id="personnel-type-id" name="personnel_type_id" required class="form-select">
                <option value="">Seleccione un tipo</option>
                @foreach($personnelTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row">
        <!-- Nombres -->
        <div class="col-md-6 mb-3">
            <label for="personnel-first-name" class="form-label">Nombres <span class="text-danger">*</span></label>
            <input type="text" id="personnel-first-name" name="first_name" maxlength="100" required class="form-control"
                placeholder="Nombres">
        </div>

        <!-- Apellidos -->
        <div class="col-md-6 mb-3">
            <label for="personnel-last-name" class="form-label">Apellidos <span class="text-danger">*</span></label>
            <input type="text" id="personnel-last-name" name="last_name" maxlength="100" required class="form-control"
                placeholder="Apellidos">
        </div>
    </div>

    <div class="row">
        <!-- Fecha de nacimiento -->
        <div class="col-md-6 mb-3">
            <label for="personnel-birth-date" class="form-label">Fecha de nacimiento</label>
            <input type="date" id="personnel-birth-date" name="birth_date" class="form-control">
        </div>

        <!-- Teléfono -->
        <div class="col-md-6 mb-3">
            <label for="personnel-phone" class="form-label">Teléfono</label>
            <input type="text" id="personnel-phone" name="phone" maxlength="20" class="form-control"
                placeholder="Teléfono o celular">
        </div>
    </div>

    <div class="row">
        <!-- Email -->
        <div class="col-md-12 mb-3">
            <label for="personnel-email" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
            <input type="email" id="personnel-email" name="email" maxlength="255" required class="form-control"
                placeholder="correo@ejemplo.com">
        </div>
    </div>

    <div class="row">
        <!-- Contraseña -->
        <div class="col-md-6 mb-3">
            <label for="personnel-password" class="form-label">
                Contraseña <span id="password-required-star" class="text-danger">*</span>
            </label>
            <input type="password" id="personnel-password" name="password" minlength="6" class="form-control"
                placeholder="Mínimo 6 caracteres">
            <small class="text-muted d-block mt-1" id="password-help" hidden>Dejar en blanco para mantener la actual</small>
        </div>

        <!-- Confirmar Contraseña -->
        <div class="col-md-6 mb-3" id="password-confirmation-container">
            <label for="personnel-password-confirmation" class="form-label">
                Confirmar contraseña <span id="password-confirmation-star" class="text-danger">*</span>
            </label>
            <input type="password" id="personnel-password-confirmation" name="password_confirmation" minlength="6" class="form-control"
                placeholder="Repite la contraseña">
        </div>
    </div>

    <!-- Dirección -->
    <div class="mb-3">
        <label for="personnel-address" class="form-label">Dirección</label>
        <input type="text" id="personnel-address" name="address" maxlength="255" class="form-control"
            placeholder="Dirección domiciliaria">
    </div>

    <!-- Datos de conductor: solo visibles cuando el tipo de personal es Conductor -->
    @php
        $driverTypeId = $personnelTypes->firstWhere('name', \App\Models\PersonnelType::DRIVER_NAME)?->id;
    @endphp
    <fieldset id="personnel-driver-section" class="mb-3" data-driver-type-id="{{ $driverTypeId }}" hidden>
        <legend class="form-label"><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos de conductor</legend>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="personnel-license-number" class="form-label">Número de licencia <span class="text-danger">*</span></label>
                <input type="text" id="personnel-license-number" name="license_number" maxlength="20" class="form-control"
                    placeholder="Ej. Q12345678">
            </div>
            <div class="col-md-6 mb-3">
                <label for="personnel-license-category" class="form-label">Categoría <span class="text-danger">*</span></label>
                <select id="personnel-license-category" name="license_category" class="form-select">
                    <option value="">Seleccione una categoría</option>
                    @foreach(\App\Models\DriverProfile::LICENSE_CATEGORIES as $category)
                        <option value="{{ $category }}">{{ $category }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="personnel-license-issue-date" class="form-label">Fecha de expedición</label>
                <input type="date" id="personnel-license-issue-date" name="license_issue_date" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label for="personnel-license-expiration-date" class="form-label">Fecha de vencimiento <span class="text-danger">*</span></label>
                <input type="date" id="personnel-license-expiration-date" name="license_expiration_date" class="form-control">
            </div>
        </div>
    </fieldset>

    <!-- Estado -->
    <div class="mb-1">
        <label for="personnel-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="personnel-status" name="status" required class="form-select">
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

<script>
    (() => {
        const modal = document.getElementById('personnel-modal');
        const input = document.getElementById('personnel-photo-input');
        const trigger = document.getElementById('personnel-photo-trigger');
        const img = document.getElementById('personnel-photo-preview-img');
        const icon = document.getElementById('personnel-photo-placeholder-icon');
        const clearBtn = document.getElementById('personnel-photo-clear');

        const showImage = (src) => {
            if (src) {
                img.src = src;
                img.hidden = false;
                icon.hidden = true;
            } else {
                img.hidden = true;
                img.src = '';
                icon.hidden = false;
            }
        };

        trigger.addEventListener('click', () => { if (!input.disabled) input.click(); });

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => showImage(e.target.result);
            reader.readAsDataURL(file);
            clearBtn.hidden = false;
        });

        clearBtn.addEventListener('click', () => {
            input.value = '';
            clearBtn.hidden = true;
            showImage(modal.dataset.currentPhoto || '');
        });

        const typeSelect = document.getElementById('personnel-type-id');
        const driverSection = document.getElementById('personnel-driver-section');
        const syncDriverSection = () => {
            const driverTypeId = driverSection.dataset.driverTypeId;
            driverSection.hidden = !driverTypeId || typeSelect.value !== driverTypeId;
        };
        typeSelect.addEventListener('change', syncDriverSection);

        modal.addEventListener('show.bs.modal', (event) => {
            // crud.js rellena los campos después de este listener: esperamos al siguiente ciclo.
            setTimeout(syncDriverSection, 0);
            let record = {};
            try {
                record = JSON.parse((event.relatedTarget && event.relatedTarget.dataset.record) || '{}');
            } catch (e) {
                record = {};
            }

            const isEdit = Boolean(record && record.id);
            const passInput = document.getElementById('personnel-password');
            const passConfirmInput = document.getElementById('personnel-password-confirmation');
            const passStar = document.getElementById('password-required-star');
            const passConfirmStar = document.getElementById('password-confirmation-star');
            const passHelp = document.getElementById('password-help');

            if (isEdit) {
                // Modo Edición: Ambos dejan de ser obligatorios
                passInput.removeAttribute('required');
                passConfirmInput.removeAttribute('required');
                passStar.hidden = true;
                passConfirmStar.hidden = true;
                passHelp.hidden = false;
                passInput.placeholder = 'Nueva contraseña (opcional)';
                passConfirmInput.placeholder = 'Repite la nueva contraseña';
                passConfirmInput.value = ''; // Limpiar confirmación previa
            } else {
                // Modo Creación: Ambos son obligatorios
                passInput.setAttribute('required', 'required');
                passConfirmInput.setAttribute('required', 'required');
                passStar.hidden = false;
                passConfirmStar.hidden = false;
                passHelp.hidden = true;
                passInput.placeholder = 'Mínimo 6 caracteres';
                passConfirmInput.placeholder = 'Repite la contraseña';
            }

            modal.dataset.currentPhoto = record.photo_url || '';
            clearBtn.hidden = true;
            showImage(record.photo_url || '');
        });
    })();
</script>