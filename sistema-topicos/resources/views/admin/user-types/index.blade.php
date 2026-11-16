@extends('layouts.admin.crud')

@section('title', 'Tipos de Usuario | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Tipos de Usuario"
        description="Perfiles de acceso y sus permisos por defecto. Se copian al usuario cuando se le asigna el tipo"
        button-text="Nuevo Tipo"
        button-target="#user-type-modal"
    >
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-people" aria-hidden="true"></i>
                <span>Lista de Usuarios</span>
            </a>
        </x-slot:actions>
    </x-admin.crud-header>

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="alert alert-info d-flex gap-2 align-items-start mb-3" role="note">
                <i class="bi bi-info-circle fs-5" aria-hidden="true"></i>
                <div>
                    Al asignar un tipo a un usuario, este recibe <strong>una copia</strong> de los permisos del tipo.
                    Si después cambias los permisos del tipo, los usuarios que ya lo tenían <strong>conservan los suyos</strong>
                    (incluidos los personalizados); los cambios se aplican a los usuarios a los que asignes el tipo desde ese momento.
                </div>
            </div>

            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de tipos de usuario">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="utype-filter-global" class="form-control" placeholder="Buscar por nombre o descripción">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="utype-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="utype-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="user-types-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Permisos por defecto</th>
                            <th>Usuarios</th>
                            <th>Estado</th>
                            <th>Actualización</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.user-types.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const esc = (v) => $('<div>').text(v ?? '').html();
            const canManage = @json(auth()->user()?->can('usertypes.manage') ?? false);

            AdminCrud.initListing({
                table: '#user-types-table',
                ajaxUrl: @json(route('admin.user-types.index')),
                order: [[0, 'asc']],
                globalFilter: '#utype-filter-global',
                statusFilter: { input: '#utype-filter-status', column: 4 },
                clearButton: '#utype-filter-clear',
                language: {
                    emptyTable: 'No hay tipos de usuario registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 tipos',
                    infoFiltered: '(filtrado de _MAX_ tipos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ tipos',
                    zeroRecords: 'No se encontraron tipos de usuario',
                },
                columns: [
                    {
                        data: 'name',
                        render: (v, type, row) => type === 'display'
                            ? `<span class="crud-user-type ${row.full_access ? 'is-full' : 'is-limited'}">${esc(v)}</span>`
                                + (row.full_access ? ' <i class="bi bi-lock-fill" title="Acceso total: protegido"></i>' : '')
                            : v,
                    },
                    { data: 'description', render: (v) => v ? esc(v) : '—' },
                    {
                        data: 'permissions_count', searchable: false,
                        render: (v, type, row) => type !== 'display' ? v
                            : row.full_access ? '<strong>Acceso total</strong>' : `${v} permiso${v === 1 ? '' : 's'}`,
                    },
                    { data: 'users_count', searchable: false },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display' ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' }) : v,
                    },
                    { data: 'updated_at_sort', searchable: false, render: (v, type, row) => type === 'display' ? esc(row.updated_at_full) : v },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#user-type-modal',
                            canToggle: (r) => !r.full_access,
                            canDelete: (r) => !r.full_access,
                            editRoute: (id) => `{{ url('admin/user-types') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/user-types') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/user-types') }}/${id}`,
                            deleteTitle: '¿Eliminar este tipo de usuario?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este tipo de usuario?',
                            activateTitle: '¿Activar este tipo de usuario?',
                            deactivateText: 'No se podrá asignar a usuarios nuevos. Los usuarios que ya lo tienen conservan sus permisos.',
                            activateText: 'Volverá a estar disponible al crear o editar usuarios.',
                            extraActions: !canManage ? '' : row.full_access
                                ? `<span class="crud-action crud-action-permissions is-locked" title="Acceso total: permisos bloqueados">
                                    <i class="bi bi-key"></i>
                                </span>`
                                : `<a href="${AdminCrud.escapeAttr(row.permissions_url)}" class="crud-action crud-action-permissions"
                                    title="Permisos por defecto" aria-label="Permisos del tipo ${esc(row.name)}">
                                    <i class="bi bi-key"></i>
                                </a>`,
                        }),
                    },
                ],
            });
        });
    </script>
@stop
