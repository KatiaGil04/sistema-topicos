<x-admin.crud-modal
    id="contract-modal"
    crud
    icon="bi bi-file-text"
    title="Registrar contrato"
    edit-title="Editar contrato"
    detail-title="Detalle del contrato"
    submit-text="Guardar contrato"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.contracts.store')"
>
    <div class="row g-3">
        <!-- Personal -->
        <div class="col-md-6">
            <label for="contract-personnel-id" class="form-label">Personal <span class="text-danger">*</span></label>
            <select id="contract-personnel-id" name="personnel_id" required class="form-select select2" data-placeholder="Seleccione el personal...">
                <option value="">Seleccione el personal...</option>
                @foreach($personnelList as $p)
                    <option value="{{ $p->id }}">{{ $p->first_name }} {{ $p->last_name }} - {{ $p->dni }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback">Debe seleccionar un miembro del personal.</div>
        </div>

        <!-- Tipo de Contrato -->
        <div class="col-md-6">
            <label for="contract-contract-type-id" class="form-label">Tipo de Contrato <span class="text-danger">*</span></label>
            <select id="contract-contract-type-id" name="contract_type_id" required class="form-select">
                <option value="">Seleccione el tipo...</option>
                @foreach($contractTypes as $type)
                    <option value="{{ $type->id }}" data-has-end-date="{{ $type->has_end_date ? '1' : '0' }}">
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
            <div class="invalid-feedback">Debe seleccionar un tipo de contrato.</div>
        </div>

        <!-- Fecha de Inicio -->
        <div class="col-md-6">
            <label for="contract-start-date" class="form-label">Fecha de Inicio <span class="text-danger">*</span></label>
            <input type="date" id="contract-start-date" name="start_date" required class="form-control">
            <div class="invalid-feedback">La fecha de inicio es obligatoria.</div>
        </div>

        <!-- Fecha de Fin (Condicional) -->
        <div class="col-md-6" id="contract-end-date-container" style="display: none;">
            <label for="contract-end-date" class="form-label">Fecha de Finalización <span class="text-danger">*</span></label>
            <input type="date" id="contract-end-date" name="end_date" class="form-control">
            <div class="invalid-feedback">La fecha de finalización es obligatoria para contratos temporales.</div>
        </div>

        <!-- Salario -->
        <div class="col-md-6">
            <label for="contract-salary" class="form-label">Salario (S/.) <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text">S/.</span>
                <input type="number" step="0.01" min="0" id="contract-salary" name="salary" class="form-control" placeholder="0.00" required>
            </div>
            <div class="invalid-feedback">Ingrese un salario válido.</div>
        </div>

        <!-- Período de Prueba -->
        <div class="col-md-6">
            <label for="contract-trial-period" class="form-label">Período de Prueba (Opcional)</label>
            <input type="text" id="contract-trial-period" name="trial_period" maxlength="50" class="form-control" placeholder="Ej. 3 meses">
            <div class="invalid-feedback">Ingrese un período de prueba válido.</div>
        </div>

        <!-- Estado -->
        <div class="col-md-12">
            <label for="contract-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
            <select id="contract-status" name="status" required class="form-select">
                <option value="1" selected>Activo</option>
                <option value="0">Inactivo / Finalizado</option>
            </select>
            <div class="invalid-feedback">Seleccione un estado.</div>
        </div>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Personal</dt>
        <dd class="col-sm-8" data-detail="personnel.full_name"></dd>
        <dt class="col-sm-4">Tipo de contrato</dt>
        <dd class="col-sm-8" data-detail="contract_type.name"></dd>
        <dt class="col-sm-4">Fecha de inicio</dt>
        <dd class="col-sm-8" data-detail="start_date"></dd>
        <dt class="col-sm-4">Fecha de fin</dt>
        <dd class="col-sm-8" data-detail="end_date" data-render-empty="Indefinido"></dd>
        <dt class="col-sm-4">Salario</dt>
        <dd class="col-sm-8" data-detail="salary" data-render="(v) => v ? 'S/. ' + parseFloat(v).toFixed(2) : '—'"></dd>
        <dt class="col-sm-4">Período de prueba</dt>
        <dd class="col-sm-8" data-detail="trial_period" data-render-empty="—"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('contract-modal');
        const contractTypeSelect = document.getElementById('contract-contract-type-id');
        const endDateContainer = document.getElementById('contract-end-date-container');
        const endDateInput = document.getElementById('contract-end-date');

        function checkEndDateVisibility() {
            if (!contractTypeSelect) return;
            const selectedOption = contractTypeSelect.options[contractTypeSelect.selectedIndex];
            const hasEndDate = selectedOption && selectedOption.getAttribute('data-has-end-date') === '1';

            if (hasEndDate) {
                endDateContainer.style.display = 'block';
                endDateInput.setAttribute('required', 'required');
            } else {
                endDateContainer.style.display = 'none';
                endDateInput.removeAttribute('required');
                endDateInput.value = '';
            }
        }

        if (contractTypeSelect) {
            contractTypeSelect.addEventListener('change', checkEndDateVisibility);
        }

        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', function () {
                setTimeout(checkEndDateVisibility, 50);
            });
            modalEl.addEventListener('shown.bs.modal', function () {
                checkEndDateVisibility();
            });
        }
    });
</script>
@endpush