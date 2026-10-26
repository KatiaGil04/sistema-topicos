<?php

namespace Database\Seeders;

use App\Models\User;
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

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call(VehicleTypeSeeder::class);
        $this->call(VehicleColorSeeder::class);
        $this->call(BrandSeeder::class);
        $this->call(IncidentTypeSeeder::class);
        $this->call(OperationSeeder::class);
        // BrandModelSeeder no existe todavía: siembra algunos modelos manualmente
        // desde /admin/brand-models antes de correr VehicleSeeder, o coméntalo si falla.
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
    }
}
