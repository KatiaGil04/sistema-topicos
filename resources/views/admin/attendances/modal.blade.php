<x-admin.crud-modal
    id="attendance-modal"
    crud
    icon="bi bi-clock-history"
    title="Registrar asistencia"
    detail-title="Detalle de la asistencia"
    submit-text="Registrar asistencia"
    :form-action="route('admin.attendances.store')"
>
    <!-- Personal -->
    <div class="mb-3">
        <label for="attendance-personnel-id" class="form-label">Personal <span class="text-danger">*</span></label>
        <select id="attendance-personnel-id" name="personnel_id" required class="form-select select2" data-placeholder="Seleccione al personal...">
            <option value="">Seleccione al personal...</option>
            @foreach($personnel as $p)
                <option value="{{ $p->id }}">{{ $p->first_name }} {{ $p->last_name }} (DNI: {{$p->dni }})</option>
            @endforeach
        </select>
    </div>

    <div class="row">
        <!-- Fecha (Precargada y deshabilitada) -->
        <div class="col-md-6 mb-3">
            <label for="attendance-date" class="form-label">Fecha del sistema</label>
            <input type="date" id="attendance-date" class="form-control" disabled>
        </div>

        <!-- Hora (Precargada y deshabilitada) -->
        <div class="col-md-6 mb-3">
            <label for="attendance-time" class="form-label">Hora actual</label>
            <input type="time" id="attendance-time" class="form-control" disabled>
        </div>
    </div>

    <!-- Estado -->
    <div class="mb-3">
        <label for="attendance-status" class="form-label">Estado de asistencia <span class="text-danger">*</span></label>
        <select id="attendance-status" name="status" required class="form-select">
            <option value="1" selected>Presente</option>
            <option value="0">Ausente</option>
        </select>
    </div>

    <!-- Notas adicionales -->
    <div class="mb-1">
        <label for="attendance-notes" class="form-label">Notas adicionales</label>
        <textarea id="attendance-notes" name="notes" rows="3" maxlength="500" class="form-control"
            placeholder="Observaciones o notas adicionales (opcional)"></textarea>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Personal</dt>
        <dd class="col-sm-8" data-detail="personnel_name"></dd>
        <dt class="col-sm-4">DNI</dt>
        <dd class="col-sm-8" data-detail="dni"></dd>
        <dt class="col-sm-4">Turno asignado</dt>
        <dd class="col-sm-8" data-detail="shift_name"></dd>
        <dt class="col-sm-4">Fecha y Hora</dt>
        <dd class="col-sm-8">
            <span data-detail="date"></span> <span data-detail="time"></span>
        </dd>
        <dt class="col-sm-4">Tipo detectado</dt>
        <dd class="col-sm-8" data-detail="type_name"></dd>
        <dt class="col-sm-4">Estado</dt>
        <dd class="col-sm-8" data-detail="status_name"></dd>
        <dt class="col-sm-4">Notas</dt>
        <dd class="col-sm-8" data-detail="notes"></dd>
        <dt class="col-sm-4">Registro en sistema</dt>
        <dd class="col-sm-8" data-detail="created_at"></dd>
    </x-slot:details>
</x-admin.crud-modal>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalElement = document.getElementById('attendance-modal');
        
        if (!modalElement) return;

        // Usamos shown.bs.modal para asegurarnos de que actúe después del script genérico
        modalElement.addEventListener('shown.bs.modal', (event) => {
            const isDetailOnly = modalElement.querySelector('.crud-modal-details')?.hidden === false;

            if (!isDetailOnly) {
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                
                const currentDateStr = `${year}-${month}-${day}`;
                const currentTimeShort = `${hours}:${minutes}`;

                const dateInput = document.getElementById('attendance-date');
                const timeInput = document.getElementById('attendance-time');

                if (dateInput) dateInput.value = currentDateStr;
                if (timeInput) timeInput.value = currentTimeShort;
            }
        });
    });
</script>