@extends('layouts.admin.crud')

@section('title', 'Permisos de Usuario | Proyecto RSU')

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
        title="Permisos de Usuario"
        :description="$user->fullName() . ' — ' . $user->email"
        :show-button="false"
    >
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Volver a Usuarios</span>
            </a>
        </x-slot:actions>
    </x-admin.crud-header>

    @if ($locked)
        <div class="alert alert-info d-flex gap-2 align-items-start" role="status">
            <i class="bi bi-shield-lock fs-5" aria-hidden="true"></i>
            <div>
                Este usuario es de tipo <strong>{{ $user->userType->name }}</strong> y siempre tiene
                <strong>acceso completo</strong> a todos los módulos, por eso sus permisos están bloqueados.
                Para limitarlo, primero cámbiale el tipo de usuario.
            </div>
        </div>
    @endif

    <form id="permissions-form" method="POST" action="{{ route('admin.users.permissions.update', $user) }}"
        data-crud-page data-redirect="{{ route('admin.users.index') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="crud-permissions-banner">
            <div>
                <h2><i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Configurar Permisos de Acceso</h2>
                <p>Marca lo que este usuario puede ver y hacer en cada módulo del sistema.</p>
            </div>
            <div class="crud-permissions-banner-actions">
                @if (! $locked && $user->userType)
                    <button type="button" id="perm-apply-type" class="btn btn-sm btn-light"
                        title="Marca solo los permisos por defecto del perfil {{ $user->userType->name }}">
                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                        Permisos del tipo {{ $user->userType->name }}
                    </button>
                @endif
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
                <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>Guardar permisos</span>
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

            // Perfil: deja marcados exactamente los permisos por defecto del tipo del usuario.
            const typeDefaults = @json($typeDefaults);
            document.getElementById('perm-apply-type')?.addEventListener('click', () => {
                items().forEach((box) => { box.checked = typeDefaults.includes(box.value); });
                syncAll();
            });

            form.addEventListener('change', (e) => {
                if (e.target.matches('[data-perm-item]')) syncAll();
            });

            syncAll();
        })();
    </script>
@stop
