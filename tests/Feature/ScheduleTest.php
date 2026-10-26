<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Holiday;
use App\Models\Operation;
use App\Models\OperationCrew;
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

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function createVehicle(string $code = 'VEH-001', string $plate = 'CLO-001'): Vehicle
    {
        $type = VehicleType::firstOrCreate(['name' => 'Compactadora'], ['status' => 1]);
        $brand = Brand::firstOrCreate(['name' => 'Volvo'], ['status' => 1]);
        $model = BrandModel::firstOrCreate(
            ['code' => 'MOD-FH'],
            ['brand_id' => $brand->id, 'name' => 'FH', 'status' => 1]
        );
        $color = VehicleColor::firstOrCreate(['name' => 'Blanco'], ['rgb_code' => '#FFFFFF', 'status' => 1]);

        return Vehicle::create([
            'code' => $code,
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'color_id' => $color->id,
            'name' => "Vehículo {$code}",
            'plate' => $plate,
            'year' => 2022,
            'load_capacity' => 10,
            'fuel_capacity_l' => 100,
            'compaction_capacity_tn' => 8,
            'occupant_capacity' => 3,
            'status' => 1,
        ]);
    }

    protected function createPersonnel(string $dni, string $firstName, string $lastName, string $role): Personnel
    {
        $type = PersonnelType::firstOrCreate(['name' => $role], ['status' => 1]);

        return Personnel::create([
            'dni' => $dni,
            'personnel_type_id' => $type->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'birth_date' => '1990-01-01',
            'phone' => '987654321',
            'email' => "{$dni}@example.com",
            'password' => 'secret123',
            'address' => 'Calle Principal 123',
            'status' => Personnel::STATUS_ACTIVE,
        ]);
    }

    protected function createGroupFixture(): PersonnelGroup
    {
        $shift = Shift::create([
            'name' => 'Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'status' => Shift::STATUS_ACTIVE,
        ]);

        $zone = Zone::factory()->create([
            'name' => 'Zona de prueba',
        ]);

        $vehicle = $this->createVehicle();
        $driver = $this->createPersonnel('10293847', 'Miguel', 'Díaz Vidarte', PersonnelType::DRIVER_NAME);
        $asst1 = $this->createPersonnel('20394857', 'Miguel', 'Gómez', 'Ayudante');
        $asst2 = $this->createPersonnel('30495867', 'Fernando', 'Ramírez', 'Ayudante');

        return PersonnelGroup::create([
            'name' => 'GRUPO A',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $asst1->id,
            'assistant2_id' => $asst2->id,
            'work_days' => ['lunes', 'miercoles', 'viernes', 'domingo'],
            'status' => PersonnelGroup::STATUS_ACTIVE,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_schedules(): void
    {
        $response = $this->get(route('admin.schedules.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_schedules_index_and_json(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroupFixture();

        $op = Operation::create([
            'personnel_group_id' => $group->id,
            'code' => 'OP-2026-0001',
            'date' => '2026-05-04',
            'shift' => 'Mañana (06:00 - 14:00)',
            'shift_id' => $group->shift_id,
            'zone' => 'Zona de prueba',
            'zone_id' => $group->zone_id,
            'route_name' => 'Recorrido Zona de prueba',
            'vehicle' => 'VEH-001 - CLO-001',
            'vehicle_id' => $group->vehicle_id,
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Miguel Díaz Vidarte',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        $responseHtml = $this->actingAs($user)->get(route('admin.schedules.index'));
        $responseHtml->assertOk();
        $responseHtml->assertViewIs('admin.schedules.index');

        $responseJson = $this->actingAs($user)->getJson(route('admin.schedules.index'));
        $responseJson->assertOk();
        $responseJson->assertJsonStructure(['data' => [['id', 'code', 'date', 'status', 'zone', 'shift', 'driver', 'assistants', 'actions']]]);
        $this->assertEquals('OP-2026-0001', $responseJson->json('data.0.code'));
    }

    public function test_can_view_massive_schedule_page(): void
    {
        $user = User::factory()->create();
        $this->createGroupFixture();

        $response = $this->actingAs($user)->get(route('admin.schedules.massive'));
        $response->assertOk();
        $response->assertViewIs('admin.schedules.massive');
        $response->assertSee('Programación Masiva');
        $response->assertSee('GRUPO A');
    }

    public function test_can_validate_massive_schedule_availability_and_detect_holidays(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroupFixture();

        Holiday::create([
            'date' => '2026-05-01',
            'name' => 'Día del Trabajo',
            'status' => Holiday::STATUS_ACTIVE,
            'is_official' => true,
        ]);

        $payload = [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-07',
            'con_descanso_feriados' => 1,
            'groups' => [
                $group->id => [
                    'group_id' => $group->id,
                    'driver_id' => $group->driver_id,
                    'assistant1_id' => $group->assistant1_id,
                    'assistant2_id' => $group->assistant2_id,
                ],
            ],
        ];

        $response = $this->actingAs($user)->postJson(route('admin.schedules.validate-massive'), $payload);
        $response->assertOk();
        $response->assertJsonStructure([
            'is_valid',
            'holidays_found',
            'groups_validation',
            'summary' => ['errors_count', 'warnings_count', 'error_list', 'warning_list'],
        ]);

        $this->assertCount(1, $response->json('holidays_found'));
        $this->assertEquals('Día del Trabajo', $response->json('holidays_found.0.name'));
    }

    public function test_can_generate_massive_schedules_and_skip_holidays(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroupFixture();

        // 2026-05-01 es Viernes (día de trabajo de GRUPO A). Si es feriado y tiene descanso, debe excluirse.
        Holiday::create([
            'date' => '2026-05-01',
            'name' => 'Día del Trabajo',
            'status' => Holiday::STATUS_ACTIVE,
            'is_official' => true,
        ]);

        $payload = [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-07',
            'con_descanso_feriados' => '1',
            'groups' => [
                [
                    'group_id' => $group->id,
                    'driver_id' => $group->driver_id,
                    'assistant1_id' => $group->assistant1_id,
                    'assistant2_id' => $group->assistant2_id,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('admin.schedules.store-massive'), $payload);
        $response->assertRedirect(route('admin.schedules.index'));
        $response->assertSessionHas('success');

        // El feriado 2026-05-01 no debió programarse
        $this->assertFalse(Operation::whereDate('date', '2026-05-01')->where('personnel_group_id', $group->id)->exists());

        // Domingo 2026-05-03 y Lunes 2026-05-04 sí debieron programarse
        $this->assertTrue(Operation::whereDate('date', '2026-05-03')->where('personnel_group_id', $group->id)->where('status', Operation::STATUS_SCHEDULED)->exists());
        $this->assertTrue(Operation::whereDate('date', '2026-05-04')->where('personnel_group_id', $group->id)->where('status', Operation::STATUS_SCHEDULED)->exists());

        $operation = Operation::whereDate('date', '2026-05-04')->first();
        $this->assertNotNull($operation);
        $this->assertCount(3, $operation->crews);
    }

    public function test_can_get_group_details_and_modify_data(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroupFixture();

        $op = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => '2026-05-04',
            'shift' => 'Mañana',
            'shift_id' => $group->shift_id,
            'zone' => 'Zona de prueba',
            'zone_id' => $group->zone_id,
            'route_name' => 'Recorrido 1',
            'vehicle' => 'VEH-001',
            'vehicle_id' => $group->vehicle_id,
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Miguel Díaz Vidarte',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // Detalles del grupo
        $resDetails = $this->actingAs($user)->getJson(route('admin.schedules.group-details', $op));
        $resDetails->assertOk();
        $resDetails->assertJsonFragment(['group_name' => 'GRUPO A']);
        $resDetails->assertJsonFragment(['person_name' => 'Miguel Díaz Vidarte']);

        // Datos para modificar
        $resModify = $this->actingAs($user)->getJson(route('admin.schedules.modify-data', $op));
        $resModify->assertOk();
        $resModify->assertJsonStructure([
            'operation',
            'current_crews',
            'shifts',
            'vehicles',
            'drivers',
            'assistants',
        ]);
    }

    public function test_can_modify_schedule_turn_vehicle_and_personnel_and_status_changes_to_reprogramado(): void
    {
        $user = User::factory()->create(['name' => 'Supervisor Hugo']);
        $group = $this->createGroupFixture();

        $newShift = Shift::create([
            'name' => 'Noche',
            'start_time' => '18:00:00',
            'end_time' => '22:00:00',
            'status' => Shift::STATUS_ACTIVE,
        ]);

        $newVehicle = $this->createVehicle('VEH-002', 'CLO-002');
        $newDriver = $this->createPersonnel('44556677', 'Carlos', 'Soto', PersonnelType::DRIVER_NAME);

        $op = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => '2026-05-04',
            'shift' => 'Mañana (06:00:00 - 14:00:00)',
            'shift_id' => $group->shift_id,
            'zone' => 'Zona de prueba',
            'zone_id' => $group->zone_id,
            'route_name' => 'Recorrido 1',
            'vehicle' => 'Vehículo 03 - CLO-004',
            'vehicle_id' => $group->vehicle_id,
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Miguel Díaz Vidarte',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        $payload = [
            'changes' => [
                [
                    'type' => 'Turno',
                    'old_value' => 'Mañana (06:00:00 - 14:00:00)',
                    'new_id' => $newShift->id,
                    'new_value' => 'Noche (18:00:00 - 22:00:00)',
                    'reason' => 'Imprevistos',
                    'description' => 'Habrá obras por la mañana que impedirán que ingresen las unidades',
                ],
                [
                    'type' => 'Vehículo',
                    'old_value' => 'Vehículo 03 - CLO-004',
                    'new_id' => $newVehicle->id,
                    'new_value' => 'Vehículo 02 - CLO-002',
                    'reason' => 'Imprevistos',
                    'description' => 'Avería imprevista',
                ],
                [
                    'type' => 'Personal',
                    'old_value' => 'Miguel Díaz Vidarte',
                    'new_id' => $newDriver->id,
                    'new_value' => 'Carlos Soto',
                    'reason' => 'Descanso médico',
                    'description' => 'Sustitución justificada',
                ],
            ],
        ];

        $response = $this->actingAs($user)->postJson(route('admin.schedules.modify', $op), $payload);
        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => Operation::STATUS_RESCHEDULED,
            'status_label' => 'Reprogramado',
        ]);

        $op->refresh();

        // 1. Estado debe ser REPROGRAMADO
        $this->assertEquals(Operation::STATUS_RESCHEDULED, $op->status);

        // 2. Turno y vehículo deben haberse actualizado
        $this->assertEquals($newShift->id, $op->shift_id);
        $this->assertEquals($newVehicle->id, $op->vehicle_id);

        // 3. Conductor nuevo activo y conductor anterior desactivado
        $this->assertDatabaseHas('operation_crews', [
            'operation_id' => $op->id,
            'person_name' => 'Carlos Soto',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('operation_crews', [
            'operation_id' => $op->id,
            'person_name' => 'Miguel Díaz Vidarte',
            'is_active' => false,
        ]);

        // 4. Historial registrado en substitutions
        $this->assertDatabaseHas('operation_substitutions', [
            'operation_id' => $op->id,
            'type' => 'Turno',
            'incoming_resource' => 'Noche (18:00:00 - 22:00:00)',
            'reason' => 'Imprevistos',
        ]);
        $this->assertDatabaseHas('operation_substitutions', [
            'operation_id' => $op->id,
            'type' => 'Vehículo',
            'reason' => 'Imprevistos',
        ]);
        $this->assertDatabaseHas('operation_substitutions', [
            'operation_id' => $op->id,
            'type' => 'Personal',
            'reason' => 'Descanso médico',
        ]);
    }

    public function test_reprogrammed_schedule_can_be_started_in_operations(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroupFixture();

        $op = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona de prueba',
            'route_name' => 'Recorrido 1',
            'vehicle' => 'VEH-001',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_RESCHEDULED, // REPROGRAMADO
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Miguel Díaz Vidarte',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        $reasons = [];
        $this->assertTrue($op->canStart($reasons));

        $response = $this->actingAs($user)->post(route('admin.operations.start', $op));
        $response->assertRedirect(route('admin.operations.tracking', $op));

        $op->refresh();
        $this->assertEquals(Operation::STATUS_IN_PROGRESS, $op->status);
    }
}
