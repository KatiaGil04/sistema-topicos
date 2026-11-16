<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vacation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Las rutas del panel exigen sesión iniciada.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_can_list_today_operations_with_attendance_semaphore(): void
    {
        $op = Operation::create([
            'code' => 'OP-2026-TEST',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Principal',
            'vehicle' => 'Camión #01',
            'vehicle_status' => 'disponible',
            'status' => 'PROGRAMADA',
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Mario Rossi',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);

        $response = $this->get(route('admin.operations.index'));

        $response->assertStatus(200);
        $response->assertSee('OP-2026-TEST');
        $response->assertSee('Mario Rossi');
        $response->assertSee('Operación del día e inicio de recorrido');
    }

    public function test_cannot_start_operation_when_conditions_not_met(): void
    {
        // Vehículo en mantenimiento y sin tripulación
        $op = Operation::create([
            'code' => 'OP-NO-START',
            'date' => today(),
            'shift' => 'Tarde',
            'zone' => 'Zona Sur',
            'route_name' => 'Ruta Secundaria',
            'vehicle' => 'Camión Averiado',
            'vehicle_status' => 'en_mantenimiento',
            'status' => 'PROGRAMADA',
        ]);

        $response = $this->post(route('admin.operations.start', $op));

        $response->assertRedirect(route('admin.operations.index'));
        $response->assertSessionHas('start_errors');
        $this->assertEquals('PROGRAMADA', $op->fresh()->status);
    }

    public function test_can_start_operation_when_requirements_are_valid(): void
    {
        $op = Operation::create([
            'code' => 'OP-READY',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Centro',
            'route_name' => 'Ruta Centro',
            'vehicle' => 'Camión Operativo',
            'vehicle_status' => 'disponible',
            'status' => 'PROGRAMADA',
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Conductor Verificado',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Ayudante Verificado',
            'role' => 'Ayudante 1',
            'attendance_status' => 'asistio',
        ]);

        $response = $this->post(route('admin.operations.start', $op));

        $response->assertRedirect(route('admin.operations.tracking', $op));
        $this->assertEquals('EN_RECORRIDO', $op->fresh()->status);
        $this->assertNotNull($op->fresh()->real_start_time);
    }

    public function test_can_track_operation_in_progress_and_update_compacted_counter(): void
    {
        $op = Operation::create([
            'code' => 'OP-TRACK',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'Camión #04',
            'status' => 'EN_RECORRIDO',
            'real_start_time' => now()->subHour(),
            'compacted_count' => 5,
        ]);

        $response = $this->get(route('admin.operations.tracking', $op));
        $response->assertStatus(200);
        $response->assertSee('Recorrido en Curso');
        $response->assertSee('Contador de Compactadas');

        // Incrementar compactadas
        $ajaxResponse = $this->postJson(route('admin.operations.compacted', $op), ['delta' => 1]);
        $ajaxResponse->assertOk();
        $ajaxResponse->assertJson(['success' => true, 'compacted_count' => 6]);
        $this->assertEquals(6, $op->fresh()->compacted_count);
    }

    public function test_can_send_gps_coordinates_during_tracking(): void
    {
        $op = Operation::create([
            'code' => 'OP-GPS',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Este',
            'route_name' => 'Ruta Este',
            'vehicle' => 'Camión #05',
            'status' => 'EN_RECORRIDO',
        ]);

        $response = $this->postJson(route('admin.operations.gps', $op), [
            'latitude' => -6.762200,
            'longitude' => -79.841500,
            'speed' => 20.5,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('operation_gps_points', [
            'operation_id' => $op->id,
            'latitude' => -6.762200,
        ]);
    }

    public function test_can_substitute_crew_member(): void
    {
        $op = Operation::create([
            'code' => 'OP-SUB',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona 1',
            'route_name' => 'Ruta 1',
            'vehicle' => 'Camión #01',
            'status' => 'PROGRAMADA',
        ]);

        $outgoing = OperationCrew::create([
            'operation_id' => $op->id,
            'person_name' => 'Pedro Saliente',
            'role' => 'Ayudante 1',
            'attendance_status' => 'falto',
            'is_active' => true,
        ]);

        $response = $this->post(route('admin.operations.substitute', $op), [
            'type' => 'personal',
            'outgoing_resource' => 'Pedro Saliente',
            'incoming_resource' => 'Juan Entrante (Retén)',
            'reason' => 'Ausencia no reportada',
            'authorized_by' => 'Hugo Delgado',
        ]);

        $response->assertSessionHas('success');
        $this->assertFalse($outgoing->fresh()->is_active);
        $this->assertDatabaseHas('operation_crews', [
            'operation_id' => $op->id,
            'person_name' => 'Juan Entrante (Retén)',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('operation_substitutions', [
            'operation_id' => $op->id,
            'type' => 'personal',
            'outgoing_resource' => 'Pedro Saliente',
            'incoming_resource' => 'Juan Entrante (Retén)',
        ]);
    }

    public function test_can_finish_operation(): void
    {
        $op = Operation::create([
            'code' => 'OP-FINISH',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona 1',
            'route_name' => 'Ruta 1',
            'vehicle' => 'Camión #01',
            'status' => 'EN_RECORRIDO',
            'real_start_time' => now()->subHours(4),
        ]);

        $response = $this->post(route('admin.operations.finish', $op));

        $response->assertRedirect(route('admin.operations.show', $op));
        $this->assertEquals('FINALIZADA', $op->fresh()->status);
        $this->assertNotNull($op->fresh()->real_end_time);
    }

    public function test_can_view_real_time_monitoring_and_poll_gps(): void
    {
        $op = Operation::create([
            'code' => 'OP-LIVE',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta 1',
            'vehicle' => 'Camión #08',
            'status' => 'EN_RECORRIDO',
        ]);

        $responseView = $this->get(route('admin.operations.monitoring'));
        $responseView->assertStatus(200);
        $responseView->assertSee('Monitoreo en Tiempo Real');

        $responsePoll = $this->getJson(route('admin.operations.gps-polling'));
        $responsePoll->assertOk();
        $responsePoll->assertJsonStructure([
            'timestamp',
            'operations' => [
                '*' => ['id', 'code', 'zone', 'vehicle', 'lat', 'lng'],
            ],
        ]);
    }

    private function operationWithStatus(string $status): Operation
    {
        return Operation::create([
            'code' => 'OP-'.$status,
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona 1',
            'route_name' => 'Ruta 1',
            'vehicle' => 'Camión #01',
            'status' => $status,
            'compacted_count' => 3,
        ]);
    }

    public function test_cannot_finish_an_operation_that_never_started(): void
    {
        $op = $this->operationWithStatus(Operation::STATUS_SCHEDULED);

        $this->post(route('admin.operations.finish', $op))
            ->assertRedirect(route('admin.operations.show', $op))
            ->assertSessionHas('error');

        $this->assertSame(Operation::STATUS_SCHEDULED, $op->fresh()->status);
        $this->assertNull($op->fresh()->real_end_time);
    }

    public function test_a_finished_operation_rejects_gps_and_compacted_updates(): void
    {
        $op = $this->operationWithStatus(Operation::STATUS_FINISHED);

        $this->postJson(route('admin.operations.gps', $op), ['latitude' => -6.76, 'longitude' => -79.84])
            ->assertUnprocessable()->assertJsonPath('success', false);
        $this->postJson(route('admin.operations.compacted', $op), ['delta' => 1])
            ->assertUnprocessable()->assertJsonPath('success', false);

        $this->assertDatabaseCount('operation_gps_points', 0);
        $this->assertSame(3, $op->fresh()->compacted_count);
    }

    public function test_tracking_screen_is_only_available_while_the_route_is_in_progress(): void
    {
        $op = $this->operationWithStatus(Operation::STATUS_FINISHED);

        $this->get(route('admin.operations.tracking', $op))
            ->assertRedirect(route('admin.operations.show', $op));
    }

    public function test_cannot_register_substitutions_on_a_finished_operation(): void
    {
        $op = $this->operationWithStatus(Operation::STATUS_FINISHED);

        $this->post(route('admin.operations.substitute', $op), [
            'type' => 'vehiculo',
            'outgoing_resource' => 'Camión #01',
            'incoming_resource' => 'Camión #02',
            'reason' => 'Avería',
        ])->assertSessionHas('error');

        $this->assertSame('Camión #01', $op->fresh()->vehicle);
        $this->assertDatabaseCount('operation_substitutions', 0);
    }

    public function test_syncs_crew_attendance_from_attendance_module_and_blocks_start_when_on_vacation(): void
    {
        $type = PersonnelType::firstOrCreate(['name' => 'Conductor'], ['status' => 1]);
        $shift = Shift::firstOrCreate(
            ['name' => 'Mañana'],
            ['code' => 'TUR-M', 'start_time' => '06:00', 'end_time' => '14:00', 'status' => 1]
        );

        $driver = Personnel::create([
            'dni' => '44556677',
            'personnel_type_id' => $type->id,
            'first_name' => 'Roberto',
            'last_name' => 'Gómez',
            'birth_date' => '1988-05-10',
            'phone' => '999888777',
            'email' => 'roberto@example.com',
            'password' => 'secret123',
            'address' => 'Av. Principal 100',
            'status' => Personnel::STATUS_ACTIVE,
        ]);

        $helper = Personnel::create([
            'dni' => '77665544',
            'personnel_type_id' => $type->id,
            'first_name' => 'Luis',
            'last_name' => 'Paredes',
            'birth_date' => '1992-03-15',
            'phone' => '999888666',
            'email' => 'luis@example.com',
            'password' => 'secret123',
            'address' => 'Av. Secundaria 200',
            'status' => Personnel::STATUS_ACTIVE,
        ]);

        Attendance::create([
            'personnel_id' => $driver->id,
            'shift_id' => $shift->id,
            'date' => today(),
            'time' => '05:50:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        Attendance::create([
            'personnel_id' => $helper->id,
            'shift_id' => $shift->id,
            'date' => today(),
            'time' => '05:52:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $op = Operation::create([
            'code' => 'OP-SYNC-VAC',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'Camión #01',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $crewDriver = OperationCrew::create([
            'operation_id' => $op->id,
            'personnel_id' => $driver->id,
            'person_name' => 'Roberto Gómez',
            'dni' => '44556677',
            'role' => 'Conductor',
            'attendance_status' => 'pendiente',
        ]);

        $crewHelper = OperationCrew::create([
            'operation_id' => $op->id,
            'personnel_id' => $helper->id,
            'person_name' => 'Luis Paredes',
            'dni' => '77665544',
            'role' => 'Ayudante 1',
            'attendance_status' => 'pendiente',
        ]);

        $this->get(route('admin.operations.index'))->assertOk();

        $this->assertSame('asistio', $crewDriver->fresh()->attendance_status);
        $this->assertSame('asistio', $crewHelper->fresh()->attendance_status);

        Vacation::create([
            'personnel_id' => $helper->id,
            'days_requested' => 5,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDays(3),
            'status' => Vacation::STATUS_APPROVED,
        ]);

        $this->post(route('admin.operations.start', $op))
            ->assertRedirect(route('admin.operations.index'))
            ->assertSessionHas('start_errors');

        $this->assertSame(Operation::STATUS_SCHEDULED, $op->fresh()->status);
    }

    public function test_substituting_damaged_vehicle_sets_operation_vehicle_status_to_available(): void
    {
        $op = Operation::create([
            'code' => 'OP-VEH-SUB',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Sur',
            'route_name' => 'Ruta Sur',
            'vehicle' => 'Camión #02 (Averiado)',
            'vehicle_status' => 'en_mantenimiento',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $this->post(route('admin.operations.substitute', $op), [
            'type' => 'vehiculo',
            'outgoing_resource' => 'Camión #02 (Averiado)',
            'incoming_resource' => 'Camión Retén #09',
            'reason' => 'Falla en sistema hidráulico',
            'authorized_by' => 'Hugo Delgado',
        ])->assertSessionHas('success');

        $this->assertSame('Camión Retén #09', $op->fresh()->vehicle);
        $this->assertSame('disponible', $op->fresh()->vehicle_status);
    }
}
