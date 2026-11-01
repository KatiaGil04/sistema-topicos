@extends('layouts.admin.crud')

@section('title', 'Programaciones | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@push('css')
    <link rel="stylesheet" href="{{ asset('css/admin/crud-scheduling.css') }}">
@endpush

@section('crud-content')
    <x-admin.crud-header title="Programaciones"
        description="Consulta y administra los recorridos generados por día"
        button-text="Nueva programación" button-target="#single-modal">
        <x-slot:actions>
            <button class="crud-header__button" type="button" data-bs-toggle="modal" data-bs-target="#mass-modal">
                <i class="bi bi-calendar-week" aria-hidden="true"></i>
                <span>Programación masiva</span>
            </button>
        </x-slot:actions>
    </x-admin.crud-header>

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de programaciones">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="schedules-filter-global" class="form-control"
                            placeholder="Buscar por zona, vehículo o personal">
                    </label>
                    <label class="crud-filter-field">
                        <span>Zona</span>
                        <select id="schedules-filter-zone" class="form-select">
                            <option value="">Todas las zonas</option>
                            @foreach ($availableZones ?? $zones as $zoneItem)
                                @php $zoneName = is_string($zoneItem) ? $zoneItem : $zoneItem->name; @endphp
                                <option value="{{ $zoneName }}">{{ $zoneName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Turno</span>
                        <select id="schedules-filter-shift" class="form-select">
                            <option value="">Todos los turnos</option>
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->name }}">{{ $shift->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="schedules-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="Programado">Programado</option>
                            <option value="Reprogramado">Reprogramado</option>
                            <option value="Finalizada">Finalizada</option>
                        </select>
                    </label>
                    <button type="button" id="schedules-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="schedules-table" class="table crud-table align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Zona</th>
                            <th>Turno</th>
                            <th>Vehículo</th>
                            <th>Conductor</th>
                            <th>Ayudantes</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($operations as $operation)
                            @php
                                $groupId = $operation->personnel_group_id ?? $operation->schedule?->personnel_group_id;
                                $conductorCrew = $operation->activeCrews->firstWhere('role', 'Conductor');
                                $ayudante1Crew = $operation->activeCrews->firstWhere('role', 'Ayudante 1');
                                $ayudante2Crew = $operation->activeCrews->firstWhere('role', 'Ayudante 2');
                                $ayudantesText = $operation->activeCrews->filter(fn ($crew) => str_starts_with($crew->role, 'Ayudante'))->pluck('person_name')->implode(', ') ?: '—';
                                $statusLabel = $operation->status === \App\Models\Operation::STATUS_RESCHEDULED
                                    ? 'Reprogramado'
                                    : ($operation->status === \App\Models\Operation::STATUS_SCHEDULED ? 'Programado' : ($operation->status === \App\Models\Operation::STATUS_FINISHED ? 'Finalizada' : str_replace('_', ' ', $operation->status)));
                            @endphp
                            <tr>
                                <td data-order="{{ $operation->date->format('Y-m-d') }}">{{ $operation->date->format('d/m/Y') }}</td>
                                <td data-search="{{ $statusLabel }}">
                                    @if ($operation->status === \App\Models\Operation::STATUS_RESCHEDULED)
                                        <span class="crud-status crud-status-rescheduled"><i class="bi bi-arrow-repeat me-1"></i>Reprogramado</span>
                                    @elseif ($operation->status === \App\Models\Operation::STATUS_SCHEDULED)
                                        <span class="crud-status crud-status-scheduled"><i class="bi bi-calendar-check me-1"></i>Programado</span>
                                    @elseif ($operation->status === \App\Models\Operation::STATUS_FINISHED)
                                        <span class="crud-status crud-status-finished"><i class="bi bi-check-circle me-1"></i>Finalizada</span>
                                    @else
                                        <span class="crud-status crud-status-inactive">{{ $statusLabel }}</span>
                                    @endif
                                </td>
                                <td>{{ $operation->zone }}</td>
                                <td>{{ $operation->shift }}</td>
                                <td>{{ $operation->vehicle }}</td>
                                <td>{{ $conductorCrew?->person_name ?? ($operation->driver ? $operation->driver->first_name.' '.$operation->driver->last_name : '—') }}</td>
                                <td>{{ $ayudantesText }}</td>
                                <td>
                                    <div class="crud-actions">
                                        {{-- 3) Detalles del Grupo --}}
                                        <button class="crud-action crud-action-view js-view-details" type="button"
                                            data-id="{{ $operation->id }}"
                                            title="Ver detalles del grupo" aria-label="Ver detalles de {{ $operation->code }}">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        {{-- 2) Modificar Programación --}}
                                        @if (in_array($operation->status, [\App\Models\Operation::STATUS_SCHEDULED, \App\Models\Operation::STATUS_RESCHEDULED]))
                                            <button class="crud-action crud-action-edit js-open-reschedule" type="button"
                                                data-id="{{ $operation->id }}"
                                                data-code="{{ $operation->code }}"
                                                data-date="{{ $operation->date->format('d/m/Y') }}"
                                                data-iso-date="{{ $operation->date->format('Y-m-d') }}"
                                                data-zone="{{ $operation->zone }}"
                                                data-shift="{{ $operation->shift }}"
                                                data-vehicle="{{ $operation->vehicle }}"
                                                data-driver-id="{{ $operation->driver_id ?? $conductorCrew?->dni }}"
                                                data-driver-name="{{ $conductorCrew?->person_name ?? '—' }}"
                                                data-assistant-one-id="{{ $operation->assistant_one_id ?? $ayudante1Crew?->dni }}"
                                                data-assistant-one-name="{{ $ayudante1Crew?->person_name ?? '—' }}"
                                                data-assistant-two-id="{{ $operation->assistant_two_id ?? $ayudante2Crew?->dni }}"
                                                data-assistant-two-name="{{ $ayudante2Crew?->person_name ?? '' }}"
                                                title="Modificar programación">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>

                                            <form method="POST" action="{{ route('admin.schedules.destroy', $operation) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este recorrido programado?')">
                                                @csrf @method('DELETE')
                                                <button class="crud-action crud-action-delete" type="submit" title="Eliminar" aria-label="Eliminar {{ $operation->code }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.schedules.finish', $operation) }}" class="d-inline" onsubmit="return confirm('¿Finalizar esta programación?')">
                                                @csrf
                                                <button class="crud-action crud-action-toggle-on" type="submit" title="Finalizar programación" aria-label="Finalizar {{ $operation->code }}"><i class="bi bi-check-circle"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 1) MODAL PROGRAMACIÓN MASIVA --}}
    <div class="modal fade" id="mass-modal" tabindex="-1" aria-labelledby="mass-modal-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-scrollable crud-modal-dialog">
            <div class="modal-content">
                <form id="mass-form" method="POST" action="{{ route('admin.schedules.bulk') }}" data-validate-url="{{ route('admin.schedules.validate') }}">
                    @csrf
                    <input type="hidden" name="mode" value="mass">
                    <input type="hidden" name="validation_token" value="">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold" id="mass-modal-title"><i class="bi bi-calendar-week me-2"></i> Programación Masiva</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        {{-- Fechas y botón Validar --}}
                        <div class="row g-3 align-items-end mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold" for="mass-start">Fecha de inicio: *</label>
                                <input class="form-control" id="mass-start" type="date" name="start_date" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold" for="mass-end">Fecha de fin: *</label>
                                <input class="form-control" id="mass-end" type="date" name="end_date" required>
                                <div class="invalid-feedback js-date-feedback" id="mass-date-feedback" role="alert" hidden></div>
                            </div>
                            <div class="col-md-4">
                                <button class="btn btn-outline-success w-100 fw-bold js-validate-mass" type="button">
                                    <i class="bi bi-check-circle me-1"></i> Validar Disponibilidad
                                </button>
                            </div>
                        </div>

                        {{-- Filtrar por Turno --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold d-block mb-1">Filtrar por Turno:</label>
                            <div class="btn-group" role="group" aria-label="Filtro por turno">
                                <button type="button" class="btn btn-sm btn-primary js-shift-filter active" data-shift="all">Todos los Turnos</button>
                                @foreach ($shifts as $shift)
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-shift-filter" data-shift="{{ $shift->name }}">{{ $shift->name }}</button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Días Feriados en el Rango Seleccionado --}}
                        <div class="card mb-3 bg-light border">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                                    <strong class="text-secondary small"><i class="bi bi-calendar-event me-1"></i> Días Feriados en el Rango Seleccionado:</strong>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="mass-exclude-holidays" name="exclude_holidays" value="1" checked>
                                        <label class="form-check-label small fw-bold" for="mass-exclude-holidays" id="mass-holidays-count-label">Excluir días feriados</label>
                                    </div>
                                </div>
                                <div class="small">
                                    <div class="d-flex align-items-start gap-2 flex-wrap">
                                        <strong class="text-nowrap mt-1">Feriados encontrados:</strong>
                                        <div id="mass-holidays-list" class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="text-muted">Seleccione un rango de fechas para ver sus feriados</span>
                                        </div>
                                    </div>
                                    <div class="text-muted fst-italic mt-1" style="font-size: 0.72rem;">
                                        <i class="bi bi-info-circle me-1"></i> Marca o desmarca individualmente cada feriado para incluirlo o excluirlo de la programación.
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Grupos de Trabajo --}}
                        <h5 class="fw-bold mb-2">Grupos de Trabajo</h5>
                        <div class="row g-3" id="mass-groups-container">
                            @forelse ($groups as $group)
                                <div class="col-md-4 js-mass-group-col" data-shift="{{ $group->shift }}">
                                    <div class="mass-card h-100">
                                        <div class="mass-card-header">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input js-mass-group-checkbox" type="checkbox" name="group_ids[]" value="{{ $group->id }}" id="group-chk-{{ $group->id }}" checked>
                                                <label class="form-check-label fw-bold text-uppercase" for="group-chk-{{ $group->id }}">{{ $group->name }}</label>
                                            </div>
                                        </div>
                                        <div class="mass-card-body">
                                            <div class="mb-1"><strong>Zona:</strong> {{ $group->zone }}</div>
                                            <div class="mb-1"><strong>Turno:</strong> <span class="badge bg-info text-dark">{{ $group->shift }}</span></div>
                                            <div class="mb-1"><strong>Días:</strong> {{ collect($group->weekdays)->map(fn ($d) => [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado', 0=>'Domingo'][$d] ?? $d)->implode(', ') }}</div>
                                            <div class="mb-2"><strong>Vehículo:</strong> <span class="badge bg-primary">{{ $group->vehicle }} (Capacidad: {{ $availableVehicles->firstWhere('code', $group->vehicle)?->occupant_capacity ?? 2 }})</span></div>

                                            <div class="mb-2">
                                                <label class="form-label" for="driver-grp-{{ $group->id }}">Conductor:</label>
                                                <select class="form-select form-select-sm js-group-driver" id="driver-grp-{{ $group->id }}" name="group_data[{{ $group->id }}][driver_id]">
                                                    @foreach ($drivers as $driver)
                                                        <option value="{{ $driver->id }}" @selected($driver->id == $group->driver_id)>{{ $driver->first_name }} {{ $driver->last_name }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="crew-feedback-pill crew-feedback-neutral js-feedback-driver" data-group="{{ $group->id }}">● Seleccione fechas para validar</div>
                                            </div>

                                            <div class="mb-2">
                                                <label class="form-label" for="a1-grp-{{ $group->id }}">Ayudante 1:</label>
                                                <select class="form-select form-select-sm js-group-assistant-one" id="a1-grp-{{ $group->id }}" name="group_data[{{ $group->id }}][assistant_one_id]">
                                                    @foreach ($people as $person)
                                                        <option value="{{ $person->id }}" @selected($person->id == $group->assistant_one_id)>{{ $person->first_name }} {{ $person->last_name }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="crew-feedback-pill crew-feedback-neutral js-feedback-assistant-one" data-group="{{ $group->id }}">● Seleccione fechas para validar</div>
                                            </div>

                                            <div class="mb-1">
                                                <label class="form-label" for="a2-grp-{{ $group->id }}">Ayudante 2:</label>
                                                <select class="form-select form-select-sm js-group-assistant-two" id="a2-grp-{{ $group->id }}" name="group_data[{{ $group->id }}][assistant_two_id]">
                                                    <option value="">Sin ayudante 2</option>
                                                    @foreach ($people as $person)
                                                        <option value="{{ $person->id }}" @selected($person->id == $group->assistant_two_id)>{{ $person->first_name }} {{ $person->last_name }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="crew-feedback-pill crew-feedback-neutral js-feedback-assistant-two" data-group="{{ $group->id }}">● Seleccione fechas para validar</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-muted">Primero registre grupos de personal activos.</div>
                            @endforelse
                        </div>

                        {{-- Resultado de Validación General --}}
                        <div class="val-general-box mt-4" id="mass-general-validation" style="display: none;">
                            <div class="val-general-header">
                                <span><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i> Resultado de Validación General</span>
                                <div>
                                    <span class="badge bg-danger me-1 js-count-errors">Con Errores: 0</span>
                                    <span class="badge bg-warning text-dark js-count-warnings">Con Advertencias: 0</span>
                                </div>
                            </div>
                            <div class="val-general-body">
                                <div class="alert alert-info py-2 small mb-2 js-val-uncovered" style="display: none;"></div>
                                <div class="mb-2 js-val-errors-section" style="display: none;">
                                    <div class="text-danger fw-bold mb-1">● Errores:</div>
                                    <ul class="mb-0 small text-danger ps-3 js-val-errors-list"></ul>
                                </div>
                                <div class="mb-0 js-val-warnings-section" style="display: none;">
                                    <div class="text-warning text-dark fw-bold mb-1">▲ Advertencias:</div>
                                    <ul class="mb-0 small text-secondary ps-3 js-val-warnings-list"></ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer d-flex justify-content-between">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i> Cancelar</button>
                        <button type="submit" class="btn btn-primary js-mass-submit" disabled><i class="bi bi-floppy me-1"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 2) MODAL MODIFICAR PROGRAMACIÓN --}}
    <div class="modal fade" id="reschedule-modal" tabindex="-1" aria-labelledby="reschedule-modal-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-scrollable crud-modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="reschedule-modal-title"><i class="bi bi-arrow-repeat me-2"></i> Modificar Programación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-light border py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <strong>Recorrido:</strong> <span id="reschedule-code" class="text-primary fw-bold"></span> &bull;
                            <strong>Fecha:</strong> <span id="reschedule-date" class="fw-bold"></span> &bull;
                            <strong>Zona:</strong> <span id="reschedule-zone"></span>
                        </div>
                        <span class="badge bg-warning text-dark"><i class="bi bi-info-circle me-1"></i> Por cada cambio se debe especificar el motivo</span>
                    </div>

                    {{-- 3 Columnas de Cambio: Turno, Vehículo, Personal --}}
                    <div class="row g-3 mb-4">
                        {{-- Cambio de turno (Azul) --}}
                        <div class="col-lg-4">
                            <div class="card reschedule-card-shift h-100">
                                <div class="card-header bg-primary text-white fw-bold">
                                    <i class="bi bi-clock me-1"></i> Cambio de turno
                                </div>
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Turno actual</label>
                                            <input type="text" class="form-control form-control-sm bg-light" id="reschedule-current-shift" readonly>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Nuevo Turno</label>
                                            <select class="form-select form-select-sm" id="reschedule-new-shift">
                                                <option value="">Seleccione un nuevo turno</option>
                                                @foreach ($availableShifts as $sh)
                                                    <option value="{{ $sh->name }}">{{ $sh->name }} ({{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Motivo predefinido</label>
                                            <select class="form-select form-select-sm" id="reschedule-shift-reason">
                                                <option value="">Seleccione un motivo</option>
                                                @foreach ($predefinedReasons['shift'] as $reason)
                                                    <option value="{{ $reason }}">{{ $reason }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Motivo del cambio <span class="text-muted fw-normal">(Se completará automáticamente)</span></label>
                                            <textarea class="form-control form-control-sm" id="reschedule-shift-desc" rows="2" placeholder="Ingrese el motivo del cambio de turno"></textarea>
                                        </div>
                                        <div class="field-status-badge alert alert-success py-1 small mb-2" id="reschedule-shift-feedback"></div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm w-100 mt-2 js-add-shift-change">
                                        <i class="bi bi-plus-lg me-1"></i> Agregar cambio
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Cambio de Vehículo (Amarillo) --}}
                        <div class="col-lg-4">
                            <div class="card reschedule-card-vehicle h-100">
                                <div class="card-header bg-warning text-dark fw-bold">
                                    <i class="bi bi-truck me-1"></i> Cambio de Vehículo
                                </div>
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Vehículo actual</label>
                                            <input type="text" class="form-control form-control-sm bg-light" id="reschedule-current-vehicle" readonly>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Nuevo vehículo</label>
                                            <select class="form-select form-select-sm" id="reschedule-new-vehicle">
                                                <option value="">Seleccione un nuevo vehículo</option>
                                                @foreach ($availableVehicles as $veh)
                                                    <option value="{{ $veh->code }}" data-name="{{ $veh->name }}">{{ $veh->name }} &bull; {{ $veh->code }} (Cap: {{ $veh->occupant_capacity }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Motivo predefinido</label>
                                            <select class="form-select form-select-sm" id="reschedule-vehicle-reason">
                                                <option value="">Seleccione un motivo</option>
                                                @foreach ($predefinedReasons['vehicle'] as $reason)
                                                    <option value="{{ $reason }}">{{ $reason }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Motivo del cambio <span class="text-muted fw-normal">(Se completará automáticamente)</span></label>
                                            <textarea class="form-control form-control-sm" id="reschedule-vehicle-desc" rows="2" placeholder="Ingrese el motivo del cambio de vehículo"></textarea>
                                        </div>
                                        <div class="field-status-badge alert alert-success py-1 small mb-2" id="reschedule-vehicle-feedback"></div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm w-100 mt-2 js-add-vehicle-change">
                                        <i class="bi bi-plus-lg me-1"></i> Agregar cambio
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Cambio de Personal (Verde) --}}
                        <div class="col-lg-4">
                            <div class="card reschedule-card-personnel h-100">
                                <div class="card-header bg-success text-white fw-bold">
                                    <i class="bi bi-people-fill me-1"></i> Cambio de Personal
                                </div>
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Personal actual</label>
                                            <select class="form-select form-select-sm" id="reschedule-current-person">
                                                <option value="">Seleccione un personal</option>
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Nuevo personal</label>
                                            <select class="form-select form-select-sm" id="reschedule-new-person">
                                                <option value="">Buscar empleado disponible...</option>
                                                @foreach ($allPersonnel as $person)
                                                    <option value="{{ $person->id }}" data-type="{{ $person->personnelType?->name }}">{{ $person->first_name }} {{ $person->last_name }} &bull; {{ $person->personnelType?->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Motivo predefinido</label>
                                            <select class="form-select form-select-sm" id="reschedule-person-reason">
                                                <option value="">Seleccione un motivo</option>
                                                @foreach ($predefinedReasons['personnel'] as $reason)
                                                    <option value="{{ $reason }}">{{ $reason }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Motivo del cambio <span class="text-muted fw-normal">(Se completará automáticamente)</span></label>
                                            <textarea class="form-control form-control-sm" id="reschedule-person-desc" rows="2" placeholder="Ingrese el motivo del cambio de personal"></textarea>
                                        </div>
                                        <div class="field-status-badge alert alert-success py-1 small mb-2" id="reschedule-person-feedback"></div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm w-100 mt-2 js-add-person-change">
                                        <i class="bi bi-plus-lg me-1"></i> Agregar cambio
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabla de Cambios Registrados --}}
                    <div class="card border">
                        <div class="card-header bg-primary text-white fw-bold py-2">
                            <i class="bi bi-card-checklist me-1"></i> Cambios Registrados
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-bordered table-striped align-middle mb-0" id="reschedule-changes-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tipo de cambio</th>
                                        <th>Valor anterior</th>
                                        <th>Valor nuevo</th>
                                        <th>Motivo</th>
                                        <th>Descripción</th>
                                        <th class="text-center" style="width: 80px;">Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="reschedule-changes-tbody">
                                    <tr id="reschedule-no-changes-row">
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-info-circle me-1"></i> No hay cambios registrados. Agregue cambios usando los botones superiores.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i> Cancelar</button>
                    <button type="button" class="btn btn-primary js-save-reschedule" disabled><i class="bi bi-floppy me-1"></i> Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    {{-- 3) MODAL DETALLES DEL GRUPO (HISTORIAL Y TRIPULACIÓN) --}}
    <div class="modal fade" id="details-modal" tabindex="-1" aria-labelledby="details-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable crud-modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="details-modal-title"><i class="bi bi-info-circle me-2"></i> Detalles del Grupo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    {{-- Encabezado del grupo --}}
                    <div class="alert alert-light border py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <strong class="fs-6" id="details-group-name"></strong> &bull;
                            <span id="details-date"></span> &bull;
                            <strong>Zona:</strong> <span id="details-zone"></span> &bull;
                            <strong>Turno:</strong> <span id="details-shift"></span> &bull;
                            <strong>Vehículo:</strong> <span id="details-vehicle"></span>
                        </div>
                        <div id="details-status-badge"></div>
                    </div>

                    {{-- Personal Asignado --}}
                    <div class="card mb-3 border">
                        <div class="details-section-header details-header-crews">
                            <i class="bi bi-people-fill me-1"></i> Personal Asignado
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 160px;">ROL</th>
                                        <th>NOMBRE</th>
                                    </tr>
                                </thead>
                                <tbody id="details-crews-tbody">
                                    <tr><td colspan="2" class="text-center text-muted py-3">Cargando...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Historial de Cambios --}}
                    <div class="card border">
                        <div class="details-section-header details-header-changes">
                            <i class="bi bi-clock-history me-1"></i> Historial de Cambios
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-hover table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>FECHA</th>
                                        <th>TIPO</th>
                                        <th>ANTERIOR</th>
                                        <th>NUEVO</th>
                                        <th>MOTIVO</th>
                                    </tr>
                                </thead>
                                <tbody id="details-changes-tbody">
                                    <tr><td colspan="5" class="text-center text-muted py-3">Cargando...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-danger px-4" data-bs-dismiss="modal"><i class="bi bi-x me-1"></i> Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL NUEVA PROGRAMACIÓN INDIVIDUAL (EXISTENTE) --}}
    <x-admin.crud-modal id="single-modal" title="Nueva Programación" icon="bi bi-calendar-plus"
        form-id="single-form" title-id="single-title" submit-text="Guardar"
        :form-action="route('admin.schedules.store')" :data-validate-url="route('admin.schedules.validate')">
            <input type="hidden" name="mode" value="single"><input type="hidden" name="validation_token" value="">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="single-start">Fecha de inicio *</label><input class="form-control" id="single-start" type="date" name="start_date" required></div>
                <div class="col-md-4"><label class="form-label" for="single-end">Fecha de fin *</label><input class="form-control" id="single-end" type="date" name="end_date" aria-describedby="single-date-feedback" required><div class="invalid-feedback js-date-feedback" id="single-date-feedback" role="alert" hidden></div></div>
                <div class="col-md-4 d-flex align-items-end"><button class="btn btn-outline-info w-100 js-validate" type="button">Validar Disponibilidad</button></div>
                <div class="col-12"><label class="form-label" for="single-group">Grupo de Personal *</label><select class="form-select" id="single-group" name="group_id" required><option value="">Seleccione un grupo</option>@foreach ($groups as $group)<option value="{{ $group->id }}" data-driver="{{ $group->driver_id }}" data-assistant-one="{{ $group->assistant_one_id }}" data-assistant-two="{{ $group->assistant_two_id }}" data-weekdays="{{ implode(',', $group->weekdays) }}" data-zone="{{ $group->zone }}" data-shift="{{ $group->shift }}" data-vehicle="{{ $group->vehicle }}" data-route="{{ $group->route_name }}">{{ $group->name }} · {{ $group->zone }} · {{ $group->shift }}</option>@endforeach</select><div class="form-text"><a href="{{ route('admin.personnel-groups.index') }}">Crear un grupo de personal</a> si todavía no existe.</div></div>
                <div class="col-12"><div class="alert alert-info py-2 mb-0" id="group-summary">Seleccione un grupo para cargar sus integrantes y días.</div></div>
                <div class="col-md-4"><label class="form-label" for="single-zone">Zona *</label><select class="form-select" id="single-zone" name="zone" required><option value="">Seleccione</option>@foreach ($availableZones as $zone)<option value="{{ $zone->name }}">{{ $zone->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label" for="single-shift">Turno *</label><select class="form-select" id="single-shift" name="shift" required><option value="">Seleccione</option>@foreach ($availableShifts as $shift)<option value="{{ $shift->name }}">{{ $shift->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label" for="single-vehicle">Vehículo *</label><select class="form-select" id="single-vehicle" name="vehicle" required><option value="">Seleccione</option>@foreach ($availableVehicles as $vehicle)<option value="{{ $vehicle->code }}">{{ $vehicle->code }} · {{ $vehicle->name }} (Capacidad: {{ $vehicle->occupant_capacity }} personas)</option>@endforeach</select></div>
                <div class="col-12"><label class="form-label" for="single-route">Ruta *</label><input class="form-control" id="single-route" name="route_name" maxlength="150" required></div>
                @foreach (['driver_id' => 'Conductor *', 'assistant_one_id' => 'Ayudante 1 *', 'assistant_two_id' => 'Ayudante 2'] as $field => $label)
                    <div class="col-md-4"><label class="form-label" for="single-{{ $field }}">{{ $label }}</label><select class="form-select" id="single-{{ $field }}" name="{{ $field }}" @required($field !== 'assistant_two_id')><option value="">Seleccione</option>@foreach ($field === 'driver_id' ? $drivers : $people as $person)<option value="{{ $person->id }}">{{ $person->first_name }} {{ $person->last_name }}</option>@endforeach</select></div>
                @endforeach
                <div class="col-12 text-danger small" id="single-crew-feedback" role="alert" hidden></div>
                <div class="col-12"><fieldset><legend class="form-label fs-6">Días de trabajo *</legend><div class="d-flex flex-wrap gap-3">@foreach ([1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo'] as $day => $label)<label><input type="checkbox" name="weekdays[]" value="{{ $day }}"> {{ $label }}</label>@endforeach</div></fieldset></div>
                <div class="col-12"><label class="form-label" for="single-notes">Observaciones</label><textarea class="form-control" id="single-notes" name="notes" rows="2" maxlength="1000"></textarea></div>
                <div class="col-12"><div class="alert alert-info mb-0 js-validation-result" role="status">Los datos han cambiado. Valide la disponibilidad antes de guardar.</div></div>
            </div>
    </x-admin.crud-modal>
@stop

@section('js')
    <script src="{{ asset('js/admin/crew-selection.js') }}"></script>
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#schedules-table',
                order: [[0, 'desc']],
                globalFilter: '#schedules-filter-global',
                statusFilter: { input: '#schedules-filter-status', column: 1 },
                extraFilters: [
                    { input: '#schedules-filter-zone', column: 2 },
                    { input: '#schedules-filter-shift', column: 3 },
                ],
                clearButton: '#schedules-filter-clear',
                language: {
                    emptyTable: 'No hay programaciones registradas',
                    infoEmpty: 'Mostrando 0 a 0 de 0 programaciones',
                    infoFiltered: '(filtrado de _MAX_ programaciones)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ programaciones',
                    zeroRecords: 'No se encontraron programaciones coincidentes',
                },
            });

            // -------------------------------------------------------------
            // 1) PROGRAMACIÓN MASIVA
            // -------------------------------------------------------------
            const massModal = document.getElementById('mass-modal');
            const massForm = document.getElementById('mass-form');
            const massSubmit = massForm.querySelector('.js-mass-submit');
            const massValidateBtn = massForm.querySelector('.js-validate-mass');
            const massHolidaysList = document.getElementById('mass-holidays-list');
            const massHolidaysLabel = document.getElementById('mass-holidays-count-label');
            const massValidationBox = document.getElementById('mass-general-validation');

            // Filtrar grupos por turno en el modal masivo
            $('.js-shift-filter').on('click', function() {
                $('.js-shift-filter').removeClass('btn-primary active').addClass('btn-outline-secondary');
                $(this).removeClass('btn-outline-secondary').addClass('btn-primary active');

                const selectedShift = $(this).data('shift');
                $('#mass-groups-container .js-mass-group-col').each(function() {
                    if (selectedShift === 'all' || $(this).data('shift') === selectedShift) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });

            // Invalidar validación masiva cuando cambia cualquier dato
            function invalidateMass() {
                massForm.elements.validation_token.value = '';
                massSubmit.disabled = true;
                $('#mass-general-validation').hide();
            }

            const massExcludeHolidaysChk = document.getElementById('mass-exclude-holidays');

            // Actualizar etiqueta del master checkbox según los seleccionados
            function updateHolidaysMasterState() {
                const itemCheckboxes = massHolidaysList.querySelectorAll('.js-holiday-checkbox');
                if (itemCheckboxes.length === 0) return;
                const checkedCount = massHolidaysList.querySelectorAll('.js-holiday-checkbox:checked').length;
                massExcludeHolidaysChk.checked = checkedCount > 0;
                massExcludeHolidaysChk.indeterminate = checkedCount > 0 && checkedCount < itemCheckboxes.length;
                massHolidaysLabel.textContent = `Excluir días feriados (${checkedCount} de ${itemCheckboxes.length} excluidos)`;
            }

            // Click en el master checkbox para marcar/desmarcar todos
            massExcludeHolidaysChk.addEventListener('change', function() {
                const itemCheckboxes = massHolidaysList.querySelectorAll('.js-holiday-checkbox');
                itemCheckboxes.forEach(chk => {
                    chk.checked = massExcludeHolidaysChk.checked;
                    chk.closest('.mass-holiday-item')?.classList.toggle('is-excluded', chk.checked);
                });
                massExcludeHolidaysChk.indeterminate = false;
                massHolidaysLabel.textContent = massExcludeHolidaysChk.checked
                    ? `Excluir días feriados (Con ${itemCheckboxes.length} feriados dentro del rango)`
                    : `Excluir días feriados (0 de ${itemCheckboxes.length} excluidos)`;
                invalidateMass();
            });

            // Consultar feriados en el rango seleccionado
            async function fetchHolidays() {
                const start = massForm.elements.start_date.value;
                const end = massForm.elements.end_date.value;
                if (!start || !end || end < start) {
                    massHolidaysList.innerHTML = '<span class="text-muted">Seleccione un rango de fechas para ver sus feriados</span>';
                    massHolidaysLabel.textContent = 'Excluir días feriados';
                    return;
                }

                try {
                    const res = await fetch(`{{ route('admin.schedules.holidays') }}?start_date=${start}&end_date=${end}`);
                    const data = await res.json();
                    if (data.holidays && data.holidays.length > 0) {
                        const isMasterChecked = massExcludeHolidaysChk.checked;
                        massHolidaysList.innerHTML = data.holidays.map(h => `
                            <label class="mass-holiday-item ${isMasterChecked ? 'is-excluded' : ''}" title="Clic para marcar o desmarcar">
                                <input type="checkbox" name="excluded_holidays[]" value="${h.date}" class="form-check-input js-holiday-checkbox" ${isMasterChecked ? 'checked' : ''}>
                                <span>${h.formatted_date} ${h.description}</span>
                            </label>
                        `).join(' ');

                        massHolidaysList.querySelectorAll('.js-holiday-checkbox').forEach(chk => {
                            chk.addEventListener('change', function() {
                                this.closest('.mass-holiday-item')?.classList.toggle('is-excluded', this.checked);
                                updateHolidaysMasterState();
                                invalidateMass();
                            });
                        });

                        updateHolidaysMasterState();
                    } else {
                        massHolidaysList.innerHTML = '<span class="text-success small">No hay feriados activos en este rango</span>';
                        massHolidaysLabel.textContent = 'Excluir días feriados (0 feriados en el rango)';
                        massExcludeHolidaysChk.checked = false;
                        massExcludeHolidaysChk.indeterminate = false;
                    }
                } catch {
                    massHolidaysList.innerHTML = '<span class="text-danger small">No se pudieron consultar los feriados</span>';
                }
            }

            massForm.elements.start_date.addEventListener('change', () => { fetchHolidays(); invalidateMass(); });
            massForm.elements.end_date.addEventListener('change', () => { fetchHolidays(); invalidateMass(); });
            massForm.addEventListener('change', invalidateMass);

            // Validar disponibilidad masiva
            massValidateBtn.addEventListener('click', async () => {
                if (!massForm.reportValidity()) return;

                const selectedGroups = massForm.querySelectorAll('.js-mass-group-checkbox:checked');
                if (selectedGroups.length === 0) {
                    massValidationBox.style.display = 'block';
                    massValidationBox.querySelector('.js-count-errors').textContent = 'Con Errores: 1';
                    massValidationBox.querySelector('.js-count-warnings').textContent = 'Con Advertencias: 0';
                    massValidationBox.querySelector('.js-val-uncovered').style.display = 'none';
                    const errorsSec = massValidationBox.querySelector('.js-val-errors-section');
                    errorsSec.style.display = 'block';
                    massValidationBox.querySelector('.js-val-errors-list').innerHTML = '<li>Debe registrar y seleccionar al menos un grupo de trabajo activo.</li>';
                    massValidationBox.querySelector('.js-val-warnings-section').style.display = 'none';
                    massSubmit.disabled = true;
                    return;
                }

                massValidateBtn.disabled = true;
                massValidateBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Validando...';

                const payload = new FormData(massForm);
                payload.delete('_method');

                try {
                    const res = await fetch(massForm.dataset.validateUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: payload,
                    });
                    const data = await res.json();

                    // Actualizar feedback en las tarjetas individuales
                    if (data.group_feedback) {
                        Object.entries(data.group_feedback).forEach(([grpId, roles]) => {
                            const driverEl = document.querySelector(`.js-feedback-driver[data-group="${grpId}"]`);
                            const a1El = document.querySelector(`.js-feedback-assistant-one[data-group="${grpId}"]`);
                            const a2El = document.querySelector(`.js-feedback-assistant-two[data-group="${grpId}"]`);

                            if (driverEl && roles.driver) {
                                driverEl.className = `crew-feedback-pill crew-feedback-${roles.driver.status === 'ok' ? 'ok' : 'error'}`;
                                driverEl.textContent = roles.driver.message;
                            }
                            if (a1El && roles.assistant_one) {
                                a1El.className = `crew-feedback-pill crew-feedback-${roles.assistant_one.status === 'ok' ? 'ok' : 'error'}`;
                                a1El.textContent = roles.assistant_one.message;
                            }
                            if (a2El && roles.assistant_two) {
                                a2El.className = `crew-feedback-pill crew-feedback-${roles.assistant_two.status === 'ok' ? 'ok' : 'error'}`;
                                a2El.textContent = roles.assistant_two.message;
                            }
                        });
                    }

                    // Panel de Resultado de Validación General
                    massValidationBox.style.display = 'block';

                    let errors = [];
                    if (data.errors) {
                        if (Array.isArray(data.errors)) {
                            errors = data.errors;
                        } else if (typeof data.errors === 'object') {
                            errors = Object.values(data.errors).flat();
                        }
                    } else if (data.message && !res.ok) {
                        errors = [data.message];
                    }

                    let warnings = [];
                    if (data.warnings) {
                        warnings = Array.isArray(data.warnings) ? data.warnings : Object.values(data.warnings).flat();
                    }

                    let uncovered = [];
                    if (data.uncovered_days) {
                        uncovered = Array.isArray(data.uncovered_days) ? data.uncovered_days : Object.values(data.uncovered_days).flat();
                    }

                    massValidationBox.querySelector('.js-count-errors').textContent = `Con Errores: ${errors.length}`;
                    massValidationBox.querySelector('.js-count-warnings').textContent = `Con Advertencias: ${warnings.length}`;

                    // Días no cubiertos
                    const uncoveredEl = massValidationBox.querySelector('.js-val-uncovered');
                    if (uncovered.length > 0) {
                        uncoveredEl.style.display = 'block';
                        uncoveredEl.innerHTML = `<i class="bi bi-info-circle me-1"></i> <strong>Días no cubiertos:</strong> ${uncovered.join(' &bull; ')}`;
                    } else {
                        uncoveredEl.style.display = 'none';
                    }

                    // Errores
                    const errorsSec = massValidationBox.querySelector('.js-val-errors-section');
                    const errorsList = massValidationBox.querySelector('.js-val-errors-list');
                    if (errors.length > 0) {
                        errorsSec.style.display = 'block';
                        errorsList.innerHTML = errors.map(err => `<li>${err}</li>`).join('');
                        massSubmit.disabled = true;
                    } else {
                        errorsSec.style.display = 'none';
                        errorsList.innerHTML = '';
                    }

                    // Advertencias
                    const warningsSec = massValidationBox.querySelector('.js-val-warnings-section');
                    const warningsList = massValidationBox.querySelector('.js-val-warnings-list');
                    if (warnings.length > 0) {
                        warningsSec.style.display = 'block';
                        warningsList.innerHTML = warnings.map(w => `<li>${w}</li>`).join('');
                    } else {
                        warningsSec.style.display = 'none';
                        warningsList.innerHTML = '';
                    }

                    if (res.ok && errors.length === 0) {
                        massForm.elements.validation_token.value = data.token;
                        massSubmit.disabled = false;
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Validación completada',
                                text: `${data.message} Se generarán ${data.days} recorridos diarios.`,
                                timer: 2500,
                                showConfirmButton: false,
                            });
                        }
                    } else if (!res.ok) {
                        massSubmit.disabled = true;
                    }
                } catch {
                    alert('No se pudo validar la disponibilidad. Compruebe la conexión.');
                } finally {
                    massValidateBtn.disabled = false;
                    massValidateBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Validar Disponibilidad';
                }
            });

            // -------------------------------------------------------------
            // 2) MODIFICAR PROGRAMACIÓN
            // -------------------------------------------------------------
            let currentRescheduleOperationId = null;
            let currentRescheduleData = {};
            let registeredChanges = [];

            const rescheduleModal = new bootstrap.Modal(document.getElementById('reschedule-modal'));
            const changesTbody = document.getElementById('reschedule-changes-tbody');
            const noChangesRow = document.getElementById('reschedule-no-changes-row');
            const rescheduleSaveBtn = document.querySelector('.js-save-reschedule');

            function renderChangesTable() {
                if (registeredChanges.length === 0) {
                    changesTbody.innerHTML = '';
                    changesTbody.appendChild(noChangesRow);
                    rescheduleSaveBtn.disabled = true;
                    return;
                }

                changesTbody.innerHTML = '';
                registeredChanges.forEach((ch, idx) => {
                    const badgeClass = ch.type === 'shift' ? 'bg-warning text-dark' : (ch.type === 'vehicle' ? 'bg-primary' : 'bg-success');
                    const typeLabel = ch.type === 'shift' ? 'Turno' : (ch.type === 'vehicle' ? 'Vehículo' : 'Personal');
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><span class="badge ${badgeClass}">${typeLabel}</span></td>
                        <td>${ch.old_value}</td>
                        <td class="fw-bold">${ch.new_value_label || ch.new_value}</td>
                        <td>${ch.reason}</td>
                        <td class="small">${ch.description || ch.reason}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger js-remove-change" data-idx="${idx}" title="Eliminar"><i class="bi bi-trash"></i></button>
                        </td>
                    `;
                    changesTbody.appendChild(tr);
                });

                rescheduleSaveBtn.disabled = false;

                document.querySelectorAll('.js-remove-change').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const idx = parseInt(this.dataset.idx, 10);
                        registeredChanges.splice(idx, 1);
                        renderChangesTable();
                    });
                });
            }

            // Abrir modal de Modificar Programación
            document.querySelectorAll('.js-open-reschedule').forEach(btn => {
                btn.addEventListener('click', function() {
                    currentRescheduleOperationId = this.dataset.id;
                    currentRescheduleData = {
                        id: this.dataset.id,
                        code: this.dataset.code,
                        date: this.dataset.date,
                        isoDate: this.dataset.isoDate,
                        zone: this.dataset.zone,
                        shift: this.dataset.shift,
                        vehicle: this.dataset.vehicle,
                        driverId: this.dataset.driverId,
                        driverName: this.dataset.driverName,
                        assistantOneId: this.dataset.assistantOneId,
                        assistantOneName: this.dataset.assistantOneName,
                        assistantTwoId: this.dataset.assistantTwoId,
                        assistantTwoName: this.dataset.assistantTwoName,
                    };

                    document.getElementById('reschedule-code').textContent = currentRescheduleData.code;
                    document.getElementById('reschedule-date').textContent = currentRescheduleData.date;
                    document.getElementById('reschedule-zone').textContent = currentRescheduleData.zone;

                    // Llenar campos de los 3 bloques
                    document.getElementById('reschedule-current-shift').value = currentRescheduleData.shift;
                    document.getElementById('reschedule-current-vehicle').value = currentRescheduleData.vehicle;

                    // Llenar personal actual
                    const personSelect = document.getElementById('reschedule-current-person');
                    personSelect.innerHTML = '<option value="">Seleccione un personal</option>';
                    if (currentRescheduleData.driverName && currentRescheduleData.driverName !== '—') {
                        personSelect.innerHTML += `<option value="driver_id" data-old="${currentRescheduleData.driverName}">Conductor: ${currentRescheduleData.driverName}</option>`;
                    }
                    if (currentRescheduleData.assistantOneName && currentRescheduleData.assistantOneName !== '—') {
                        personSelect.innerHTML += `<option value="assistant_one_id" data-old="${currentRescheduleData.assistantOneName}">Ayudante 1: ${currentRescheduleData.assistantOneName}</option>`;
                    }
                    if (currentRescheduleData.assistantTwoName && currentRescheduleData.assistantTwoName !== '') {
                        personSelect.innerHTML += `<option value="assistant_two_id" data-old="${currentRescheduleData.assistantTwoName}">Ayudante 2: ${currentRescheduleData.assistantTwoName}</option>`;
                    }

                    // Resetear inputs de nuevo valor
                    document.getElementById('reschedule-new-shift').value = '';
                    document.getElementById('reschedule-shift-reason').value = '';
                    document.getElementById('reschedule-shift-desc').value = '';
                    document.getElementById('reschedule-shift-feedback').className = 'field-status-badge';
                    document.getElementById('reschedule-shift-feedback').style.display = 'none';

                    document.getElementById('reschedule-new-vehicle').value = '';
                    document.getElementById('reschedule-vehicle-reason').value = '';
                    document.getElementById('reschedule-vehicle-desc').value = '';
                    document.getElementById('reschedule-vehicle-feedback').className = 'field-status-badge';
                    document.getElementById('reschedule-vehicle-feedback').style.display = 'none';

                    document.getElementById('reschedule-new-person').value = '';
                    document.getElementById('reschedule-person-reason').value = '';
                    document.getElementById('reschedule-person-desc').value = '';
                    document.getElementById('reschedule-person-feedback').className = 'field-status-badge';
                    document.getElementById('reschedule-person-feedback').style.display = 'none';

                    registeredChanges = [];
                    renderChangesTable();

                    rescheduleModal.show();
                });
            });

            // Autocompletar motivo de cambio al elegir motivo predefinido
            $('#reschedule-shift-reason').on('change', function() {
                if (this.value && !$('#reschedule-shift-desc').val()) {
                    $('#reschedule-shift-desc').val(`Cambio de turno debido a: ${this.value}`);
                }
            });
            $('#reschedule-vehicle-reason').on('change', function() {
                if (this.value && !$('#reschedule-vehicle-desc').val()) {
                    $('#reschedule-vehicle-desc').val(`Cambio de vehículo por motivo de: ${this.value}`);
                }
            });
            $('#reschedule-person-reason').on('change', function() {
                if (this.value && !$('#reschedule-person-desc').val()) {
                    $('#reschedule-person-desc').val(`Sustitución de personal por: ${this.value}`);
                }
            });

            // Validar disponibilidad de nuevo turno
            $('#reschedule-new-shift').on('change', async function() {
                const shiftVal = this.value;
                const feedback = document.getElementById('reschedule-shift-feedback');
                if (!shiftVal) {
                    feedback.style.display = 'none';
                    return;
                }
                try {
                    const res = await fetch(`{{ url('admin/schedules') }}/${currentRescheduleOperationId}/validate-field`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ type: 'shift', value: shiftVal })
                    });
                    const data = await res.json();
                    feedback.style.display = 'block';
                    feedback.className = `field-status-badge alert alert-${data.available ? 'success' : 'danger'} py-1 small`;
                    feedback.innerHTML = `<i class="bi bi-${data.available ? 'check-circle' : 'x-circle'} me-1"></i> ${data.message}`;
                } catch {
                    feedback.style.display = 'none';
                }
            });

            // Validar disponibilidad de nuevo vehículo
            $('#reschedule-new-vehicle').on('change', async function() {
                const vehVal = this.value;
                const feedback = document.getElementById('reschedule-vehicle-feedback');
                if (!vehVal) {
                    feedback.style.display = 'none';
                    return;
                }
                try {
                    const res = await fetch(`{{ url('admin/schedules') }}/${currentRescheduleOperationId}/validate-field`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ type: 'vehicle', value: vehVal })
                    });
                    const data = await res.json();
                    feedback.style.display = 'block';
                    feedback.className = `field-status-badge alert alert-${data.available ? 'success' : 'danger'} py-1 small`;
                    feedback.innerHTML = `<i class="bi bi-${data.available ? 'check-circle' : 'x-circle'} me-1"></i> ${data.message}`;
                } catch {
                    feedback.style.display = 'none';
                }
            });

            // Validar disponibilidad de nuevo personal
            $('#reschedule-new-person').on('change', async function() {
                const personVal = this.value;
                const feedback = document.getElementById('reschedule-person-feedback');
                if (!personVal) {
                    feedback.style.display = 'none';
                    return;
                }
                try {
                    const res = await fetch(`{{ url('admin/schedules') }}/${currentRescheduleOperationId}/validate-field`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ type: 'personnel', value: personVal })
                    });
                    const data = await res.json();
                    feedback.style.display = 'block';
                    feedback.className = `field-status-badge alert alert-${data.available ? 'success' : 'danger'} py-1 small`;
                    feedback.innerHTML = `<i class="bi bi-${data.available ? 'check-circle' : 'x-circle'} me-1"></i> ${data.message}`;
                } catch {
                    feedback.style.display = 'none';
                }
            });

            // Agregar cambio de turno
            document.querySelector('.js-add-shift-change').addEventListener('click', function() {
                const newShift = document.getElementById('reschedule-new-shift').value;
                const reason = document.getElementById('reschedule-shift-reason').value;
                const desc = document.getElementById('reschedule-shift-desc').value;

                if (!newShift) {
                    alert('Seleccione un nuevo turno.');
                    return;
                }
                if (!reason) {
                    alert('Seleccione un motivo para el cambio de turno.');
                    return;
                }
                if (newShift === currentRescheduleData.shift) {
                    alert('El nuevo turno debe ser diferente al turno actual.');
                    return;
                }

                registeredChanges.push({
                    type: 'shift',
                    field: 'shift',
                    old_value: currentRescheduleData.shift,
                    new_value: newShift,
                    new_value_label: newShift,
                    reason: reason,
                    description: desc || reason,
                });

                document.getElementById('reschedule-new-shift').value = '';
                document.getElementById('reschedule-shift-reason').value = '';
                document.getElementById('reschedule-shift-desc').value = '';
                document.getElementById('reschedule-shift-feedback').style.display = 'none';
                renderChangesTable();
            });

            // Agregar cambio de vehículo
            document.querySelector('.js-add-vehicle-change').addEventListener('click', function() {
                const vehSelect = document.getElementById('reschedule-new-vehicle');
                const newVeh = vehSelect.value;
                const newVehText = vehSelect.selectedOptions[0]?.text || newVeh;
                const reason = document.getElementById('reschedule-vehicle-reason').value;
                const desc = document.getElementById('reschedule-vehicle-desc').value;

                if (!newVeh) {
                    alert('Seleccione un nuevo vehículo.');
                    return;
                }
                if (!reason) {
                    alert('Seleccione un motivo para el cambio de vehículo.');
                    return;
                }
                if (newVeh === currentRescheduleData.vehicle) {
                    alert('El nuevo vehículo debe ser diferente al vehículo actual.');
                    return;
                }

                registeredChanges.push({
                    type: 'vehicle',
                    field: 'vehicle',
                    old_value: currentRescheduleData.vehicle,
                    new_value: newVeh,
                    new_value_label: newVehText,
                    reason: reason,
                    description: desc || reason,
                });

                document.getElementById('reschedule-new-vehicle').value = '';
                document.getElementById('reschedule-vehicle-reason').value = '';
                document.getElementById('reschedule-vehicle-desc').value = '';
                document.getElementById('reschedule-vehicle-feedback').style.display = 'none';
                renderChangesTable();
            });

            // Agregar cambio de personal
            document.querySelector('.js-add-person-change').addEventListener('click', function() {
                const currentPersonSelect = document.getElementById('reschedule-current-person');
                const fieldName = currentPersonSelect.value;
                const oldPersonName = currentPersonSelect.selectedOptions[0]?.dataset.old || currentPersonSelect.selectedOptions[0]?.text;

                const newPersonSelect = document.getElementById('reschedule-new-person');
                const newPersonId = newPersonSelect.value;
                const newPersonName = newPersonSelect.selectedOptions[0]?.text || '';
                const reason = document.getElementById('reschedule-person-reason').value;
                const desc = document.getElementById('reschedule-person-desc').value;

                if (!fieldName) {
                    alert('Seleccione qué personal actual desea sustituir.');
                    return;
                }
                if (!newPersonId) {
                    alert('Seleccione el nuevo personal disponible.');
                    return;
                }
                if (!reason) {
                    alert('Seleccione un motivo para el cambio de personal.');
                    return;
                }

                registeredChanges.push({
                    type: 'personnel',
                    field: fieldName,
                    old_value: oldPersonName,
                    new_value: newPersonId,
                    new_value_label: newPersonName.split('•')[0].trim(),
                    reason: reason,
                    description: desc || reason,
                });

                document.getElementById('reschedule-current-person').value = '';
                document.getElementById('reschedule-new-person').value = '';
                document.getElementById('reschedule-person-reason').value = '';
                document.getElementById('reschedule-person-desc').value = '';
                document.getElementById('reschedule-person-feedback').style.display = 'none';
                renderChangesTable();
            });

            // Guardar cambios de reprogramación
            rescheduleSaveBtn.addEventListener('click', async function() {
                if (registeredChanges.length === 0) return;
                rescheduleSaveBtn.disabled = true;
                rescheduleSaveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

                try {
                    const res = await fetch(`{{ url('admin/schedules') }}/${currentRescheduleOperationId}/reschedule`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ changes: registeredChanges })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        rescheduleModal.hide();
                        if (window.Swal) {
                            await Swal.fire({
                                icon: 'success',
                                title: 'Reprogramación exitosa',
                                text: data.message,
                            });
                        }
                        window.location.reload();
                    } else {
                        const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join('<br>') : 'Error al guardar los cambios.');
                        if (window.Swal) {
                            Swal.fire({ icon: 'error', title: 'No se pudo reprogramar', html: errMsg });
                        } else {
                            alert(errMsg);
                        }
                    }
                } catch {
                    alert('Error en la comunicación con el servidor.');
                } finally {
                    rescheduleSaveBtn.disabled = false;
                    rescheduleSaveBtn.innerHTML = '<i class="bi bi-floppy me-1"></i> Guardar Cambios';
                }
            });

            // -------------------------------------------------------------
            // 3) DETALLES DEL GRUPO (MODAL)
            // -------------------------------------------------------------
            const detailsModal = new bootstrap.Modal(document.getElementById('details-modal'));
            document.querySelectorAll('.js-view-details').forEach(btn => {
                btn.addEventListener('click', async function() {
                    const opId = this.dataset.id;
                    const crewsTbody = document.getElementById('details-crews-tbody');
                    const changesTbody = document.getElementById('details-changes-tbody');

                    crewsTbody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-3">Cargando personal...</td></tr>';
                    changesTbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Cargando historial...</td></tr>';

                    detailsModal.show();

                    try {
                        const res = await fetch(`{{ url('admin/schedules') }}/${opId}/details`);
                        const data = await res.json();

                        const op = data.operation;
                        document.getElementById('details-group-name').textContent = op.group_name;
                        document.getElementById('details-date').textContent = op.date;
                        document.getElementById('details-zone').textContent = op.zone;
                        document.getElementById('details-shift').textContent = op.shift;
                        document.getElementById('details-vehicle').textContent = op.vehicle;

                        const badgeEl = document.getElementById('details-status-badge');
                        if (op.status === @json(\App\Models\Operation::STATUS_RESCHEDULED)) {
                            badgeEl.innerHTML = '<span class="crud-status-rescheduled"><i class="bi bi-arrow-repeat"></i> Reprogramado</span>';
                        } else if (op.status === 'PROGRAMADA') {
                            badgeEl.innerHTML = '<span class="crud-status-scheduled"><i class="bi bi-calendar-check"></i> Programado</span>';
                        } else {
                            badgeEl.innerHTML = `<span class="badge bg-secondary">${op.status}</span>`;
                        }

                        // Render Personal Asignado
                        if (data.crews && data.crews.length > 0) {
                            crewsTbody.innerHTML = data.crews.map(c => `
                                <tr>
                                    <td>
                                        <span class="crew-role-badge ${c.role === 'Conductor' ? 'crew-role-driver' : 'crew-role-assistant'}">
                                            <i class="bi bi-${c.role === 'Conductor' ? 'steering' : 'person-check'} me-1"></i> ${c.role}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="person-avatar"><i class="bi bi-person-fill"></i></div>
                                            <div>
                                                <div class="fw-bold">${c.name}</div>
                                                <div class="text-muted small">DNI: ${c.dni}</div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            `).join('');
                        } else {
                            crewsTbody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-3">No hay personal asignado registrado.</td></tr>';
                        }

                        // Render Historial de Cambios
                        if (data.changes && data.changes.length > 0) {
                            changesTbody.innerHTML = data.changes.map(ch => {
                                const badgeClass = ch.raw_type === 'shift' ? 'bg-warning text-dark' : (ch.raw_type === 'vehicle' ? 'bg-primary' : (ch.raw_type === 'personnel' ? 'bg-success' : 'bg-secondary'));
                                return `
                                    <tr>
                                        <td class="text-nowrap small">${ch.date}</td>
                                        <td><span class="badge ${badgeClass}">${ch.type}</span></td>
                                        <td>${ch.before}</td>
                                        <td class="fw-bold">${ch.after}</td>
                                        <td class="small">${ch.reason}</td>
                                    </tr>
                                `;
                            }).join('');
                        } else {
                            changesTbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No hay historial de cambios registrados.</td></tr>';
                        }
                    } catch {
                        crewsTbody.innerHTML = '<tr><td colspan="2" class="text-center text-danger py-3">Error al cargar datos.</td></tr>';
                        changesTbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Error al cargar datos.</td></tr>';
                    }
                });
            });

            // -------------------------------------------------------------
            // SINGLE MODAL LOGIC (PROGRAMACIÓN INDIVIDUAL)
            // -------------------------------------------------------------
            const form = document.getElementById('single-form');
            if (form) {
                const crew = AdminCrewSelection.init(form, document.getElementById('single-crew-feedback'));
                form.dataset.validateUrl = @json(route('admin.schedules.validate'));
                const groupSelect = document.getElementById('single-group');
                const baseAction = @json(route('admin.schedules.store'));
                const baseValidate = @json(route('admin.schedules.validate'));

                function singleDefaults() {
                    const option = groupSelect.selectedOptions[0];
                    for (const [field, key] of [['driver_id', 'driver'], ['assistant_one_id', 'assistantOne'], ['assistant_two_id', 'assistantTwo']]) {
                        form.elements[field].value = option?.dataset[key] || '';
                    }
                    for (const field of ['zone', 'shift', 'vehicle']) form.elements[field].value = option?.dataset[field] || '';
                    form.elements.route_name.value = option?.dataset.route || '';
                    const days = (option?.dataset.weekdays || '').split(',');
                    form.querySelectorAll('[name="weekdays[]"]').forEach(input => { input.checked = days.includes(input.value); });
                    document.getElementById('group-summary').textContent = option?.value ? `${option.textContent} · ${option.dataset.vehicle} · ${option.dataset.route}` : 'Seleccione un grupo para cargar sus integrantes y días.';
                    crew.refresh();
                }

                groupSelect?.addEventListener('change', singleDefaults);

                document.querySelector('.crud-header__button[data-bs-target="#single-modal"]')?.addEventListener('click', () => {
                    form.reset();
                    form.action = baseAction;
                    form.dataset.validateUrl = baseValidate;
                    form.elements['_method'].value = 'POST';
                    document.getElementById('single-title').textContent = 'Nueva Programación';
                    singleDefaults();
                    invalidate(form);
                });

                function invalidate(currentForm) {
                    currentForm.elements.validation_token.value = '';
                    currentForm.querySelector('button[type="submit"]').disabled = true;
                    const result = currentForm.querySelector('.js-validation-result');
                    if (result) {
                        result.className = 'alert alert-info mb-0 js-validation-result';
                        result.textContent = 'Los datos han cambiado. Valide la disponibilidad antes de guardar.';
                    }
                }

                form.addEventListener('input', () => invalidate(form));
                form.addEventListener('change', () => invalidate(form));

                form.querySelector('.js-validate')?.addEventListener('click', async () => {
                    const result = form.querySelector('.js-validation-result');
                    if (!form.reportValidity()) return;
                    const payload = new FormData(form);
                    payload.delete('_method');

                    try {
                        const res = await fetch(form.dataset.validateUrl, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: payload,
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            const errors = data.errors ? (Array.isArray(data.errors) ? data.errors : Object.values(data.errors).flat()) : [data.message || 'No se pudo validar.'];
                            result.className = 'alert alert-danger mb-0 js-validation-result';
                            result.innerHTML = `<strong>Hay errores que corregir:</strong><ul class="mb-0">${errors.map(e => `<li>${e}</li>`).join('')}</ul>`;
                            form.querySelector('button[type="submit"]').disabled = true;
                            return;
                        }
                        form.elements.validation_token.value = data.token;
                        form.querySelector('button[type="submit"]').disabled = false;
                        result.className = 'alert alert-success mb-0 js-validation-result';
                        result.textContent = `${data.message} Se generarán ${data.days} recorridos.`;
                    } catch {
                        result.className = 'alert alert-danger mb-0 js-validation-result';
                        result.textContent = 'No se pudo validar. Compruebe la conexión e inténtelo de nuevo.';
                    }
                });
            }
        });
    </script>
@stop
