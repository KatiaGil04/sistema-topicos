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

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function group(string $name = 'Grupo Norte', string $zone = 'Zona Norte', string $vehicle = 'Camión 1'): PersonnelGroup
    {
        $driverType = PersonnelType::factory()->create(['name' => PersonnelType::DRIVER_NAME]);
        $assistantType = PersonnelType::factory()->create(['name' => 'Ayudante']);
        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);
        foreach ([$driver, $assistant] as $person) {
            Contract::factory()->create([
                'personnel_id' => $person->id,
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
            ]);
        }
        $zoneModel = Zone::factory()->create(['name' => $zone]);
        $shift = Shift::factory()->create(['name' => 'Mañana']);
        $vehicleModel = $this->registeredVehicle(code: $vehicle);

        // Esquema unificado de grupos (shift_id/zone_id/vehicle_id, assistant1_id, work_days).
        return PersonnelGroup::factory()->create([
            'name' => $name,
            'zone_id' => $zoneModel->id,
            'shift_id' => $shift->id,
            'vehicle_id' => $vehicleModel->id,
            'driver_id' => $driver->id,
            'assistant1_id' => $assistant->id,
            'work_days' => ['lunes', 'miercoles', 'viernes'],
        ]);
    }

    private function input(PersonnelGroup $group): array
    {
        return [
            'mode' => 'single',
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-06',
            'group_id' => $group->id,
            'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant1_id,
            'weekdays' => ['1', '3', '5'],
        ];
    }

    private function registeredVehicle(string $code = 'CAM-01', int $capacity = 3): Vehicle
    {
        $brand = Brand::create(['name' => 'Marca de prueba']);
        $model = BrandModel::create(['brand_id' => $brand->id, 'name' => 'Modelo de prueba', 'code' => 'MOD-01']);
        $type = VehicleType::create(['name' => 'Camión']);
        $color = VehicleColor::create(['name' => 'Verde', 'rgb_code' => '#008000']);

        return Vehicle::create([
            'code' => $code, 'name' => 'Camión de prueba', 'plate' => 'ABC-123',
            'type_id' => $type->id, 'brand_id' => $brand->id, 'model_id' => $model->id, 'color_id' => $color->id,
            'year' => 2025, 'load_capacity' => 5, 'fuel_capacity_l' => 100,
            'compaction_capacity_tn' => 2, 'occupant_capacity' => $capacity,
        ]);
    }

    public function test_guest_cannot_use_scheduling(): void
    {
        $this->get(route('admin.schedules.index'))->assertRedirect(route('login'));
        $this->postJson(route('admin.schedules.validate'), [])->assertUnauthorized();
    }

    public function test_individual_schedule_requires_validation_then_creates_daily_routes_and_history(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $input = $this->input($group);

        $this->post(route('admin.schedules.store'), $input)->assertSessionHasErrors('availability');
        $validation = $this->postJson(route('admin.schedules.validate'), $input)->assertOk()->json();
        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $validation['token']])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseCount('schedules', 0);
        $this->assertSame(3, Operation::where('personnel_group_id', $group->id)->count());
        $operation = Operation::whereDate('date', '2026-11-02')->firstOrFail();
        $this->assertNull($operation->schedule_id);
        $this->assertSame(2, $operation->crews()->count());
        $this->assertDatabaseHas('schedule_changes', ['operation_id' => $operation->id, 'action' => 'creada']);
        $this->get(route('admin.schedules.index'))->assertSee('Zona Norte');
        $this->get(route('admin.schedules.history', $operation))->assertSee('Creada');
    }

    public function test_reversed_date_range_is_rejected_in_spanish_for_individual_and_mass_scheduling(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $message = 'La fecha de fin debe ser igual o posterior a la fecha de inicio.';

        $this->postJson(route('admin.schedules.validate'), array_merge($this->input($group), [
            'start_date' => '2026-11-06', 'end_date' => '2026-11-02',
        ]))->assertUnprocessable()->assertJsonPath('errors.end_date.0', $message);

        $this->postJson(route('admin.schedules.validate'), [
            'mode' => 'mass', 'start_date' => '2026-11-06', 'end_date' => '2026-11-02',
            'group_ids' => [$group->id],
        ])->assertUnprocessable()->assertJsonPath('errors.end_date.0', $message);

        $this->assertDatabaseCount('operations', 0);
    }

    public function test_changes_or_new_conflicts_after_validation_prevent_saving(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $input = $this->input($group);
        $token = $this->postJson(route('admin.schedules.validate'), $input)->assertOk()->json('token');

        $this->post(route('admin.schedules.store'), array_merge($input, ['end_date' => '2026-11-07', 'validation_token' => $token]))
            ->assertSessionHasErrors('availability');
        $this->postJson(route('admin.schedules.validate'), $input)->assertOk();
        Operation::create([
            'date' => '2026-11-04', 'shift' => $group->shift->name, 'zone' => $group->zone->name,
            'route_name' => 'Ruta ya ocupada', 'vehicle' => 'Otro vehículo',
        ]);
        $token = session('schedule_validation.token');

        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $token])->assertSessionHasErrors('availability');
        $this->assertDatabaseCount('schedules', 0);
        $this->assertDatabaseCount('operations', 1);
    }

    public function test_vacations_contracts_and_existing_route_conflicts_are_reported(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $input = $this->input($group);
        Vacation::factory()->approved()->create([
            'personnel_id' => $group->driver_id,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-04',
        ]);
        Contract::where('personnel_id', $group->assistant1_id)->update(['status' => 0]);
        Operation::create([
            'date' => '2026-11-06', 'shift' => 'Mañana', 'zone' => 'Zona Norte',
            'route_name' => 'Otra ruta', 'vehicle' => 'Camión 9',
        ]);

        $response = $this->postJson(route('admin.schedules.validate'), $input)->assertUnprocessable();
        $messages = implode(' ', $response->json('errors'));
        $this->assertStringContainsString('vacaciones aprobadas', $messages);
        $this->assertStringContainsString('contrato vigente', $messages);
        $this->assertStringContainsString('zona o el vehículo', $messages);
    }

    public function test_mass_scheduling_detects_conflicts_between_groups_and_creates_both_when_clear(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->group();
        $second = $this->group('Grupo Sur', 'Zona Sur', 'Camión 2');
        $mass = ['mode' => 'mass', 'start_date' => '2026-11-02', 'end_date' => '2026-11-06', 'group_ids' => [$first->id, $second->id]];

        $token = $this->postJson(route('admin.schedules.validate'), $mass)->assertOk()->json('token');
        $this->post(route('admin.schedules.bulk'), $mass + ['validation_token' => $token])->assertRedirect(route('admin.schedules.index'));
        $this->assertDatabaseCount('schedules', 0);
        $this->assertDatabaseCount('operations', 6);
    }

    public function test_mass_validation_rejects_shared_staff_and_saving_does_not_bypass_it(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->group();
        $second = $this->group('Grupo Alterno', 'Zona Sur', 'Camión 2');
        $second->update(['driver_id' => $first->driver_id]);
        $mass = ['mode' => 'mass', 'start_date' => '2026-11-02', 'end_date' => '2026-11-06', 'group_ids' => [$first->id, $second->id]];

        $this->postJson(route('admin.schedules.validate'), $mass)
            ->assertUnprocessable()
            ->assertSee('comparten personal');
        $this->post(route('admin.schedules.bulk'), $mass)->assertSessionHasErrors('availability');
        $this->assertDatabaseCount('schedules', 0);
        $this->assertDatabaseCount('operations', 0);
    }

    public function test_active_holidays_are_skipped_and_inactive_holidays_still_generate_a_route(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $holiday = Holiday::factory()->create(['date' => '2026-11-04', 'is_active' => true]);

        $input = $this->input($group);
        $this->postJson(route('admin.schedules.validate'), $input)
            ->assertOk()->assertJsonPath('days', 2)
            ->assertJsonPath('skipped_holidays.0', '2026-11-04');

        $holiday->update(['is_active' => false]);
        $this->postJson(route('admin.schedules.validate'), $input)
            ->assertOk()->assertJsonPath('days', 3);

        $holiday->update(['is_active' => true]);
        $token = $this->postJson(route('admin.schedules.validate'), $input)
            ->assertOk()->json('token');

        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $token])
            ->assertRedirect(route('admin.schedules.index'));
        $this->assertDatabaseMissing('operations', ['date' => '2026-11-04 00:00:00']);
        $this->assertDatabaseCount('operations', 2);
    }

    public function test_validation_reports_when_every_selected_day_is_an_active_holiday(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        Holiday::factory()->create(['date' => '2026-11-04', 'is_active' => true]);
        $input = array_merge($this->input($group), [
            'start_date' => '2026-11-04', 'end_date' => '2026-11-04', 'weekdays' => ['3'],
        ]);

        $response = $this->postJson(route('admin.schedules.validate'), $input)
            ->assertUnprocessable();
        $this->assertStringContainsString('no hay días de trabajo', $response->json('errors.0'));
        $this->assertDatabaseCount('operations', 0);
    }

    public function test_each_generated_day_can_be_edited_closed_or_deleted_independently(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $input = $this->input($group);
        $token = $this->postJson(route('admin.schedules.validate'), $input)->assertOk()->json('token');
        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $token]);
        $operation = Operation::whereDate('date', '2026-11-02')->firstOrFail();
        $other = Operation::whereDate('date', '2026-11-04')->firstOrFail();

        $revised = array_merge($input, ['start_date' => '2026-11-03', 'end_date' => '2026-11-03', 'weekdays' => ['2']]);
        $token = $this->postJson(route('admin.schedules.validate-update', $operation), $revised)->assertOk()->json('token');
        $this->put(route('admin.schedules.update', $operation), $revised + ['validation_token' => $token])->assertRedirect(route('admin.schedules.index'));
        $this->assertSame(3, Operation::where('personnel_group_id', $group->id)->count());
        $this->assertSame('2026-11-03', $operation->fresh()->date->toDateString());
        $this->assertSame('2026-11-04', $other->fresh()->date->toDateString());
        $this->assertDatabaseHas('schedule_changes', ['operation_id' => $operation->id, 'action' => 'modificada']);

        $this->post(route('admin.schedules.finish', $operation))->assertRedirect(route('admin.schedules.index'));
        $this->assertSame(Operation::STATUS_FINISHED, $operation->fresh()->status);
        $this->assertSame(Operation::STATUS_SCHEDULED, $other->fresh()->status);
        $this->delete(route('admin.schedules.destroy', $operation))->assertSessionHas('error');
        $this->delete(route('admin.schedules.destroy', $other))->assertRedirect(route('admin.schedules.index'));
        $this->assertModelMissing($other);
    }

    public function test_group_can_be_registered_for_scheduling(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $driverType = PersonnelType::factory()->create(['name' => PersonnelType::DRIVER_NAME]);
        $assistantType = PersonnelType::factory()->create(['name' => 'Ayudante']);
        $driver = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        $assistant = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);
        $secondAssistant = Personnel::factory()->create(['personnel_type_id' => $assistantType->id]);
        Zone::factory()->create(['name' => 'Zona Centro']);
        Shift::factory()->create(['name' => 'Mañana']);
        $vehicle = $this->registeredVehicle();

        $this->post(route('admin.personnel-groups.store'), [
            'name' => 'Grupo A', 'zone' => 'Zona Centro', 'shift' => 'Mañana',
            'route_name' => 'Ruta no solicitada', 'vehicle' => $vehicle->code,
            'driver_id' => $driver->id, 'assistant_one_id' => $assistant->id,
            'assistant_two_id' => $secondAssistant->id,
            'weekdays' => ['1', '3'], 'is_active' => '0',
        ])->assertRedirect(route('admin.personnel-groups.index'));

        $this->assertDatabaseHas('personnel_groups', ['name' => 'Grupo A', 'route_name' => 'Grupo A', 'is_active' => 1]);
        $this->get(route('admin.personnel-groups.index'))->assertSee('Grupo A');
    }

    public function test_group_template_can_be_edited_and_deleted(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();
        Zone::factory()->create(['name' => 'Zona Nueva']);
        Shift::factory()->create(['name' => 'Tarde']);
        $vehicle = $this->registeredVehicle();
        $secondAssistant = Personnel::factory()->create(['personnel_type_id' => $group->assistant1->personnel_type_id]);
        $payload = [
            'name' => 'Grupo actualizado', 'zone' => 'Zona Nueva', 'shift' => 'Tarde',
            'vehicle' => $vehicle->code, 'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant1_id, 'assistant_two_id' => $secondAssistant->id,
            'weekdays' => ['2', '4'],
        ];

        $this->put(route('admin.personnel-groups.update', $group), $payload)
            ->assertRedirect(route('admin.personnel-groups.index'));
        $this->assertDatabaseHas('personnel_groups', ['id' => $group->id, 'name' => 'Grupo actualizado', 'zone' => 'Zona Nueva']);

        $this->delete(route('admin.personnel-groups.destroy', $group))
            ->assertRedirect(route('admin.personnel-groups.index'));
        $this->assertModelMissing($group);
    }

    public function test_group_template_rejects_overlapping_zone_shift_and_weekdays(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $vehicle = $this->registeredVehicle();
        $secondAssistant = Personnel::factory()->create(['personnel_type_id' => $group->assistant1->personnel_type_id]);

        $this->post(route('admin.personnel-groups.store'), [
            'name' => 'Otro grupo', 'zone' => $group->zone->name, 'shift' => $group->shift->name,
            'vehicle' => $vehicle->code, 'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant1_id, 'assistant_two_id' => $secondAssistant->id,
            'weekdays' => ['1', '4'],
        ])->assertSessionHasErrors('weekdays');

        $this->assertDatabaseCount('personnel_groups', 1);
    }

    public function test_group_rejects_repeated_assistants_with_a_spanish_message(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();

        $this->post(route('admin.personnel-groups.store'), [
            'name' => 'Otro grupo', 'zone' => $group->zone->name, 'shift' => $group->shift->name,
            'vehicle' => $group->vehicle->code, 'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant1_id,
            'assistant_two_id' => $group->assistant1_id,
            'weekdays' => ['2'],
        ])->assertSessionHasErrors([
            'assistant_two_id' => 'El ayudante 2 debe ser diferente del conductor y del ayudante 1.',
        ]);

        $this->assertDatabaseCount('personnel_groups', 1);
    }

    public function test_group_rejects_a_driver_as_an_assistant(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $otherDriver = Personnel::factory()->create(['personnel_type_id' => $group->driver->personnel_type_id]);

        $this->post(route('admin.personnel-groups.store'), [
            'name' => 'Otro grupo', 'zone' => $group->zone->name, 'shift' => $group->shift->name,
            'vehicle' => $group->vehicle->code, 'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant1_id,
            'assistant_two_id' => $otherDriver->id,
            'weekdays' => ['2'],
        ])->assertSessionHasErrors([
            'assistant_two_id' => 'Seleccione un ayudante 2 activo que no sea conductor.',
        ]);
    }

    public function test_group_rejects_an_inactive_assistant(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $inactiveAssistant = Personnel::factory()->create([
            'personnel_type_id' => $group->assistant1->personnel_type_id,
            'status' => Personnel::STATUS_INACTIVE,
        ]);

        $this->post(route('admin.personnel-groups.store'), [
            'name' => 'Otro grupo', 'zone' => $group->zone->name, 'shift' => $group->shift->name,
            'vehicle' => $group->vehicle->code, 'driver_id' => $group->driver_id,
            'assistant_one_id' => $group->assistant1_id,
            'assistant_two_id' => $inactiveAssistant->id,
            'weekdays' => ['2'],
        ])->assertSessionHasErrors([
            'assistant_two_id' => 'Seleccione un ayudante 2 activo.',
        ]);
    }

    public function test_group_and_schedule_selectors_exclude_inactive_people_vehicles_and_zones(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $inactiveAssistant = Personnel::factory()->create([
            'personnel_type_id' => $group->assistant1->personnel_type_id,
            'status' => Personnel::STATUS_INACTIVE,
        ]);
        $inactiveZone = Zone::factory()->create(['name' => 'Zona inactiva', 'status' => Zone::STATUS_INACTIVE]);
        $inactiveVehicle = $this->registeredVehicle(code: 'VEH-INACTIVO');
        $inactiveVehicle->update(['status' => Vehicle::STATUS_INACTIVE]);

        $this->get(route('admin.personnel-groups.index'))
            ->assertViewHas('people', fn ($people) => $people->contains('id', $group->assistant1_id)
                && ! $people->contains('id', $group->driver_id)
                && ! $people->contains('id', $inactiveAssistant->id))
            ->assertViewHas('zones', fn ($zones) => ! $zones->contains('name', $inactiveZone->name))
            ->assertViewHas('vehicles', fn ($vehicles) => ! $vehicles->contains('code', $inactiveVehicle->code));

        $this->get(route('admin.schedules.index'))
            ->assertViewHas('groups', fn ($groups) => $groups->contains('id', $group->id))
            ->assertViewHas('people', fn ($people) => ! $people->contains('id', $group->driver_id)
                && ! $people->contains('id', $inactiveAssistant->id))
            ->assertViewHas('availableZones', fn ($zones) => ! $zones->contains('name', $inactiveZone->name))
            ->assertViewHas('availableVehicles', fn ($vehicles) => ! $vehicles->contains('code', $inactiveVehicle->code));

        $group->driver->update(['status' => Personnel::STATUS_INACTIVE]);
        $this->get(route('admin.schedules.index'))
            ->assertViewHas('groups', fn ($groups) => ! $groups->contains('id', $group->id));
    }

    public function test_schedule_validation_rejects_a_driver_as_an_assistant(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $otherDriver = Personnel::factory()->create(['personnel_type_id' => $group->driver->personnel_type_id]);

        $this->postJson(route('admin.schedules.validate'), array_merge($this->input($group), [
            'assistant_two_id' => $otherDriver->id,
        ]))->assertUnprocessable()->assertSee('ayudante 2 debe estar activo y no ser conductor');
    }

    public function test_schedule_validation_rejects_an_inactive_group(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $group->update(['status' => PersonnelGroup::STATUS_INACTIVE]);

        $this->postJson(route('admin.schedules.validate'), $this->input($group))
            ->assertUnprocessable()->assertJsonValidationErrors('group_id');
    }

    public function test_deleting_a_used_group_archives_the_template_and_preserves_daily_routes(): void
    {
        // Prueba de la pantalla de grupos de la versión anterior. Los grupos de personal usan ahora
        // la pantalla y el esquema de Hugo (Avance 04), cubiertos por PersonnelGroupTest.
        $this->markTestSkipped('Cubierto por PersonnelGroupTest (pantalla de grupos unificada).');

        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $input = $this->input($group);
        $token = $this->postJson(route('admin.schedules.validate'), $input)->assertOk()->json('token');
        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $token])
            ->assertRedirect(route('admin.schedules.index'));

        $this->delete(route('admin.personnel-groups.destroy', $group))
            ->assertRedirect(route('admin.personnel-groups.index'));

        $this->assertModelExists($group);
        $this->assertFalse($group->fresh()->is_active);
        $this->assertSame(3, Operation::where('personnel_group_id', $group->id)->count());
    }

    public function test_schedule_can_override_template_vehicle_zone_and_shift_per_generated_day(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        Zone::factory()->create(['name' => 'Zona Nueva']);
        Shift::factory()->create(['name' => 'Tarde']);
        $vehicle = $this->registeredVehicle();
        $input = array_merge($this->input($group), [
            'zone' => 'Zona Nueva', 'shift' => 'Tarde', 'vehicle' => $vehicle->code,
            'route_name' => 'Ruta modificada',
        ]);

        $token = $this->postJson(route('admin.schedules.validate'), $input)->assertOk()->json('token');
        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $token])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertSame(3, Operation::where('zone', 'Zona Nueva')->where('shift', 'Tarde')
            ->where('vehicle', $vehicle->code)->where('route_name', 'Ruta modificada')->count());
        $group->update(['zone' => 'Otra zona']);
        $this->assertSame(3, Operation::where('zone', 'Zona Nueva')->count());
    }

    public function test_clearing_optional_second_assistant_changes_the_generated_crew(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $secondAssistant = Personnel::factory()->create(['personnel_type_id' => $group->assistant1->personnel_type_id]);
        $group->update(['assistant2_id' => $secondAssistant->id]);
        $input = array_merge($this->input($group), ['assistant_two_id' => null]);

        $token = $this->postJson(route('admin.schedules.validate'), $input)->assertOk()->json('token');
        $this->post(route('admin.schedules.store'), $input + ['validation_token' => $token])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertSame(2, Operation::whereNotNull('personnel_group_id')->firstOrFail()->crews()->count());
    }

    public function test_changed_vehicle_must_have_capacity_for_the_selected_crew(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        $secondAssistant = Personnel::factory()->create(['personnel_type_id' => $group->assistant1->personnel_type_id]);
        Contract::factory()->create([
            'personnel_id' => $secondAssistant->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);
        $group->update(['assistant2_id' => $secondAssistant->id]);
        $vehicle = $this->registeredVehicle(capacity: 2);
        $input = array_merge($this->input($group), [
            'assistant_two_id' => $secondAssistant->id, 'vehicle' => $vehicle->code,
        ]);

        $this->postJson(route('admin.schedules.validate'), $input)
            ->assertUnprocessable()->assertSee('no tiene capacidad');

        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_unregistered_template_vehicle_cannot_generate_daily_routes(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        // Con el esquema unificado el vehículo es una llave foránea: el caso equivalente
        // es que el vehículo de la plantilla haya sido dado de baja.
        $group->vehicle->update(['status' => Vehicle::STATUS_INACTIVE]);

        $response = $this->postJson(route('admin.schedules.validate'), $this->input($group))
            ->assertUnprocessable();

        $this->assertStringContainsString('no está registrado', $response->json('errors.0'));
        $this->assertDatabaseCount('operations', 0);
    }

    public function test_inactive_zone_or_shift_cannot_generate_daily_routes(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();
        Zone::where('name', $group->zone->name)->update(['status' => Zone::STATUS_INACTIVE]);
        Shift::where('name', $group->shift->name)->update(['status' => Shift::STATUS_INACTIVE]);

        $response = $this->postJson(route('admin.schedules.validate'), $this->input($group))
            ->assertUnprocessable();
        $messages = implode(' ', $response->json('errors'));
        $this->assertStringContainsString('la zona', $messages);
        $this->assertStringContainsString('el turno', $messages);
    }

    public function test_individual_schedule_requires_at_least_one_selected_weekday(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->group();

        $this->postJson(route('admin.schedules.validate'), array_merge($this->input($group), ['weekdays' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('weekdays');
    }
}
