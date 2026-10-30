<div class="modal fade" id="modal-substitute" tabindex="-1" aria-labelledby="modal-substitute-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content crud-modal">
            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true" style="background: #fff3cd; color: #856404;">
                        <i class="bi bi-arrow-left-right"></i>
                    </span>
                    <div>
                        <h2 class="modal-title" id="modal-substitute-title">Sustitución de Recurso</h2>
                        <p class="crud-modal-description" id="modal-sub-subtitle">Reemplazo de personal o vehículo en operación</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="form-substitute" action="" method="POST">
                @csrf
                <div class="modal-body">
                    {{-- Paso 1: Selección de Tipo de Sustitución --}}
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">1. ¿Qué recurso desea sustituir? <span class="text-danger">*</span></label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="type" id="sub-type-personal" value="personal" checked>
                            <label class="btn btn-outline-primary" for="sub-type-personal">
                                <i class="bi bi-person me-1"></i> Personal (Tripulante)
                            </label>

                            <input type="radio" class="btn-check" name="type" id="sub-type-vehicle" value="vehiculo">
                            <label class="btn btn-outline-primary" for="sub-type-vehicle">
                                <i class="bi bi-truck me-1"></i> Vehículo (Unidad)
                            </label>
                        </div>
                    </div>

                    {{-- Paso 2: Recurso Saliente y Recurso Entrante --}}
                    <div class="mb-3">
                        <label for="sub-outgoing-select" class="form-label small fw-bold">Recurso saliente (a reemplazar) <span class="text-danger">*</span></label>
                        <select id="sub-outgoing-select" class="form-select mb-2" required>
                            {{-- Llenado dinámico vía JS --}}
                        </select>
                        <input type="text" id="sub-outgoing-input" name="outgoing_resource" class="form-control" hidden>
                        <input type="hidden" id="sub-outgoing-role" name="role" value="">
                    </div>

                    <div class="mb-3">
                        <label for="sub-incoming" class="form-label small fw-bold">Recurso entrante (reemplazo o retén disponible) <span class="text-danger">*</span></label>
                        <input type="text" id="sub-incoming" name="incoming_resource" class="form-control"
                            list="list-incoming-personal" placeholder="Nombre del personal o código del nuevo vehículo" required>
                        <datalist id="list-incoming-personal">
                            @if (isset($availablePersonnel))
                                @foreach ($availablePersonnel as $p)
                                    <option value="{{ $p->first_name }} {{ $p->last_name }} ({{ $p->personnelType?->name ?? 'Personal' }})"
                                        data-role="{{ $p->personnelType?->name ?? '' }}">
                                        DNI: {{ $p->dni }}
                                    </option>
                                @endforeach
                            @endif
                        </datalist>
                        <datalist id="list-incoming-vehicle">
                            @if (isset($availableVehicles))
                                @foreach ($availableVehicles as $v)
                                    <option value="{{ $v->code }} ({{ $v->plate }}) - {{ $v->model?->name ?? $v->name ?? 'Vehículo' }}"></option>
                                @endforeach
                            @endif
                        </datalist>
                    </div>

                    @php
                        $catalogReasons = \App\Models\ChangeReason::active()->orderBy('name')->get();
                    @endphp
                    <div class="mb-2">
                        <label for="sub-reason-preset" class="form-label small fw-bold">Motivo predefinido</label>
                        <select id="sub-reason-preset" name="change_reason_id" class="form-select form-select-sm">
                            <option value="">-- Seleccione del catálogo o escriba abajo --</option>
                            @foreach ($catalogReasons as $cr)
                                <option value="{{ $cr->id }}" data-name="{{ $cr->name }}" data-desc="{{ $cr->description }}">
                                    {{ $cr->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="sub-reason" class="form-label small fw-bold">Motivo justificado / Detalle de la sustitución <span class="text-danger">*</span></label>
                        <textarea id="sub-reason" name="reason" class="form-control" rows="2"
                            placeholder="Ej: Ausencia injustificada, avería en bomba hidráulica, indisponibilidad médica..." required></textarea>
                    </div>

                    <div class="mb-2">
                        <label for="sub-authorized" class="form-label small fw-bold">Autorizado por</label>
                        <input type="text" id="sub-authorized" name="authorized_by" class="form-control"
                            placeholder="Ej: Supervisor de Operaciones / Hugo Delgado" value="{{ auth()->user()?->name ?? 'Supervisor de Turno' }}">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2"></i> Registrar Sustitución
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const subModal = document.getElementById('modal-substitute');
            const subForm = document.getElementById('form-substitute');
            const subSubtitle = document.getElementById('modal-sub-subtitle');
            const typePersonal = document.getElementById('sub-type-personal');
            const typeVehicle = document.getElementById('sub-type-vehicle');
            const outgoingSelect = document.getElementById('sub-outgoing-select');
            const outgoingInput = document.getElementById('sub-outgoing-input');
            const outgoingRole = document.getElementById('sub-outgoing-role');
            const incomingInput = document.getElementById('sub-incoming');

            let currentCrews = [];
            let currentVehicle = '';

            function updateOutgoingOptions() {
                outgoingSelect.innerHTML = '';
                incomingInput.value = '';
                if (typePersonal.checked) {
                    incomingInput.setAttribute('list', 'list-incoming-personal');
                    currentCrews.forEach(item => {
                        const name = typeof item === 'string' ? item : item.name;
                        const role = typeof item === 'string' ? 'Ayudante (Sustitución)' : (item.role || 'Ayudante');
                        const opt = document.createElement('option');
                        opt.value = name;
                        opt.dataset.role = role;
                        opt.textContent = `${role}: ${name}`;
                        outgoingSelect.appendChild(opt);
                    });
                    if (currentCrews.length > 0) {
                        const first = currentCrews[0];
                        outgoingInput.value = typeof first === 'string' ? first : first.name;
                        if (outgoingRole) outgoingRole.value = typeof first === 'string' ? '' : (first.role || '');
                    }
                    incomingInput.placeholder = 'Seleccione o escriba el nombre del nuevo tripulante';
                } else {
                    incomingInput.setAttribute('list', 'list-incoming-vehicle');
                    const opt = document.createElement('option');
                    opt.value = currentVehicle;
                    opt.textContent = currentVehicle + ' (Vehículo actual)';
                    outgoingSelect.appendChild(opt);
                    outgoingInput.value = currentVehicle;
                    if (outgoingRole) outgoingRole.value = '';
                    incomingInput.placeholder = 'Seleccione o escriba el código/placa del vehículo entrante';
                }
            }

            if (subModal) {
                subModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    if (!button) return;

                    const code = button.dataset.code || '';
                    subSubtitle.textContent = `Operación ${code}`;
                    subForm.action = button.dataset.action || '';
                    currentVehicle = button.dataset.vehicle || '';
                    currentCrews = JSON.parse(button.dataset.crews || '[]');

                    typePersonal.checked = true;
                    updateOutgoingOptions();
                });
            }

            outgoingSelect.addEventListener('change', function() {
                outgoingInput.value = this.value;
                const selOpt = this.options[this.selectedIndex];
                if (outgoingRole && selOpt) {
                    outgoingRole.value = selOpt.dataset.role || '';
                }
            });

            typePersonal.addEventListener('change', updateOutgoingOptions);
            typeVehicle.addEventListener('change', updateOutgoingOptions);

            const reasonPreset = document.getElementById('sub-reason-preset');
            const reasonTextarea = document.getElementById('sub-reason');
            if (reasonPreset && reasonTextarea) {
                reasonPreset.addEventListener('change', function() {
                    const opt = this.options[this.selectedIndex];
                    if (opt && opt.dataset.name) {
                        reasonTextarea.value = opt.dataset.desc
                            ? `${opt.dataset.name}: ${opt.dataset.desc}`
                            : opt.dataset.name;
                    }
                });
            }
        });
    </script>
@endpush
