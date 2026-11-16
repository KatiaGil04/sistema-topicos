@extends('layouts.admin.crud')

@section('title', 'Usuarios | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Lista de Usuarios"
        description="Administra las cuentas de acceso al sistema, su tipo de usuario y sus permisos"
        button-text="Nuevo Usuario"
        button-target="#user-modal"
    >
        @can('usertypes.view')
            <x-slot:actions>
                <a href="{{ route('admin.user-types.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-person-vcard" aria-hidden="true"></i>
                    <span>Tipos de Usuario</span>
                </a>
            </x-slot:actions>
        @endcan
    </x-admin.crud-header>

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de usuarios">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="usr-filter-global" class="form-control"
                            placeholder="Buscar por nombre, DNI o email">
                    </label>
                    <label class="crud-filter-field">
                        <span>Tipo de usuario</span>
                        <select id="usr-filter-type" class="form-select">
                            <option value="">Todos los tipos</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->name }}">{{ $type->name }}</option>
                            @endforeach
                            <option value="N/A">Sin tipo (N/A)</option>
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="usr-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="usr-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="users-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nombre</th>
                            <th>Apellidos</th>
                            <th>DNI</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Tipo usuario</th>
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

    @include('admin.users.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const text = window.jQuery.fn.dataTable.render.text();
            const esc = (v) => $('<div>').text(v ?? '').html();
            const canManagePermissions = @json(auth()->user()?->can('users.manage') ?? false);

            AdminCrud.initListing({
                table: '#users-table',
                ajaxUrl: @json(route('admin.users.index')),
                order: [[8, 'desc']],
                globalFilter: '#usr-filter-global',
                statusFilter: { input: '#usr-filter-status', column: 7 },
                extraFilters: [{ input: '#usr-filter-type', column: 6 }],
                clearButton: '#usr-filter-clear',
                language: {
                    emptyTable: 'No hay usuarios registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 usuarios',
                    infoFiltered: '(filtrado de _MAX_ usuarios)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ usuarios',
                    zeroRecords: 'No se encontraron usuarios',
                },
                columns: [
                    {
                        data: 'photo_url', orderable: false, searchable: false,
                        render: (v, type, row) => v
                            ? `<img src="${AdminCrud.escapeAttr(v)}" alt="${AdminCrud.escapeAttr(row.full_name)}"
                                class="crud-avatar crud-logo-thumb" data-zoom-title="${AdminCrud.escapeAttr(row.full_name)}"
                                title="Clic para ampliar">`
                            : `<span class="crud-avatar-placeholder"><i class="bi bi-person"></i></span>`,
                    },
                    { data: 'name', render: text },
                    { data: 'last_name', render: text },
                    { data: 'dni', render: (v) => v ? esc(v) : '-' },
                    { data: 'email', render: text },
                    { data: 'phone', render: (v) => v ? esc(v) : '-' },
                    {
                        data: 'user_type_name',
                        render: (v, type, row) => {
                            if (type !== 'display') return v || 'N/A';
                            if (!v) return '<span class="crud-user-type is-none">N/A</span>';
                            return `<span class="crud-user-type ${row.full_access ? 'is-full' : 'is-limited'}">${esc(v)}</span>`;
                        },
                    },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : v,
                    },
                    {
                        data: 'updated_at_sort', searchable: false,
                        render: (v, type, row) => type === 'display'
                            ? `${esc(row.updated_at)}<span class="crud-subtext">${esc(row.updated_at_time)}</span>`
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#user-modal',
                            editRoute: (id) => `{{ url('admin/users') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/users') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/users') }}/${id}`,
                            deleteTitle: '¿Eliminar este usuario?',
                            entityLabel: (r) => r.full_name,
                            deactivateTitle: '¿Desactivar este usuario?',
                            activateTitle: '¿Activar este usuario?',
                            deactivateText: 'No podrá iniciar sesión hasta que se vuelva a activar.',
                            activateText: 'Podrá volver a iniciar sesión con sus permisos.',
                            // El Administrador siempre tiene acceso completo: su llave aparece bloqueada.
                            extraActions: !canManagePermissions ? '' : row.full_access
                                ? `<span class="crud-action crud-action-permissions is-locked"
                                    title="Acceso completo (${esc(row.user_type_name)}): permisos bloqueados">
                                    <i class="bi bi-key"></i>
                                </span>`
                                : `<a href="${AdminCrud.escapeAttr(row.permissions_url)}" class="crud-action crud-action-permissions"
                                    title="Permisos" aria-label="Permisos de ${esc(row.full_name)}">
                                    <i class="bi bi-key"></i>
                                </a>`,
                        }),
                    },
                ],
            });
        });
    </script>
@stop
