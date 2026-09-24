@extends('layouts.admin.crud')

@section('title', 'Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Listado de marcas"
        description="Gestión detallada y administración de las marcas registradas"
        button-text="Registrar marca"
        button-target="#brand-crud-modal"
    />

    @php
        $heads = [
            'Logo',
            'Nombre',
            'Descripción',
            'Creación',
            'Actualización',
            'Estado',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $brandNames = $brands->pluck('name')->filter()->unique()->sort()->values();
        $brandStatuses = [
            'active' => 'Activa',
            'inactive' => 'Inactiva',
        ];

        $config = [
            'order' => [[3, 'desc']],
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
                    'targets' => [6],
                    'orderable' => false,
                    'searchable' => false,
                ],
            ],
            'language' => [
                'emptyTable' => 'No hay marcas registradas',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ marcas',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 marcas',
                'infoFiltered' => '(filtrado de _MAX_ marcas)',
                'lengthMenu' => 'Mostrar _MENU_ marcas',
                'search' => 'Buscar:',
                'zeroRecords' => 'No se encontraron marcas',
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
                <div class="crud-filters" aria-label="Filtros de marcas">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="brand-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos">
                    </label>
                    <label class="crud-filter-field">
                        <span>Marca</span>
                        <select id="brand-filter-name" class="form-select">
                            <option value="">Todas las marcas</option>
                            @foreach ($brandNames as $brandName)
                                <option value="{{ $brandName }}">{{ $brandName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="brand-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            @foreach ($brandStatuses as $statusValue => $statusLabel)
                                <option value="{{ $statusLabel }}">{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="button" id="brand-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <x-adminlte-datatable id="brands-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($brands as $brand)
                        <tr>
                            <td>
                                @if ($brand->logo)
                                    <img src="{{ asset($brand->logo) }}" alt="{{ $brand->name }}" width="60">
                                @endif
                            </td>
                            <td>{{ $brand->name }}</td>
                            <td>{{ $brand->description }}</td>
                            <td>{{ $brand->created_at?->format('d/m/Y') }}</td>
                            <td>{{ $brand->updated_at?->format('d/m/Y') }}</td>
                            <td>
                                <span class="crud-status {{ $brand->status === 'active' ? 'crud-status-active' : 'crud-status-inactive' }}">
                                    {{ $brandStatuses[$brand->status] ?? 'Inactiva' }}
                                </span>
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    <button type="button" class="crud-action crud-action-view js-brand-view"
                                        data-bs-toggle="modal" data-bs-target="#brand-crud-modal"
                                        data-name="{{ $brand->name }}"
                                        data-description="{{ $brand->description }}"
                                        data-status="{{ $brand->status }}"
                                        data-created-at="{{ $brand->created_at?->format('d/m/Y H:i') }}"
                                        data-updated-at="{{ $brand->updated_at?->format('d/m/Y H:i') }}"
                                        title="Ver detalle de {{ $brand->name }}" aria-label="Ver detalle de {{ $brand->name }}">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="crud-action crud-action-edit js-brand-edit"
                                        data-bs-toggle="modal" data-bs-target="#brand-crud-modal"
                                        data-action="{{ route('admin.brands.update', $brand) }}"
                                        data-name="{{ $brand->name }}"
                                        data-description="{{ $brand->description }}"
                                        data-status="{{ $brand->status }}"
                                        title="Editar {{ $brand->name }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                                        class="frmEliminar d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="crud-action crud-action-delete"
                                            title="Eliminar {{ $brand->name }}">
                                            <i class="bi bi-trash3"></i>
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

    @include('admin.brands.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const table = window.jQuery('#brands-table').DataTable();

            window.jQuery('#brand-filter-global').on('input', function() {
                table.search(this.value).draw();
            });

            window.jQuery('#brand-filter-name').on('change', function() {
                table.column(1).search(this.value).draw();
            });

            window.jQuery('#brand-filter-status').on('change', function() {
                table.column(5).search(this.value).draw();
            });

            window.jQuery('#brand-filter-clear').on('click', function() {
                window.jQuery('#brand-filter-global, #brand-filter-name, #brand-filter-status').val('');
                table.search('').columns().search('').draw();
            });
        });

        $(document).on('submit', '.frmEliminar', function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#012549',
                cancelButtonColor: 'rgb(153, 29, 29)',
                confirmButtonText: 'Si, eliminar!'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    </script>

@stop
