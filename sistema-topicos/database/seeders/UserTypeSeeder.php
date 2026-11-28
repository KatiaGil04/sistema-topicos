<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\UserType;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

class UserTypeSeeder extends Seeder
{
    private const PROFILES = [
        UserType::ADMINISTRATOR => ['Acceso total al sistema.', true, [], []],
        'Gestión Vehicular' => ['Administra colores, marcas, modelos, tipos y vehículos.', false, ['Gestión de Vehículos'], []],
        'Control de Personal' => ['Administra personal, contratos, asistencias y vacaciones.', false, ['Gestión de Personal'], []],
        'Supervisor' => [
            'Planifica turnos, zonas, grupos y la programación, y registra los cambios.',
            false,
            ['Gestión de Programación', 'Gestión de Cambios'],
            ['operations.view', 'incidents.view'],
        ],
        'Operador' => [
            'Sigue la operación del día y registra incidencias.',
            false,
            ['Operación del Día', 'Gestión de Incidencias'],
            ['scheduling.view', 'zones.view', 'zones.map-view'],
        ],
    ];

    public function run(): void
    {
        foreach (self::PROFILES as $name => [$description, $fullAccess, $modules, $extra]) {
            $type = UserType::updateOrCreate(
                ['name' => $name],
                ['description' => $description, 'full_access' => $fullAccess, 'status' => UserType::STATUS_ACTIVE],
            );

            $names = collect(PermissionRegistry::all())
                ->whereIn('module', $modules)
                ->pluck('name')
                ->merge($extra);

            $type->permissions()->sync(
                $fullAccess ? [] : Permission::whereIn('name', $names)->pluck('id')
            );
        }
    }
}
