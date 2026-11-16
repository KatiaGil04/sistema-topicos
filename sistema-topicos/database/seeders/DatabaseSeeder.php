<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Usuarios y permisos (Avance 07): primero el catálogo y los perfiles, luego el administrador.
        // UserTypeSeeder va después porque cada perfil (tipo) se arma con los permisos del catálogo.
        $this->call(PermissionSeeder::class);
        $this->call(UserTypeSeeder::class);

        $admin = User::firstOrNew(['email' => 'test@example.com']);
        if (! $admin->exists) {
            $admin->fill(User::factory()->raw(['name' => 'Test User', 'email' => 'test@example.com']));
        }
        $admin->fill([
            'last_name' => $admin->last_name ?? 'Administrador',
            'user_type_id' => UserType::administrator()->id,
            'status' => User::STATUS_ACTIVE,
        ])->save();

        $this->call(VehicleTypeSeeder::class);
        $this->call(VehicleColorSeeder::class);
        $this->call(BrandSeeder::class);
        $this->call(IncidentTypeSeeder::class);
        $this->call(OperationSeeder::class);
        $this->call(BrandModelSeeder::class);
        $this->call(VehicleSeeder::class);
        $this->call(PersonnelTypeSeeder::class);
        $this->call(PersonnelSeeder::class);
        $this->call(ContractTypeSeeder::class);
        $this->call(ContractSeeder::class);
        $this->call(ShiftSeeder::class);
        $this->call(AttendanceSeeder::class);
        $this->call(VacationSeeder::class);
        $this->call(DistrictSeeder::class);
        $this->call(SectorSeeder::class);
        $this->call(ZoneSeeder::class);
        $this->call(HolidaySeeder::class);
        $this->call(PersonnelGroupSeeder::class);
        $this->call(ChangeReasonSeeder::class);
        $this->call(ScheduleSeeder::class);
    }
}
