<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleColor;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelGroupTest extends TestCase
{
    use RefreshDatabase;

    protected function createVehicle(): Vehicle
    {
        $type = VehicleType::create(['name' => 'Compactadora', 'status' => 1]);
        $brand = Brand::create(['name' => 'Volvo', 'status' => 1]);
        $model = BrandModel::create([
            'brand_id' => $brand->id,
            'name' => 'FH',
            'code' => 'MOD-FH',
            'status' => 1,
        ]);
        $color = VehicleColor::create(['name' => 'Blanco', 'rgb_code' => '#FFFFFF', 'status' => 1]);

        return Vehicle::create([
            'code' => 'CLO-004',
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'color_id' => $color->id,
            'name' => 'Vehículo 03',
            'plate' => 'CLO-004',
            'year' => 2022,
            'load_capacity' => 10,
            'fuel_capacity_l' => 100,
            'compaction_capacity_tn' => 8,
            'occupant_capacity' => 3,
            'status' => 1,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_personnel_groups(): void
    {
        $response = $this->get(route('admin.personnel-groups.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_view_personnel_groups_listing(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $shift = Shift::factory()->create(['name' => 'Mañana']);
        $zone = Zone::factory()->create(['name' => 'Zona de prueba']);
        $vehicle = $this->createVehicle();

        $driverType = PersonnelType::create(['name' => PersonnelType::DRIVER_NAME, 'status' => 1]);
        $assistantType = PersonnelType::create(['name' => 'Ayudante', 'status' => 1]);

        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant1 = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);

        PersonnelGroup::create([
            'name' => 'Grupo A',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant1->id,
            'work_days' => ['lunes', 'miercoles', 'viernes'],
            'status' => 1,
        ]);

        $response = $this->get(route('admin.personnel-groups.index'));
        $response->assertOk();
        $response->assertSee('Lista de Grupos de Personal');

        $jsonResponse = $this->getJson(route('admin.personnel-groups.index'));
        $jsonResponse->assertOk()
            ->assertJsonFragment(['name' => 'Grupo A']);
    }

    public function test_admin_can_store_personnel_group(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $shift = Shift::factory()->create();
        $zone = Zone::factory()->create();
        $vehicle = $this->createVehicle();

        $driverType = PersonnelType::create(['name' => PersonnelType::DRIVER_NAME, 'status' => 1]);
        $assistantType = PersonnelType::create(['name' => 'Ayudante', 'status' => 1]);

        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant1 = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);
        $assistant2 = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);

        $response = $this->postJson(route('admin.personnel-groups.store'), [
            'name' => 'Grupo B',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant1->id,
            'assistant2_id' => $assistant2->id,
            'work_days' => ['lunes', 'martes', 'miercoles'],
            'status' => 1,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('personnel_groups', [
            'name' => 'Grupo B',
            'shift_id' => $shift->id,
            'driver_id' => $driver->id,
            'status' => 1,
        ]);
    }

    public function test_admin_can_update_personnel_group(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $shift = Shift::factory()->create();
        $zone = Zone::factory()->create();
        $vehicle = $this->createVehicle();

        $driverType = PersonnelType::create(['name' => PersonnelType::DRIVER_NAME, 'status' => 1]);
        $assistantType = PersonnelType::create(['name' => 'Ayudante', 'status' => 1]);

        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant1 = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);

        $group = PersonnelGroup::create([
            'name' => 'Grupo Original',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant1->id,
            'work_days' => ['lunes', 'viernes'],
            'status' => 1,
        ]);

        $response = $this->putJson(route('admin.personnel-groups.update', $group), [
            'name' => 'Grupo Actualizado',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant1->id,
            'assistant2_id' => null,
            'work_days' => ['lunes', 'martes', 'miercoles', 'jueves'],
            'status' => 1,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('personnel_groups', [
            'id' => $group->id,
            'name' => 'Grupo Actualizado',
        ]);
    }

    public function test_admin_can_toggle_personnel_group_status(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $shift = Shift::factory()->create();
        $zone = Zone::factory()->create();
        $vehicle = $this->createVehicle();

        $driverType = PersonnelType::create(['name' => PersonnelType::DRIVER_NAME, 'status' => 1]);
        $assistantType = PersonnelType::create(['name' => 'Ayudante', 'status' => 1]);

        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant1 = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);

        $group = PersonnelGroup::create([
            'name' => 'Grupo C',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant1->id,
            'work_days' => ['sabado'],
            'status' => 1,
        ]);

        $response = $this->patchJson(route('admin.personnel-groups.toggle-status', $group));
        $response->assertOk()
            ->assertJson(['status' => 0]);

        $this->assertDatabaseHas('personnel_groups', [
            'id' => $group->id,
            'status' => 0,
        ]);
    }

    public function test_admin_can_delete_personnel_group(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $shift = Shift::factory()->create();
        $zone = Zone::factory()->create();
        $vehicle = $this->createVehicle();

        $driverType = PersonnelType::create(['name' => PersonnelType::DRIVER_NAME, 'status' => 1]);
        $assistantType = PersonnelType::create(['name' => 'Ayudante', 'status' => 1]);

        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant1 = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);

        $group = PersonnelGroup::create([
            'name' => 'Grupo D',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant1->id,
            'work_days' => ['domingo'],
            'status' => 1,
        ]);

        $response = $this->deleteJson(route('admin.personnel-groups.destroy', $group));
        $response->assertOk();

        $this->assertDatabaseMissing('personnel_groups', ['id' => $group->id]);
    }
}
