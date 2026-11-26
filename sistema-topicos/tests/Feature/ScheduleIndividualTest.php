<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\ChangeReason;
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
 * Avance 04: nueva programación individual (validar disponibilidad antes de guardar) y eliminar
 * programación. Indicación del docente: no modificar ni eliminar programaciones iniciadas,
 * finalizadas o canceladas.
 */
class ScheduleIndividualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Lunes 02/11/2026: las fechas de las pruebas quedan en el futuro.
        $this->travelTo('2026-11-02 08:00:00');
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

    /** Lunes 02/11 al domingo 08/11/2026 con los días del grupo (lunes, miércoles y viernes). */
    private function payload(PersonnelGroup $group, array $overrides = []): array
    {
        return array_merge([
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-08',
            'group_id' => $group->id,
            'driver_id' => $group->driver_id,
            'assistant1_id' => $group->assistant1_id,
            'assistant2_id' => $group->assistant2_id,
            'work_days' => ['lunes', 'miercoles', 'viernes'],
            'con_descanso_feriados' => '1',
        ], $overrides);
    }

    public function test_create_page_renders_with_groups(): void
    {
        $this->actingAs(User::factory()->create());
        $this->createGroup();

        $this->get(route('admin.schedules.create'))
            ->assertOk()
            ->assertSee('Nueva Programación')
            ->assertSee('Validar Disponibilidad')
            ->assertSee('Grupo A');
    }

    public function test_validation_without_inconsistencies_allows_saving(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        Holiday::create(['date' => '2026-11-04', 'description' => 'Feriado de Prueba', 'is_active' => true]);

        $this->postJson(route('admin.schedules.validate-individual'), $this->payload($group))
            ->assertOk()
            ->assertJsonPath('is_valid', true)
            ->assertJsonPath('dates_count', 2) // lunes y viernes (el miércoles es feriado con descanso)
            ->assertJsonCount(1, 'holidays_found');

        $this->postJson(route('admin.schedules.store'), $this->payload($group))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(2, Operation::count());
        $operation = Operation::first();
        $this->assertSame(Operation::STATUS_SCHEDULED, $operation->status);
        $this->assertSame(3, $operation->activeCrews()->count());
    }

    public function test_user_can_change_days_and_crew_before_saving(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $assistantType = PersonnelType::where('name', 'Ayudante')->first();
        $other = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);
        Contract::factory()->create(['personnel_id' => $other->id, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);

        $this->postJson(route('admin.schedules.store'), $this->payload($group, [
            'assistant2_id' => $other->id,
            'work_days' => ['martes', 'jueves'],
        ]))->assertOk();

        $this->assertSame(2, Operation::count());
        $this->assertTrue(Operation::first()->activeCrews()->where('personnel_id', $other->id)->exists());
    }

    public function test_inconsistencies_block_saving(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        Vacation::factory()->create([
            'personnel_id' => $group->driver_id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-10',
            'status' => Vacation::STATUS_APPROVED,
        ]);

        $this->postJson(route('admin.schedules.validate-individual'), $this->payload($group))
            ->assertOk()
            ->assertJsonPath('is_valid', false)
            ->assertJsonPath('feedback.driver.status', 'error');

        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertStatus(422);
        $this->assertSame(0, Operation::count());
    }

    public function test_same_person_twice_is_an_inconsistency(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();

        $this->postJson(route('admin.schedules.validate-individual'), $this->payload($group, [
            'assistant2_id' => $group->assistant1_id,
        ]))->assertOk()->assertJsonPath('is_valid', false);
    }

    public function test_crew_already_scheduled_in_another_zone_same_shift_is_an_inconsistency(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $other = $this->createGroup('Grupo B', 'Zona Sur', 'VEH-02');
        $other->update(['driver_id' => $group->driver_id]);

        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertOk();

        $this->postJson(route('admin.schedules.validate-individual'), $this->payload($other->fresh(), [
            'driver_id' => $group->driver_id,
        ]))->assertOk()
            ->assertJsonPath('is_valid', false)
            ->assertJsonPath('feedback.driver.status', 'error');
    }

    public function test_schedule_can_be_deleted_before_it_starts(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertOk();
        $operation = Operation::first();

        $this->deleteJson(route('admin.schedules.destroy', $operation))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertModelMissing($operation);
    }

    public function test_started_finished_or_cancelled_schedules_cannot_be_changed_or_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertOk();
        $operation = Operation::first();

        foreach ([Operation::STATUS_IN_PROGRESS, Operation::STATUS_FINISHED, Operation::STATUS_CANCELLED] as $status) {
            $operation->update(['status' => $status]);

            $this->getJson(route('admin.schedules.modify-data', $operation))->assertStatus(422);
            $this->postJson(route('admin.schedules.modify', $operation), [
                'changes' => [[
                    'type' => 'Fecha',
                    'old_value' => '02/11/2026',
                    'new_id' => '2026-11-03',
                    'new_value' => '03/11/2026',
                    'reason' => 'Prueba',
                ]],
            ])->assertStatus(422);
            $this->deleteJson(route('admin.schedules.destroy', $operation))->assertStatus(422);

            $this->assertSame($status, $operation->fresh()->status);
            $this->assertSame('2026-11-02', $operation->fresh()->date->format('Y-m-d'));
        }
    }

    public function test_dashboard_editor_rejects_finished_schedules(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertOk();
        $operation = Operation::first();
        $operation->update(['status' => Operation::STATUS_FINISHED]);

        $this->getJson(route('admin.schedules.dashboard-editor', $operation))
            ->assertOk()
            ->assertJsonPath('operation.is_locked', true);

        $this->post(route('admin.schedules.dashboard-update', $operation), [
            'new_date' => '2026-11-03',
            'change_reason_id' => ChangeReason::create(['name' => 'Prueba'])->id,
        ])->assertSessionHas('error');

        $this->assertSame(Operation::STATUS_FINISHED, $operation->fresh()->status);
    }

    public function test_listing_shows_lock_instead_of_edit_for_finished_schedules(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertOk();
        Operation::first()->update(['status' => Operation::STATUS_FINISHED]);

        $rows = $this->getJson(route('admin.schedules.index'))->assertOk()->json('data');
        $finished = collect($rows)->firstWhere('status', Operation::STATUS_FINISHED);
        $pending = collect($rows)->firstWhere('status', Operation::STATUS_SCHEDULED);

        $this->assertTrue($finished['is_locked']);
        $this->assertStringNotContainsString('btn-modify-schedule', $finished['actions']);
        $this->assertStringContainsString('btn-delete-schedule', $pending['actions']);
    }

    public function test_new_codes_do_not_collide_with_existing_ones(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->createGroup();
        // Código "adelantado" respecto del id (pasa con seeders o programaciones eliminadas).
        Operation::create(['code' => 'OP-2026-0002', 'date' => '2026-11-01', 'shift' => 'X', 'zone' => 'Otra', 'route_name' => 'R', 'vehicle' => 'V', 'status' => Operation::STATUS_FINISHED]);

        $this->postJson(route('admin.schedules.store'), $this->payload($group))->assertOk();

        $this->assertSame(Operation::count(), Operation::distinct()->count('code'));
    }
}
