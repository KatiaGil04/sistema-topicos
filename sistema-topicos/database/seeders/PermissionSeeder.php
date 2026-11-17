<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

/**
 * Sincroniza la tabla permissions con el catálogo de App\Support\PermissionRegistry.
 * Se puede correr cuantas veces se quiera: crea los nuevos, actualiza etiquetas y
 * borra los que ya no están en el catálogo.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = PermissionRegistry::all();

        foreach ($catalog as $permission) {
            Permission::updateOrCreate(['name' => $permission['name']], $permission);
        }

        Permission::whereNotIn('name', array_column($catalog, 'name'))->delete();
    }
}
