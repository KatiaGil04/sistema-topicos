@extends('layouts.admin.crud')

@section('title', 'Lista de Motivos - Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Lista de Motivos"
        description="Muestra el listado de motivos registrados que serán asignados a los cambios en las programaciones"
        button-text="Nuevo Motivo"
        button-target="#change-reason-crud-modal"
    />

    @php
        $heads = [
            'Nombre',
            'Descripción',
            'Fecha Creación',
            'Fecha Actualización',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $config = [
            'order' => [[0, 'asc']],
            'pageLength' => 5,
            'lengthMenu' => [5, 10, 25, 50],
            'layout' => [
                'topStart' => null,
                'topEnd' => null,
                'bottomStart' => ['pageLength', 'info'],
                'bottomEnd' => 'paging',
            ],
            'columnDefs' => [
                [
                    'targets' => [4],
                    'orderable' => false,
                    'searchable' => false,
                ],
            ],
            'language' => [
                'emptyTable' => 'No hay motivos de cambio registrados',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 registros',
                'infoFiltered' => '(filtrado de _MAX_ registros)',
                'lengthMenu' => 'Mostrar _MENU_ registros',
                'search' => 'Buscar:',
                'zeroRecords' => 'No se encontraron registros coincidentes',
                'paginate' => [
                    'first' => 'Primero',
                    'last' => 'Último',
                    'next' => 'Siguiente',
                    'previous' => 'Anterior',
                ],
            ],
        ];
    @endphp

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de motivos de cambio">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="reason-filter-global" class="form-control"
                            placeholder="Buscar por nombre o descripción...">
                    </label>

                    <button type="button" id="reason-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <x-adminlte-datatable id="change-reasons-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($changeReasons as $reason)
                        <tr>
                            <td class="fw-semibold" style="color: var(--crud-text-strong);">
                                <i class="bi bi-tag text-muted me-2"></i>{{ $reason->name }}
                            </td>
                            <td>{{ $reason->description ?? 'Sin descripción' }}</td>
                            <td>
                                <div>{{ $reason->created_at?->format('d/m/Y') ?? '—' }}</div>
                                <small class="text-muted">{{ $reason->created_at?->format('H:i') ?? '' }}</small>
                            </td>
                            <td>
                                <div>{{ $reason->updated_at?->format('d/m/Y') ?? '—' }}</div>
                                <small class="text-muted">{{ $reason->updated_at?->format('H:i') ?? '' }}</small>
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    {{-- Editar --}}
                                    <button type="button" class="crud-action crud-action-edit js-reason-edit"
                                        data-bs-toggle="modal" data-bs-target="#change-reason-crud-modal"
                                        data-action="{{ route('admin.change-reasons.update', $reason) }}"
                                        data-name="{{ $reason->name }}"
                                        data-description="{{ $reason->description ?? '' }}"
                                        title="Editar {{ $reason->name }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    {{-- Eliminar --}}
                                    <form action="{{ route('admin.change-reasons.destroy', $reason) }}" method="POST"
                                        class="frmEliminar d-inline"
                                        data-item-name="{{ $reason->name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="crud-action crud-action-delete"
                                            title="Eliminar {{ $reason->name }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-adminlte-datatable>
            </div>
        </div>
    </div>

    @include('admin.change_reasons.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const table = window.jQuery('#change-reasons-table').DataTable();
            const globalInput = document.getElementById('reason-filter-global');
            const clearButton = document.getElementById('reason-filter-clear');

            if (globalInput) {
                globalInput.addEventListener('input', (event) => {
                    table.search(event.target.value).draw();
                });
            }

            if (clearButton) {
                clearButton.addEventListener('click', () => {
                    if (globalInput) {
                        globalInput.value = '';
                    }
                    table.search('').draw();
                });
            }
        });
    </script>
@stop

