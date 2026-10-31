<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Contract;
use App\Models\Holiday;
use App\Models\Operation;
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

class AvanceCincoScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Estas pruebas corresponden a una versión de la programación (rutas schedules.validate,
        // schedules.bulk, schedules.reschedule, schedules.holidays y grupos con zone/shift/vehicle
        // en texto) que nunca llegó al repositorio. El equipo unificó el módulo en la versión de
        // Hugo (Avance 04-06), cubierta por ScheduleTest, PersonnelGroupTest y ChangeManagementTest.
        $this->markTestSkipped('Pendiente: adaptar a la versión unificada del módulo de programación.');
    }

    private function createGroup(string $name = 'Grupo A', string $zone = 'Zona Norte', string $vehicle = 'VEH-01'): PersonnelGroup
    {
        $driverType = PersonnelType::factory()->create(['name' => PersonnelType::DRIVER_NAME]);
        $assistantType = PersonnelType::factory()->create(['name' => 'Ayudante']);

        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistantOne = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);
        $assistantTwo = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);

        foreach ([$driver, $assistantOne, $assistantTwo] as $person) {
            Contract::factory()->create([
                'personnel_id' => $person->id,
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
            ]);
        }

        Zone::factory()->create(['name' => $zone]);
        Shift::firstOrCreate(['name' => 'Mañana'], ['start_time' => '06:00:00', 'end_time' => '14:00:00']);
        $this->createVehicle(code: $vehicle);

        return PersonnelGroup::factory()->create([
            'name' => $name,
            'zone' => $zone,
            'shift' => 'Mañana',
            'vehicle' => $vehicle,
            'driver_id' => $driver->id,
            'assistant_one_id' => $assistantOne->id,
            'assistant_two_id' => $assistantTwo->id,
            'weekdays' => [1, 3, 5],
        ]);
    }

    private function createVehicle(string $code = 'VEH-01', int $capacity = 3): Vehicle
    {
        $brand = Brand::create(['name' => 'Marca de prueba']);
        $model = BrandModel::create(['brand_id' => $brand->id, 'name' => 'Modelo de prueba', 'code' => 'MOD-'.uniqid()]);
        $type = VehicleType::create(['name' => 'Compactador '.uniqid()]);
        $color = VehicleColor::create(['name' => 'Blanco '.uniqid(), 'rgb_code' => '#FFFFFF']);

        return Vehicle::create([
            'code' => $code,
            'name' => 'Vehículo '.$code,
            'plate' => 'ABC-'.rand(100, 999),
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'color_id' => $color->id,
            'year' => 2025,
            'load_capacity' => 5,
            'fuel_capacity_l' => 100,
            'compaction_capacity_tn' => 2,
            'occupant_capacity' => $capacity,
            'status' => Vehicle::STATUS_ACTIVE,
        ]);
    }

    public function test_mass_validation_returns_group_feedback_uncovered_days_and_holidays(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        Holiday::create(['date' => '2026-11-04', 'description' => 'Feriado de Prueba', 'is_active' => true]);

        $payload = [
            'mode' => 'mass',
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-06',
            'group_ids' => [$group->id],
        ];

        $res = $this->postJson(route('admin.schedules.validate'), $payload)->assertOk();
        $data = $res->json();

        $this->assertNotEmpty($data['token']);
        $this->assertArrayHasKey('group_feedback', $data);
        $this->assertArrayHasKey($group->id, $data['group_feedback']);
        $this->assertSame('ok', $data['group_feedback'][$group->id]['driver']['status']);
        $this->assertArrayHasKey('uncovered_days', $data);
        $this->assertNotEmpty($data['uncovered_days']);
        $this->assertArrayHasKey('holidays', $data);
        $this->assertCount(1, $data['holidays']);
        $this->assertSame('Feriado de Prueba', $data['holidays'][0]['description']);
    }

    public function test_mass_scheduling_allows_customizing_driver_and_assistants_per_group(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();

        $altDriver = Personnel::factory()->create(['personnel_type_id' => $group->driver->personnel_type_id]);
        Contract::factory()->create(['personnel_id' => $altDriver->id, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);

        $payload = [
            'mode' => 'mass',
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-06',
            'group_ids' => [$group->id],
            'group_data' => [
                $group->id => [
                    'driver_id' => $altDriver->id,
                    'assistant_one_id' => $group->assistant_one_id,
                    'assistant_two_id' => null,
                ],
            ],
        ];

        $token = $this->postJson(route('admin.schedules.validate'), $payload)->assertOk()->json('token');

        $this->post(route('admin.schedules.bulk'), $payload + ['validation_token' => $token])
            ->assertRedirect(route('admin.schedules.index'));

        $operations = Operation::where('personnel_group_id', $group->id)->get();
        $this->assertNotEmpty($operations);

        foreach ($operations as $op) {
            $this->assertEquals($altDriver->id, $op->driver_id);
            $this->assertNull($op->assistant_two_id);
            $this->assertDatabaseHas('operation_crews', [
                'operation_id' => $op->id,
                'role' => 'Conductor',
                'person_name' => trim($altDriver->first_name.' '.$altDriver->last_name),
            ]);
        }
    }

    public function test_bulk_scheduling_supports_selective_holiday_exclusion(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();

        Holiday::create(['date' => '2026-11-02', 'description' => 'Feriado Uno', 'is_active' => true]);
        Holiday::create(['date' => '2026-11-09', 'description' => 'Feriado Dos', 'is_active' => true]);

        // Excluir selectivamente solo '2026-11-02', pero NO '2026-11-09'
        $validatePayload = [
            'mode' => 'mass',
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-15',
            'group_ids' => [$group->id],
            'exclude_holidays' => '1',
            'excluded_holidays' => ['2026-11-02'],
        ];

        // 2026-11-09 no fue excluido, por lo que saldrá un error de no programar en feriado
        $res = $this->postJson(route('admin.schedules.validate'), $validatePayload)->assertStatus(422);
        $this->assertStringContainsString('2026-11-09: No se puede programar en el feriado', implode(' ', $res->json('errors')));

        // Ahora excluimos ambos
        $validatePayload['excluded_holidays'] = ['2026-11-02', '2026-11-09'];
        $resOk = $this->postJson(route('admin.schedules.validate'), $validatePayload)->assertOk();
        $this->assertContains('2026-11-02', $resOk->json('skipped_holidays'));
        $this->assertContains('2026-11-09', $resOk->json('skipped_holidays'));
    }

    public function test_reschedule_operation_updates_shift_and_marks_status_reprogramada(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $nightShift = Shift::create(['name' => 'Noche', 'start_time' => '18:00:00', 'end_time' => '22:00:00']);

        $operation = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => '2026-11-02',
            'shift' => 'Mañana',
            'zone' => $group->zone,
            'route_name' => 'Ruta Centro',
            'vehicle' => $group->vehicle,
            'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant_one_id,
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $reschedulePayload = [
            'changes' => [
                [
                    'type' => 'shift',
                    'field' => 'shift',
                    'old_value' => 'Mañana',
                    'new_value' => 'Noche',
                    'reason' => 'Imprevistos',
                    'description' => 'Habrá obras en la mañana',
                ],
            ],
        ];

        $res = $this->postJson(route('admin.schedules.reschedule', $operation), $reschedulePayload)->assertOk();
        $res->assertJsonPath('success', true);

        $operation->refresh();
        $this->assertSame('Noche', $operation->shift);
        $this->assertSame(Operation::STATUS_RESCHEDULED, $operation->status);

        $this->assertDatabaseHas('schedule_changes', [
            'operation_id' => $operation->id,
            'action' => 'reprogramada',
        ]);
    }

    public function test_reschedule_operation_updates_vehicle(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $newVeh = $this->createVehicle(code: 'VEH-02', capacity: 3);

        $operation = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => '2026-11-02',
            'shift' => 'Mañana',
            'zone' => $group->zone,
            'route_name' => 'Ruta Centro',
            'vehicle' => $group->vehicle,
            'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant_one_id,
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $reschedulePayload = [
            'changes' => [
                [
                    'type' => 'vehicle',
                    'field' => 'vehicle',
                    'old_value' => $group->vehicle,
                    'new_value' => $newVeh->code,
                    'reason' => 'Falla mecánica',
                    'description' => 'Avería en neumático',
                ],
            ],
        ];

        $this->postJson(route('admin.schedules.reschedule', $operation), $reschedulePayload)->assertOk();

        $operation->refresh();
        $this->assertSame('VEH-02', $operation->vehicle);
        $this->assertSame(Operation::STATUS_RESCHEDULED, $operation->status);
    }

    public function test_reschedule_operation_updates_personnel(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();

        $newDriver = Personnel::factory()->create(['personnel_type_id' => $group->driver->personnel_type_id]);
        Contract::factory()->create(['personnel_id' => $newDriver->id, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);

        $operation = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => '2026-11-02',
            'shift' => 'Mañana',
            'zone' => $group->zone,
            'route_name' => 'Ruta Centro',
            'vehicle' => $group->vehicle,
            'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant_one_id,
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $operation->crews()->create([
            'person_name' => 'Conductor Antiguo',
            'dni' => '11111111',
            'role' => 'Conductor',
            'attendance_status' => 'pendiente',
            'is_active' => true,
        ]);

        $reschedulePayload = [
            'changes' => [
                [
                    'type' => 'personnel',
                    'field' => 'driver_id',
                    'old_value' => 'Conductor Antiguo',
                    'new_value' => (string) $newDriver->id,
                    'reason' => 'Descanso médico',
                    'description' => 'Licencia por salud',
                ],
            ],
        ];

        $this->postJson(route('admin.schedules.reschedule', $operation), $reschedulePayload)->assertOk();

        $operation->refresh();
        $this->assertEquals($newDriver->id, $operation->driver_id);
        $this->assertSame(Operation::STATUS_RESCHEDULED, $operation->status);

        $this->assertDatabaseHas('operation_crews', [
            'operation_id' => $operation->id,
            'role' => 'Conductor',
            'dni' => $newDriver->dni,
        ]);
    }

    public function test_details_endpoint_returns_crews_and_change_history(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();

        $operation = Operation::create([
            'personnel_group_id' => $group->id,
            'date' => '2026-11-02',
            'shift' => 'Mañana',
            'zone' => $group->zone,
            'route_name' => 'Ruta Centro',
            'vehicle' => $group->vehicle,
            'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant_one_id,
            'status' => Operation::STATUS_RESCHEDULED,
        ]);

        $operation->crews()->create([
            'person_name' => 'Miguel Díaz Vidarte',
            'dni' => '12345678',
            'role' => 'Conductor',
            'attendance_status' => 'pendiente',
            'is_active' => true,
        ]);

        $operation->scheduleChanges()->create([
            'user_id' => auth()->id(),
            'action' => 'reprogramada',
            'details' => [
                'type' => 'shift',
                'before' => 'Mañana',
                'after' => 'Noche',
                'reason' => 'Imprevistos',
                'description' => 'Obras matutinas',
            ],
        ]);

        $operation->scheduleChanges()->create([
            'user_id' => auth()->id(),
            'action' => 'reprogramada',
            'details' => [
                'type' => 'personnel',
                'before' => 'María Elena Gómez Ruiz',
                'after' => (string) $group->assistant_one_id,
                'reason' => 'Permiso particular',
                'description' => 'Sustitución de personal',
            ],
        ]);

        $res = $this->getJson(route('admin.schedules.details', $operation))->assertOk();
        $data = $res->json();

        $this->assertArrayHasKey('operation', $data);
        $this->assertSame($operation->id, $data['operation']['id']);
        $this->assertArrayHasKey('crews', $data);
        $this->assertCount(1, $data['crews']);
        $this->assertSame('Conductor', $data['crews'][0]['role']);
        $this->assertSame('Miguel Díaz Vidarte', $data['crews'][0]['name']);
        $this->assertArrayHasKey('changes', $data);
        $this->assertCount(2, $data['changes']);
        $types = collect($data['changes'])->pluck('type')->all();
        $this->assertContains('Personal', $types);
        $this->assertContains('Turno', $types);

        $personnelChange = collect($data['changes'])->firstWhere('type', 'Personal');
        $this->assertSame('María Elena Gómez Ruiz', $personnelChange['before']);
        $this->assertSame(trim($group->assistantOne->first_name.' '.$group->assistantOne->last_name), $personnelChange['after']);

        $shiftChange = collect($data['changes'])->firstWhere('type', 'Turno');
        $this->assertSame('Mañana', $shiftChange['before']);
        $this->assertSame('Noche', $shiftChange['after']);
    }

    public function test_holidays_in_range_endpoint(): void
    {
        $this->actingAs(User::factory()->create());
        Holiday::create(['date' => '2026-05-01', 'description' => 'Día del Trabajo', 'is_active' => true]);

        $res = $this->getJson(route('admin.schedules.holidays', [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
        ]))->assertOk();

        $data = $res->json();
        $this->assertArrayHasKey('holidays', $data);
        $this->assertCount(1, $data['holidays']);
        $this->assertSame('Día del Trabajo', $data['holidays'][0]['description']);
    }
}
