<x-admin.crud-modal
    id="vacation-modal"
    crud
    icon="bi bi-sun"
    title="Nueva solicitud de vacaciones"
    edit-title="Editar solicitud de vacaciones"
    detail-title="Detalle de la solicitud"
    submit-text="Registrar solicitud"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.vacations.store')"
>
    <div class="row g-3">
        <!-- Personal -->
        <div class="col-12">
            <label for="vacation-personnel-id" class="form-label">Personal <span class="text-danger">*</span></label>
            <select id="vacation-personnel-id" name="personnel_id" required class="form-select select2" data-placeholder="Seleccione el personal...">
                <option value="">Seleccione el personal...</option>
                @foreach($personnelList as $p)
                    <option value="{{ $p->id }}">{{ $p->first_name }} {{ $p->last_name }} - {{ $p->dni }}</option>
                @endforeach
            </select>
            <small class="text-muted d-block mt-1">Solo personal nombrado o con contrato permanente activo.</small>
        </div>

        <!-- Días solicitados -->
        <div class="col-md-6">
            <label for="vacation-days-requested" class="form-label">Días solicitados <span class="text-danger">*</span></label>
            <input type="number" id="vacation-days-requested" name="days_requested" min="1"
                max="{{ \App\Models\Vacation::DAYS_PER_YEAR }}" required class="form-control" placeholder="Ej. 15">
        </div>

        <!-- Fecha de inicio -->
        <div class="col-md-6">
            <label for="vacation-start-date" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
            <input type="date" id="vacation-start-date" name="start_date" required class="form-control">
        </div>

        <!-- Fecha de fin (calculada automáticamente, solo lectura) -->
        <div class="col-12">
            <label for="vacation-end-date" class="form-label">Fecha de fin <small class="text-muted">(calculada automáticamente)</small></label>
            <input type="date" id="vacation-end-date" name="end_date" readonly class="form-control bg-light" tabindex="-1" style="cursor: not-allowed;">
            <small class="text-muted d-block mt-1">Se calcula automáticamente a partir de la fecha de inicio y los días solicitados.</small>
        </div>

        <!-- Notas -->
        <div class="col-12">
            <label for="vacation-notes" class="form-label">Notas adicionales</label>
            <textarea id="vacation-notes" name="notes" rows="3" maxlength="500" class="form-control"
                placeholder="Opcional"></textarea>
        </div>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Personal</dt>
        <dd class="col-sm-8" data-detail="personnel_name"></dd>
        <dt class="col-sm-4">Fecha de inicio</dt>
        <dd class="col-sm-8" data-detail="start_date"></dd>
        <dt class="col-sm-4">Fecha de fin</dt>
        <dd class="col-sm-8" data-detail="end_date"></dd>
        <dt class="col-sm-4">Días solicitados</dt>
        <dd class="col-sm-8" data-detail="days_requested"></dd>
        <dt class="col-sm-4">Estado</dt>
        <dd class="col-sm-8" data-detail="status_label"></dd>
        <dt class="col-sm-4">Notas</dt>
        <dd class="col-sm-8" data-detail="notes"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>
