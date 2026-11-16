@extends('layouts.admin.crud')

@section('title', 'Permisos por Tipo de Usuario | Proyecto RSU')

@php
    $badges = [
        'view' => ['is-view', 'bi bi-eye'],
        'create' => ['is-create', 'bi bi-plus-lg'],
        'edit' => ['is-edit', 'bi bi-pencil'],
        'delete' => ['is-delete', 'bi bi-trash'],
    ];
@endphp

@section('crud-content')
    <x-admin.crud-header
        title="Permisos por Tipo de Usuario"
        :description="'Tipo: ' . $type->name . ($type->description ? ' — ' . $type->description : '')"
        :show-button="false"
    >
        <x-slot:actions>
            <a href="{{ route('admin.user-types.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Volver a Tipos de Usuario</span>
            </a>
        </x-slot:actions>
    </x-admin.crud-header>

    @if ($locked)
        <div class="alert alert-info d-flex gap-2 align-items-start" role="status">
            <i class="bi bi-shield-lock fs-5" aria-hidden="true"></i>
            <div>
                El tipo <strong>{{ $type->name }}</strong> tiene <strong>acceso completo</strong> a todos los módulos,
                por eso sus permisos están bloqueados.
            </div>
        </div>
    @else
        <div class="alert alert-warning d-flex gap-2 align-items-start" role="note">
            <i class="bi bi-info-circle fs-5" aria-hidden="true"></i>
            <div>
                Estos son los permisos <strong>por defecto</strong> del tipo: se copian al usuario cuando se le asigna.
                @if ($usersCount > 0)
                    Los <strong>{{ $usersCount }} usuario(s)</strong> que ya tienen este tipo <strong>conservan sus permisos actuales</strong>;
                    para actualizar a uno, abre sus permisos y usa el botón «Permisos del tipo».
                @endif
            </div>
        </div>
    @endif

    <form id="permissions-form" method="POST" action="{{ route('admin.user-types.permissions.update', $type) }}"
        data-crud-page data-redirect="{{ route('admin.user-types.index') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="crud-permissions-banner">
            <div>
                <h2><i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Configurar Permisos de Acceso</h2>
                <p>Marca lo que podrán ver y hacer los usuarios a los que se les asigne este tipo.</p>
            </div>
            <div class="crud-permissions-banner-actions">
                <label for="perm-select-all">
                    <input type="checkbox" id="perm-select-all" class="form-check-input mt-0" @disabled($locked)>
                    Seleccionar Todos
                </label>
            </div>
        </div>

        <div class="crud-permissions-grid">
            @foreach ($modules as $module)
                <section class="crud-perm-module" data-perm-module>
                    <header>
                        <h3><i class="{{ $module['icon'] }} me-1" aria-hidden="true"></i> {{ $module['name'] }}</h3>
                        <label class="crud-perm-all" for="perm-module-{{ $loop->index }}">
                            <input type="checkbox" id="perm-module-{{ $loop->index }}" class="form-check-input mt-0"
                                data-perm-module-toggle @disabled($locked)>
                            Todo
                        </label>
                    </header>
                    <div class="crud-perm-body">
                        @foreach ($module['groups'] as $group)
                            <h4 class="crud-perm-group-title">
                                <i class="{{ $group['icon'] }}" aria-hidden="true"></i>{{ $group['label'] }}
                            </h4>
                            <div class="crud-perm-tiles">
                                @foreach ($group['permissions'] as $permission)
                                    @php
                                        [$badgeClass, $badgeIcon] = $badges[\Illuminate\Support\Str::afterLast($permission->name, '.')]
                                            ?? ['is-extra', 'bi bi-gear'];
                                        $inputId = 'perm-' . str_replace('.', '-', $permission->name);
                                    @endphp
                                    <label class="crud-perm-tile" for="{{ $inputId }}">
                                        <span class="crud-perm-badge {{ $badgeClass }}" aria-hidden="true">
                                            <i class="{{ $badgeIcon }}"></i>
                                        </span>
                                        <span class="crud-perm-text">
                                            <strong>{{ $permission->label }}</strong>
                                            <code>{{ $permission->name }}</code>
                                        </span>
                                        <input type="checkbox" id="{{ $inputId }}" name="permissions[]"
                                            value="{{ $permission->name }}" class="form-check-input" data-perm-item
                                            @checked(in_array($permission->name, $selected, true)) @disabled($locked)>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        @unless ($locked)
            <div class="crud-permissions-actions">
                <a href="{{ route('admin.user-types.index') }}" class="btn btn-light">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>Guardar permisos del tipo</span>
                </button>
            </div>
        @endunless
    </form>
@stop

@section('js')
    <script>
        (() => {
            const form = document.getElementById('permissions-form');
            const selectAll = document.getElementById('perm-select-all');
            const items = () => [...form.querySelectorAll('[data-perm-item]')];

            // Marca un "Todo" según sus casillas: lleno, vacío o a medias (indeterminado).
            function syncToggle(toggle, boxes) {
                const checked = boxes.filter((b) => b.checked).length;
                toggle.checked = boxes.length > 0 && checked === boxes.length;
                toggle.indeterminate = checked > 0 && checked < boxes.length;
            }

            function syncAll() {
                form.querySelectorAll('[data-perm-module]').forEach((module) => {
                    syncToggle(
                        module.querySelector('[data-perm-module-toggle]'),
                        [...module.querySelectorAll('[data-perm-item]')]
                    );
                });
                syncToggle(selectAll, items());
            }

            selectAll.addEventListener('change', () => {
                items().forEach((box) => { box.checked = selectAll.checked; });
                syncAll();
            });

            form.querySelectorAll('[data-perm-module]').forEach((module) => {
                const toggle = module.querySelector('[data-perm-module-toggle]');
                toggle.addEventListener('change', () => {
                    module.querySelectorAll('[data-perm-item]').forEach((box) => { box.checked = toggle.checked; });
                    syncAll();
                });
            });

            form.addEventListener('change', (e) => {
                if (e.target.matches('[data-perm-item]')) syncAll();
            });

            syncAll();
        })();
    </script>
@stop
