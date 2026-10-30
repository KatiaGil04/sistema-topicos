@extends('layouts.admin.crud')

@section('title', 'Grupos de personal | Proyecto RSU')
@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@push('css')
    <link rel="stylesheet" href="{{ asset('css/admin/crud-scheduling.css') }}">
@endpush

@section('crud-content')
    <x-admin.crud-header title="Grupos de personal"
        description="Usa grupos como plantillas editables para generar recorridos diarios"
        button-text="Nuevo grupo" button-target="#group-modal" />

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>No se pudo guardar el grupo.</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card crud-table-card"><div class="card-body">
        <div class="crud-filters-panel">
            <div class="crud-filters" aria-label="Filtros de grupos de personal">
                <label class="crud-filter-field crud-filter-global-field"><span>Buscar</span><input type="search" id="groups-filter-global" class="form-control" placeholder="Buscar por nombre, zona o integrante"></label>
                <label class="crud-filter-field"><span>Zona</span><select id="groups-filter-zone" class="form-select"><option value="">Todas las zonas</option>@foreach ($zones as $zone)<option value="{{ $zone->name }}">{{ $zone->name }}</option>@endforeach</select></label>
                <label class="crud-filter-field"><span>Estado</span><select id="groups-filter-status" class="form-select"><option value="">Todos los estados</option><option value="Activo">Activo</option><option value="Inactivo">Inactivo</option></select></label>
                <button type="button" id="groups-filter-clear" class="btn btn-outline-secondary crud-filter-clear"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> <span>Limpiar</span></button>
            </div>
        </div>
        <div class="crud-data-panel">
        <table class="table crud-table align-middle" id="groups-table" style="width:100%">
            <thead><tr><th>Nombre</th><th>Turno</th><th>Zona</th><th>Vehículo</th><th>Conductor</th><th>Ayudantes</th><th>Días</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
                @foreach ($groups as $group)
                    <tr>
                        <td>{{ $group->name }}</td><td>{{ $group->shift }}</td><td>{{ $group->zone }}</td>
                        <td>{{ $vehicles->firstWhere('code', $group->vehicle)?->name ?? $group->vehicle }}</td>
                        <td>{{ $group->driver?->first_name }} {{ $group->driver?->last_name }}</td>
                        <td>{{ $group->assistantOne?->first_name }} {{ $group->assistantOne?->last_name }}@if ($group->assistantTwo), {{ $group->assistantTwo->first_name }} {{ $group->assistantTwo->last_name }}@endif</td>
                        <td>{{ collect($group->weekdays)->map(fn ($day) => [0 => 'Dom', 1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb'][$day])->implode(', ') }}</td>
                        <td><span class="crud-status crud-status-{{ $group->is_active ? 'active' : 'inactive' }}">{{ $group->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                        <td><div class="crud-actions">
                            <button type="button" class="crud-action crud-action-edit js-edit-group" title="Editar grupo" aria-label="Editar {{ $group->name }}"
                                data-bs-toggle="modal" data-bs-target="#group-modal"
                                data-id="{{ $group->id }}" data-name="{{ $group->name }}" data-zone="{{ $group->zone }}"
                                data-shift="{{ $group->shift }}" data-vehicle="{{ $group->vehicle }}"
                                data-driver="{{ $group->driver_id }}"
                                data-assistant-one="{{ $group->assistant_one_id }}" data-assistant-two="{{ $group->assistant_two_id }}"
                                data-weekdays="{{ implode(',', $group->weekdays) }}" data-active="{{ (int) $group->is_active }}">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.personnel-groups.destroy', $group) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este grupo? Los recorridos generados se conservarán.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="crud-action crud-action-delete" title="Eliminar grupo" aria-label="Eliminar {{ $group->name }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </div></div>

    <x-admin.crud-modal id="group-modal" title="Nuevo grupo de personal" icon="bi bi-people"
        form-id="group-form" title-id="group-modal-title" submit-text="Guardar grupo"
        :form-action="route('admin.personnel-groups.store')">
                <input type="hidden" name="_group_id" value="">
                    <p class="text-muted small">Esta es una plantilla. Podrás cambiar sus datos al crear una programación.</p>
                    <div class="row g-3">
                        <div class="col-md-6"><label for="group-name" class="form-label">Nombre del grupo *</label><input id="group-name" name="name" class="form-control" maxlength="100" required></div>
                        <div class="col-md-6"><label for="group-shift" class="form-label">Turno *</label><select id="group-shift" name="shift" class="form-select" required><option value="">Seleccione un turno</option>@foreach ($shifts as $shift)<option value="{{ $shift->name }}">{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }})</option>@endforeach</select></div>
                        <div class="col-md-6"><label for="group-zone" class="form-label">Zona *</label><select id="group-zone" name="zone" class="form-select" required><option value="">Seleccione una zona</option>@foreach ($zones as $zone)<option value="{{ $zone->name }}">{{ $zone->name }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label for="group-vehicle" class="form-label">Vehículo *</label><select id="group-vehicle" name="vehicle" class="form-select" required><option value="">Seleccione un vehículo</option>@foreach ($vehicles as $vehicle)<option value="{{ $vehicle->code }}" data-capacity="{{ $vehicle->occupant_capacity }}">{{ $vehicle->code }} · {{ $vehicle->name }} (Capacidad: {{ $vehicle->occupant_capacity }} personas)</option>@endforeach</select><div id="group-capacity" class="form-text"></div></div>
                        <div class="col-12"><fieldset><legend class="form-label fs-6">Días de trabajo *</legend><div class="row g-2">@foreach ([1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo'] as $day => $label)<div class="col-4"><label><input type="checkbox" name="weekdays[]" value="{{ $day }}"> {{ $label }}</label></div>@endforeach</div></fieldset></div>
                        <div class="col-12"><hr><p class="text-muted small mb-2">Elige la tripulación predeterminada. Su disponibilidad se comprobará al programar.</p></div>
                        @foreach (['driver_id' => 'Conductor', 'assistant_one_id' => 'Ayudante 1', 'assistant_two_id' => 'Ayudante 2'] as $field => $label)
                            <div class="{{ $field === 'driver_id' ? 'col-12' : 'col-md-6' }}"><label for="group-{{ $field }}" class="form-label">{{ $label }} *</label><input type="search" class="form-control mb-2 js-group-person-search" data-select="group-{{ $field }}" aria-label="Buscar {{ strtolower($label) }}" placeholder="Buscar por nombre o DNI"><select id="group-{{ $field }}" name="{{ $field }}" class="form-select" required><option value="">Seleccione una persona</option>@foreach ($field === 'driver_id' ? $drivers : $people as $person)<option value="{{ $person->id }}">{{ $person->first_name }} {{ $person->last_name }} · {{ $person->dni }}</option>@endforeach</select></div>
                        @endforeach
                        <div class="col-12 text-danger small" id="group-crew-feedback" role="alert" hidden></div>
                        <div class="col-md-6" id="group-status-field" hidden><label for="group-active" class="form-label">Estado</label><select id="group-active" name="is_active" class="form-select" disabled><option value="1">Activo</option><option value="0">Inactivo</option></select></div>
                    </div>
    </x-admin.crud-modal>
@stop

@section('js')
    <script src="{{ asset('js/admin/crew-selection.js') }}"></script>
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#groups-table', order: [[0, 'asc']],
                globalFilter: '#groups-filter-global',
                statusFilter: { input: '#groups-filter-status', column: 7 },
                extraFilters: [{ input: '#groups-filter-zone', column: 2 }],
                clearButton: '#groups-filter-clear',
                language: {
                    emptyTable: 'No hay grupos registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 grupos',
                    infoFiltered: '(filtrado de _MAX_ grupos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ grupos',
                    zeroRecords: 'No se encontraron grupos',
                },
            });
            const form = document.getElementById('group-form');
            form.noValidate = false;
            const baseAction = @json(route('admin.personnel-groups.store'));
            const baseUrl = @json(route('admin.personnel-groups.index'));
            const title = document.getElementById('group-modal-title');
            const capacity = document.getElementById('group-capacity');
            const statusField = document.getElementById('group-status-field');
            const crew = AdminCrewSelection.init(form, document.getElementById('group-crew-feedback'));
            document.getElementById('group-modal').addEventListener('show.bs.modal', event => {
                form.reset();
                form.querySelectorAll('.js-group-person-search').forEach(input => { input.value = ''; });
                form.querySelectorAll('option[hidden]').forEach(option => { option.hidden = false; });
                form.action = baseAction;
                form.elements._method.value = 'POST';
                form.elements._group_id.value = '';
                title.textContent = 'Nuevo grupo de personal';
                statusField.hidden = true;
                form.elements.is_active.disabled = true;
                const button = event.relatedTarget;
                if (button?.classList.contains('js-edit-group')) {
                    const data = button.dataset;
                    form.action = baseUrl + '/' + data.id;
                    form.elements._method.value = 'PUT';
                    form.elements._group_id.value = data.id;
                    title.textContent = 'Editar grupo de personal';
                    statusField.hidden = false;
                    form.elements.is_active.disabled = false;
                    for (const field of ['name', 'zone', 'shift', 'vehicle', 'driver_id', 'assistant_one_id', 'assistant_two_id', 'is_active']) {
                        const key = ({driver_id: 'driver', assistant_one_id: 'assistantOne', assistant_two_id: 'assistantTwo', is_active: 'active'})[field] || field;
                        form.elements[field].value = data[key] || '';
                    }
                    const days = data.weekdays.split(',');
                    form.querySelectorAll('[name="weekdays[]"]').forEach(input => { input.checked = days.includes(input.value); });
                }
                capacity.textContent = form.elements.vehicle.selectedOptions[0]?.dataset.capacity ? 'Capacidad: ' + form.elements.vehicle.selectedOptions[0].dataset.capacity + ' personas.' : '';
                crew.refresh();
            });
            form.elements.vehicle.addEventListener('change', () => {
                capacity.textContent = form.elements.vehicle.selectedOptions[0]?.dataset.capacity ? 'Capacidad: ' + form.elements.vehicle.selectedOptions[0].dataset.capacity + ' personas.' : '';
            });
            const previous = @json(old());
            if (@json($errors->any()) && previous.name) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('group-modal')).show();
                if (previous._group_id) {
                    form.action = baseUrl + '/' + previous._group_id;
                    form.elements._method.value = 'PUT';
                    form.elements._group_id.value = previous._group_id;
                    title.textContent = 'Editar grupo de personal';
                    statusField.hidden = false;
                    form.elements.is_active.disabled = false;
                }
                for (const field of ['name', 'zone', 'shift', 'vehicle', 'driver_id', 'assistant_one_id', 'assistant_two_id', 'is_active']) {
                    if (previous[field] !== undefined) form.elements[field].value = previous[field] || '';
                }
                form.querySelectorAll('[name="weekdays[]"]').forEach(input => { input.checked = (previous.weekdays || []).includes(input.value); });
                crew.refresh();
            }
        });
    </script>
@stop
