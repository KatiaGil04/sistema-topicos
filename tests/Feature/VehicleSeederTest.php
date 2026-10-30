<?php

namespace Tests\Feature;

use App\Models\Vehicle;
use Database\Seeders\VehicleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_seed_creates_active_units_with_models_without_duplicates(): void
    {
        $this->seed(VehicleSeeder::class);
        $this->seed(VehicleSeeder::class);

        $this->assertDatabaseCount('vehicles', 3);
        $this->assertDatabaseCount('brandmodels', 3);
        $this->assertDatabaseHas('vehicles', ['code' => 'VEH-001', 'plate' => 'EAG-402', 'status' => 1]);
        $this->assertDatabaseHas('vehicles', ['code' => 'VEH-002', 'plate' => 'EAG-510', 'status' => 1]);
        $this->assertDatabaseHas('vehicles', ['code' => 'VEH-003', 'plate' => 'EAG-112', 'status' => 1]);
        $this->assertSame(3, Vehicle::active()->whereHas('model')->whereHas('type')->whereHas('color')->count());
    }
}
