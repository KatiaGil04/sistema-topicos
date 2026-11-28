<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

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
