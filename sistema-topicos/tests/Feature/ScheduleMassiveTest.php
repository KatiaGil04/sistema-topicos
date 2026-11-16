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
use App\Models\Vacation;
use App\Models\Vehicle;
use App\Models\VehicleColor;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Módulo de Programaciones, versión de Katia (Avance 05): listado, programación masiva
 * (validar y guardar) y modificación de una programación con su historial.
 * Reemplaza a ScheduleTest y AvanceCincoScheduleTest, que probaban la versión anterior
 * (validateAvailability, bulk, reschedule, details...), ya retirada del controlador.
 */
class ScheduleMassiveTest extends TestCase
{
    use RefreshDatabase;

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

        $zoneModel = Zone::factory()->create(['name' => $zone]);
        $shift = Shift::firstOrCreate(['name' => 'Mañana'], ['start_time' => '06:00:00', 'end_time' => '14:00:00']);
        $vehicleModel = $this->createVehicle(code: $vehicle);

        // Esquema unificado de grupos (shift_id/zone_id/vehicle_id, assistant1/2_id, work_days).
        return PersonnelGroup::factory()->create([
            'name' => $name,
            'zone_id' => $zoneModel->id,
            'shift_id' => $shift->id,
            'vehicle_id' => $vehicleModel->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistantOne->id,
            'assistant2_id' => $assistantTwo->id,
            'work_days' => ['lunes', 'miercoles', 'viernes'],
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

    /** Semana del lunes 02/11/2026 al domingo 08/11/2026, con feriado el miércoles 04. */
    private function payload(PersonnelGroup $group, bool $restOnHolidays = true): array
    {
        return [
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-08',
            'con_descanso_feriados' => $restOnHolidays ? '1' : '0',
            'groups' => [[
                'group_id' => $group->id,
                'driver_id' => $group->driver_id,
                'assistant1_id' => $group->assistant1_id,
                'assistant2_id' => $group->assistant2_id,
            ]],
        ];
    }

    public function test_schedule_pages_render(): void
    {
        $this->actingAs(User::factory()->create());
        $this->createGroup();

        $this->get(route('admin.schedules.index'))->assertOk();
        $this->get(route('admin.schedules.massive'))->assertOk()->assertSee('Grupo A');
    }

    public function test_mass_validation_reports_uncovered_days_and_holidays(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        Holiday::create(['date' => '2026-11-04', 'description' => 'Feriado de Prueba', 'is_active' => true]);

        $data = $this->postJson(route('admin.schedules.validate-massive'), $this->payload($group))
            ->assertOk()
            ->assertJsonPath('is_valid', true)
            ->assertJsonCount(1, 'holidays_found')
            ->json();

        // Trabaja lunes, miércoles y viernes; el miércoles es feriado con descanso → cubre 2 de 7 días.
        $this->assertSame(5, $data['groups_validation'][$group->id]['uncovered_days']);
    }

    public function test_mass_validation_blocks_driver_on_vacation(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        Vacation::factory()->create([
            'personnel_id' => $group->driver_id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-10',
            'status' => Vacation::STATUS_APPROVED,
        ]);

        $data = $this->postJson(route('admin.schedules.validate-massive'), $this->payload($group))
            ->assertOk()
            ->assertJsonPath('is_valid', false)
            ->json();

        $this->assertSame('error', $data['groups_validation'][$group->id]['driver_status']);
    }

    public function test_mass_scheduling_creates_daily_operations_and_does_not_duplicate(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        Holiday::create(['date' => '2026-11-04', 'description' => 'Feriado de Prueba', 'is_active' => true]);

        $this->postJson(route('admin.schedules.store-massive'), $this->payload($group))->assertOk();

        $operations = Operation::orderBy('date')->get();
        $this->assertSame(['2026-11-02', '2026-11-06'], $operations->map(fn ($op) => $op->date->toDateString())->all());
        $this->assertTrue($operations->every(fn ($op) => $op->status === Operation::STATUS_SCHEDULED && $op->zone_id === $group->zone_id));
        $this->assertSame(3, $operations->first()->activeCrews()->count());

        // Volver a programar la misma semana actualiza en lugar de duplicar.
        $this->postJson(route('admin.schedules.store-massive'), $this->payload($group))->assertOk();
        $this->assertSame(2, Operation::count());

        // Sin descanso en feriados también se programa el miércoles.
        $this->postJson(route('admin.schedules.store-massive'), $this->payload($group, false))->assertOk();
        $this->assertSame(3, Operation::count());
    }

    public function test_operation_can_be_modified_and_keeps_history(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $this->postJson(route('admin.schedules.store-massive'), $this->payload($group))->assertOk();
        $operation = Operation::orderBy('date')->firstOrFail();
        $night = Shift::create(['name' => 'Noche', 'start_time' => '22:00:00', 'end_time' => '06:00:00']);

        $this->getJson(route('admin.schedules.group-details', $operation))
            ->assertOk()
            ->assertJsonCount(3, 'crews');
        $this->getJson(route('admin.schedules.modify-data', $operation))->assertOk();

        $this->postJson(route('admin.schedules.modify', $operation), [
            'changes' => [[
                'type' => 'Turno',
                'old_value' => (string) $operation->shift,
                'new_id' => $night->id,
                'new_value' => 'Noche',
                'reason' => 'Reprogramación por mantenimiento',
            ]],
        ])->assertOk()->assertJsonPath('status', Operation::STATUS_RESCHEDULED);

        $operation->refresh();
        $this->assertSame($night->id, $operation->shift_id);
        $this->assertSame(Operation::STATUS_RESCHEDULED, $operation->status);

        $this->getJson(route('admin.schedules.group-details', $operation))
            ->assertOk()
            ->assertJsonCount(1, 'history')
            ->assertJsonPath('history.0.reason', 'Reprogramación por mantenimiento');
    }

    public function test_a_change_without_reason_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $this->postJson(route('admin.schedules.store-massive'), $this->payload($group))->assertOk();
        $operation = Operation::firstOrFail();

        $this->postJson(route('admin.schedules.modify', $operation), [
            'changes' => [['type' => 'Turno', 'old_value' => 'Mañana', 'new_id' => 1, 'new_value' => 'Noche']],
        ])->assertUnprocessable()->assertJsonValidationErrors('changes.0.reason');
    }
}
