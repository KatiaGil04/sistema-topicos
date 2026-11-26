<?php

namespace App\Support;

class PermissionRegistry
{
    public const ACTION_LABELS = [
        'view' => 'Ver',
        'create' => 'Crear',
        'edit' => 'Editar',
        'delete' => 'Eliminar',
    ];

    public const MODULES = [
        [
            'module' => 'Gestión de Vehículos',
            'icon' => 'bi bi-truck-front',
            'groups' => [
                ['key' => 'colors', 'label' => 'Colores', 'icon' => 'bi bi-palette', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'brands', 'label' => 'Marcas', 'icon' => 'bi bi-tags', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'brandmodels', 'label' => 'Modelos', 'icon' => 'bi bi-car-front', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'vehicletypes', 'label' => 'Tipos de Vehículos', 'icon' => 'bi bi-diagram-3', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'vehicles', 'label' => 'Vehículos', 'icon' => 'bi bi-truck', 'actions' => ['view', 'create', 'edit', 'delete'],
                    'extra' => ['manage-images' => 'Gestionar Imágenes de Vehículos']],
                ['key' => 'maintenances', 'label' => 'Mantenimientos', 'icon' => 'bi bi-tools', 'actions' => ['view', 'create', 'edit', 'delete']],
            ],
        ],
        [
            'module' => 'Gestión de Personal',
            'icon' => 'bi bi-people',
            'groups' => [
                ['key' => 'employeetypes', 'label' => 'Tipos de Personal', 'icon' => 'bi bi-person-badge', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'employees', 'label' => 'Personal', 'icon' => 'bi bi-people', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'contracttypes', 'label' => 'Tipos de Contrato', 'icon' => 'bi bi-file-earmark-ruled', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'contracts', 'label' => 'Contratos', 'icon' => 'bi bi-file-earmark-text', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'attendances', 'label' => 'Asistencia', 'icon' => 'bi bi-clipboard-check', 'actions' => ['view', 'create', 'edit', 'delete'],
                    'labels' => ['create' => 'Registrar Asistencia']],
                ['key' => 'vacations', 'label' => 'Vacaciones', 'icon' => 'bi bi-umbrella', 'actions' => ['view', 'create', 'edit', 'delete']],
            ],
        ],
        [
            'module' => 'Gestión de Programación',
            'icon' => 'bi bi-calendar4',
            'groups' => [
                ['key' => 'shifts', 'label' => 'Turnos', 'icon' => 'bi bi-clock', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'zones', 'label' => 'Zonas', 'icon' => 'bi bi-map', 'actions' => ['view', 'create', 'edit', 'delete'],
                    'extra' => ['map-view' => 'Ver Mapa de Zonas']],
                ['key' => 'holidays', 'label' => 'Feriados', 'icon' => 'bi bi-calendar-event', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'employeegroups', 'label' => 'Grupos de Personal', 'icon' => 'bi bi-people-fill', 'actions' => ['view', 'create', 'edit', 'delete'],
                    'labels' => ['create' => 'Crear Grupos', 'edit' => 'Editar Grupos', 'delete' => 'Eliminar Grupos']],
                ['key' => 'scheduling', 'label' => 'Programación', 'icon' => 'bi bi-calendar-check', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi bi-speedometer2', 'actions' => ['view']],
            ],
        ],
        [
            'module' => 'Gestión de Cambios',
            'icon' => 'bi bi-arrow-left-right',
            'groups' => [
                ['key' => 'reasons', 'label' => 'Motivos', 'icon' => 'bi bi-card-list', 'actions' => ['view', 'create', 'edit', 'delete']],
                ['key' => 'scheduling-changes', 'label' => 'Cambios', 'icon' => 'bi bi-arrow-repeat', 'actions' => ['view', 'create', 'edit', 'delete']],
            ],
        ],
        [
            'module' => 'Operación del Día',
            'icon' => 'bi bi-play-circle',
            'groups' => [
                ['key' => 'operations', 'label' => 'Operaciones', 'icon' => 'bi bi-play-circle', 'actions' => ['view'],
                    'extra' => ['manage' => 'Gestionar Operaciones']],
            ],
        ],
        [
            'module' => 'Gestión de Incidencias',
            'icon' => 'bi bi-exclamation-triangle',
            'groups' => [
                ['key' => 'incidents', 'label' => 'Incidencias', 'icon' => 'bi bi-exclamation-triangle', 'actions' => ['view', 'create', 'edit']],
                ['key' => 'incidenttypes', 'label' => 'Tipos de Incidencia', 'icon' => 'bi bi-list-check', 'actions' => ['view', 'create', 'edit', 'delete']],
            ],
        ],
        [
            'module' => 'Gestión de Usuarios',
            'icon' => 'bi bi-person-gear',
            'groups' => [
                ['key' => 'users', 'label' => 'Usuarios', 'icon' => 'bi bi-people', 'actions' => ['view', 'create', 'edit', 'delete'],
                    'extra' => ['manage' => 'Gestionar Permisos de Usuarios']],
                ['key' => 'usertypes', 'label' => 'Tipos de Usuario', 'icon' => 'bi bi-person-vcard', 'actions' => ['view', 'create', 'edit', 'delete'],
                    'extra' => ['manage' => 'Configurar Permisos por Tipo de Usuario']],
            ],
        ],
    ];

    public const ROUTE_GROUPS = [
        'vehicle-colors' => 'colors',
        'brands' => 'brands',
        'brand-models' => 'brandmodels',
        'vehicle-types' => 'vehicletypes',
        'vehicles' => 'vehicles',
        'maintenances' => 'maintenances',
        'personnel-types' => 'employeetypes',
        'personnel' => 'employees',
        'contract-types' => 'contracttypes',
        'contracts' => 'contracts',
        'attendances' => 'attendances',
        'vacations' => 'vacations',
        'shifts' => 'shifts',
        'zones' => 'zones',
        'holidays' => 'holidays',
        'personnel-groups' => 'employeegroups',
        'schedules' => 'scheduling',
        'change-reasons' => 'reasons',
        'schedule-changes' => 'scheduling-changes',
        'operations' => 'operations',
        'incidents' => 'incidents',
        'incident-types' => 'incidenttypes',
        'users' => 'users',
        'user-types' => 'usertypes',
    ];

    public const ROUTE_ACTIONS = [
        'index' => 'view',
        'show' => 'view',
        'create' => 'create',
        'store' => 'create',
        'edit' => 'edit',
        'update' => 'edit',
        'toggle-status' => 'edit',
        'destroy' => 'delete',
    ];

    public const ROUTE_OVERRIDES = [
        'admin.vehicles.options.*' => 'vehicles.view',
        'admin.vehicles.images.*' => 'vehicles.manage-images',
        'admin.zones.map' => 'zones.map-view',
        'admin.zones.map-data' => 'zones.map-view',
        'admin.holidays.load-peru' => 'holidays.create',
        'admin.vacations.approve' => 'vacations.edit',
        'admin.vacations.reject' => 'vacations.edit',
        'admin.incidents.export' => 'incidents.view',
        'admin.incidents.update-status' => 'incidents.edit',
        'admin.schedules.dashboard' => 'dashboard.view',
        'admin.schedules.dashboard-editor' => 'dashboard.view',
        'admin.schedules.dashboard-update' => 'scheduling.edit',
        'admin.schedules.massive' => 'scheduling.create',
        'admin.schedules.validate-massive' => 'scheduling.create',
        'admin.schedules.store-massive' => 'scheduling.create',
        'admin.schedules.validate-individual' => 'scheduling.create',
        'admin.schedules.group-details' => 'scheduling.view',
        'admin.schedules.modify-data' => 'scheduling.edit',
        'admin.schedules.modify' => 'scheduling.edit',
        'admin.schedule-changes.store-massive' => 'scheduling-changes.create',
        'admin.operations.index' => 'operations.view',
        'admin.operations.show' => 'operations.view',
        'admin.operations.monitoring' => 'operations.view',
        'admin.operations.gps-polling' => 'operations.view',
        'admin.operations.tracking' => 'operations.view',
        'admin.operations.history' => 'operations.view',
        'admin.operations.*' => 'operations.manage',
        'admin.users.permissions.*' => 'users.manage',
        'admin.user-types.permissions.*' => 'usertypes.manage',
    ];

    public static function all(): array
    {
        $permissions = [];
        $sort = 0;

        foreach (self::MODULES as $module) {
            foreach ($module['groups'] as $group) {
                foreach ($group['actions'] as $action) {
                    $permissions[] = [
                        'name' => "{$group['key']}.{$action}",
                        'label' => $group['labels'][$action] ?? self::ACTION_LABELS[$action].' '.$group['label'],
                        'module' => $module['module'],
                        'group' => $group['label'],
                        'sort' => ++$sort,
                    ];
                }

                foreach ($group['extra'] ?? [] as $action => $label) {
                    $permissions[] = [
                        'name' => "{$group['key']}.{$action}",
                        'label' => $label,
                        'module' => $module['module'],
                        'group' => $group['label'],
                        'sort' => ++$sort,
                    ];
                }
            }
        }

        return $permissions;
    }

    public static function names(): array
    {
        return array_column(self::all(), 'name');
    }

    public static function exists(string $ability): bool
    {
        return in_array($ability, self::names(), true);
    }

    public static function abilityForRoute(?string $routeName): ?string
    {
        if (! $routeName || ! str_starts_with($routeName, 'admin.')) {
            return null;
        }

        foreach (self::ROUTE_OVERRIDES as $pattern => $ability) {
            if ($pattern === $routeName
                || (str_ends_with($pattern, '*') && str_starts_with($routeName, substr($pattern, 0, -1)))) {
                return $ability;
            }
        }

        $parts = explode('.', $routeName);
        $resource = $parts[1] ?? null;
        $action = self::ROUTE_ACTIONS[end($parts)] ?? null;
        $group = self::ROUTE_GROUPS[$resource] ?? null;

        return $group && $action ? "{$group}.{$action}" : null;
    }

    public static function currentRouteAbilities(): array
    {
        $group = self::groupForRoute(request()->route()?->getName());
        $user = auth()->user();
        $abilities = [];

        foreach (['create', 'edit', 'delete'] as $action) {
            $ability = "{$group}.{$action}";
            $abilities[$action] = ! $group || ! $user || ! self::exists($ability) || $user->can($ability);
        }

        return $abilities;
    }

    public static function groupForRoute(?string $routeName): ?string
    {
        $ability = self::abilityForRoute($routeName);

        return $ability ? explode('.', $ability)[0] : null;
    }
}
