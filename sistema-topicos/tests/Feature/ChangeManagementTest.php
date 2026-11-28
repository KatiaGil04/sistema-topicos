<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ChangeReason;
use App\Models\Contract;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationSubstitution;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_can_manage_change_reasons_and_cannot_delete_reason_in_use(): void
    {
        $this->post(route('admin.change-reasons.store'), [
            'name' => 'Reprogramación por Obras',
            'description' => 'Cierre temporal de vías por obras municipales',
        ])->assertRedirect(route('admin.change-reasons.index'))
            ->assertSessionHas('success');

        $reason = ChangeReason::firstOrFail();
        $this->assertSame('REPROGRAMACIÓN POR OBRAS', $reason->name);

        $this->get(route('admin.change-reasons.index'))->assertOk();
        $this->getJson(route('admin.change-reasons.index'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'REPROGRAMACIÓN POR OBRAS');

        $this->put(route('admin.change-reasons.update', $reason), [
            'name' => 'Reprogramación Vial',
            'description' => 'Descripción actualizada',
        ])->assertRedirect(route('admin.change-reasons.index'));

        $this->assertSame('REPROGRAMACIÓN VIAL', $reason->fresh()->name);

        // Si el motivo se usa en algún cambio, no debe eliminarse (Fila 42)
        $op = Operation::create([
            'code' => 'OP-2026-REASON',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'VEH-001',
            'status' => Operation::STATUS_RESCHEDULED,
        ]);

        $sub = OperationSubstitution::create([
            'operation_id' => $op->id,
            'change_reason_id' => $reason->id,
            'type' => 'turno',
            'outgoing_resource' => 'Mañana',
            'incoming_resource' => 'Tarde',
            'reason' => $reason->name,
            'substituted_at' => now(),
        ]);

        $this->delete(route('admin.change-reasons.destroy', $reason))
            ->assertRedirect(route('admin.change-reasons.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('change_reasons', ['id' => $reason->id]);

        // Al eliminar el cambio, ya permite eliminar el motivo
        $sub->delete();

        $this->delete(route('admin.change-reasons.destroy', $reason))
            ->assertRedirect(route('admin.change-reasons.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('change_reasons', 0);
    }

    public function test_can_apply_massive_shift_change_and_inspect_change_details(): void
    {
        $shiftMorning = Shift::create([
            'code' => 'TUR-M',
            'name' => 'Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'status' => 1,
        ]);

        $shiftAfternoon = Shift::create([
            'code' => 'TUR-T',
            'name' => 'Tarde',
            'start_time' => '14:00:00',
            'end_time' => '22:00:00',
            'status' => 1,
        ]);

        $reason = ChangeReason::create([
            'name' => 'REPROGRAMACIÓN',
            'description' => 'Ajuste operativo',
            'status' => 'active',
        ]);

        $op = Operation::create([
            'code' => 'OP-2026-MC1',
            'date' => today(),
            'shift_id' => $shiftMorning->id,
            'shift' => 'Mañana (06:00:00 - 14:00:00)',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'VEH-001 - CLO-001',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $this->post(route('admin.schedule-changes.store-massive'), [
            'start_date' => today()->format('Y-m-d'),
            'end_date' => today()->addDays(2)->format('Y-m-d'),
            'type' => 'turno',
            'old_resource_id' => $shiftMorning->id,
            'new_resource_id' => $shiftAfternoon->id,
            'change_reason_id' => $reason->id,
            'additional_description' => 'Obras en la municipalidad',
            'full_description' => 'REPROGRAMACIÓN - Obras en la municipalidad',
        ])->assertRedirect(route('admin.schedule-changes.index'))
            ->assertSessionHas('success');

        $this->assertSame(Operation::STATUS_RESCHEDULED, $op->fresh()->status);
        $this->assertSame($shiftAfternoon->id, $op->fresh()->shift_id);

        $change = OperationSubstitution::where('operation_id', $op->id)->firstOrFail();

        $this->get(route('admin.schedule-changes.index'))
            ->assertOk()
            ->assertSee('Cambios de Programaciones')
            ->assertSee('Mañana (06:00:00 - 14:00:00)');

        $this->getJson(route('admin.schedule-changes.show', $change))
            ->assertOk()
            ->assertJsonPath('id', $change->id)
            ->assertJsonPath('type_label', 'Turno')
            ->assertJsonCount(3, 'previous_values')
            ->assertJsonCount(3, 'new_values');
    }

    public function test_can_view_schedule_dashboard_and_replace_missing_personnel(): void
    {
        $helperType = PersonnelType::firstOrCreate(['name' => 'Ayudante'], ['status' => 1]);
        $driverType = PersonnelType::firstOrCreate(['name' => 'Conductor'], ['status' => 1]);

        $driver = Personnel::create([
            'dni' => '11223344',
            'personnel_type_id' => $driverType->id,
            'first_name' => 'Carlos',
            'last_name' => 'Guerrero',
            'birth_date' => '1988-01-10',
            'phone' => '999111222',
            'email' => 'carlos.g@example.com',
            'password' => 'secret123',
            'address' => 'Av. Norte 100',
            'status' => Personnel::STATUS_ACTIVE,
        ]);

        $missingHelper = Personnel::create([
            'dni' => '22334455',
            'personnel_type_id' => $helperType->id,
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
            'birth_date' => '1991-04-12',
            'phone' => '999222333',
            'email' => 'juan.p@example.com',
            'password' => 'secret123',
            'address' => 'Av. Sur 200',
            'status' => Personnel::STATUS_ACTIVE,
        ]);

        $replacementHelper = Personnel::create([
            'dni' => '33445566',
            'personnel_type_id' => $helperType->id,
            'first_name' => 'Álvaro',
            'last_name' => 'Ramírez',
            'birth_date' => '1993-07-20',
            'phone' => '999333444',
            'email' => 'alvaro.r@example.com',
            'password' => 'secret123',
            'address' => 'Av. Este 300',
            'status' => Personnel::STATUS_ACTIVE,
        ]);

        $reason = ChangeReason::create([
            'name' => 'FALTA DE PERSONAL',
            'description' => 'Inasistencia en el turno',
            'status' => 'active',
        ]);

        $op = Operation::create([
            'code' => 'OP-2026-DASH',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Sur',
            'route_name' => 'Ruta Sur',
            'vehicle' => 'CLO-007 - Vehículo 04',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        OperationCrew::create([
            'operation_id' => $op->id,
            'personnel_id' => $driver->id,
            'person_name' => 'Carlos Guerrero',
            'dni' => $driver->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        $crewMissing = OperationCrew::create([
            'operation_id' => $op->id,
            'personnel_id' => $missingHelper->id,
            'person_name' => 'Juan Pérez',
            'dni' => $missingHelper->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'falto',
            'is_active' => true,
        ]);

        $this->get(route('admin.schedules.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard General')
            ->assertSee('Zona: Zona Sur')
            ->assertSee('Incompleta');

        $this->getJson(route('admin.schedules.dashboard-editor', $op))
            ->assertOk()
            ->assertJsonPath('operation.code', 'OP-2026-DASH')
            ->assertJsonCount(2, 'crews');

        $this->post(route('admin.schedules.dashboard-update', $op), [
            'replacements' => [
                $crewMissing->id => $replacementHelper->id,
            ],
            'change_reason_id' => $reason->id,
            'reason_detail' => 'Cobertura de personal faltante',
        ])->assertRedirect(route('admin.schedules.dashboard', ['date' => today()->format('Y-m-d')]))
            ->assertSessionHas('success');

        $this->assertSame(Operation::STATUS_RESCHEDULED, $op->fresh()->status);
        $this->assertFalse($crewMissing->fresh()->is_active);
        $this->assertDatabaseHas('operation_crews', [
            'operation_id' => $op->id,
            'personnel_id' => $replacementHelper->id,
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('operation_substitutions', [
            'operation_id' => $op->id,
            'change_reason_id' => $reason->id,
            'type' => 'ocupante',
        ]);
    }

    public function test_attendance_change_immediately_reflects_in_dashboard_and_operations(): void
    {
        $shift = Shift::create([
            'name' => 'Turno Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'is_active' => true,
        ]);

        $driver = Personnel::factory()->create([
            'first_name' => 'Pedro',
            'last_name' => 'Castillo',
            'dni' => '70000011',
            'status' => 1,
        ]);
        Contract::factory()->create(['personnel_id' => $driver->id]);

        $attendance = Attendance::create([
            'personnel_id' => $driver->id,
            'shift_id' => $shift->id,
            'date' => today()->format('Y-m-d'),
            'time' => '06:05:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $op = Operation::create([
            'code' => 'OP-2026-ATT',
            'date' => today()->format('Y-m-d'),
            'shift' => 'Turno Mañana',
            'shift_id' => $shift->id,
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'VEH-001',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $crew = OperationCrew::create([
            'operation_id' => $op->id,
            'personnel_id' => $driver->id,
            'person_name' => 'Pedro Castillo',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // Editar la asistencia existente a Ausente (0)
        $this->put(route('admin.attendances.update', $attendance), [
            'personnel_id' => $driver->id,
            'shift_id' => $shift->id,
            'date' => today()->format('Y-m-d'),
            'time' => '06:10',
            'status' => Attendance::STATUS_ABSENT,
            'notes' => 'Reportó inasistencia',
        ])->assertRedirect(route('admin.attendances.index'));

        $this->assertSame('falto', $crew->fresh()->attendance_status);

        // El dashboard refleja inmediatamente que la programación está Incompleta / Faltante
        $this->get(route('admin.schedules.dashboard', ['date' => today()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Incompleta')
            ->assertSee('Faltante');
    }

    public function test_worker_in_morning_and_night_shifts_must_mark_attendance_in_both_shifts(): void
    {
        $shiftMorning = Shift::create([
            'name' => 'Turno Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'is_active' => true,
        ]);

        $shiftNight = Shift::create([
            'name' => 'Turno Noche',
            'start_time' => '22:00:00',
            'end_time' => '06:00:00',
            'is_active' => true,
        ]);

        $worker = Personnel::factory()->create([
            'first_name' => 'Roberto',
            'last_name' => 'DobleTurno',
            'dni' => '70000022',
            'status' => 1,
        ]);

        Contract::factory()->create(['personnel_id' => $worker->id]);

        $opMorning = Operation::create([
            'code' => 'OP-2026-MORN',
            'date' => today()->format('Y-m-d'),
            'shift' => 'Turno Mañana',
            'shift_id' => $shiftMorning->id,
            'zone' => 'Zona Mañana',
            'route_name' => 'Ruta Mañana',
            'vehicle' => 'VEH-001',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $crewMorning = OperationCrew::create([
            'operation_id' => $opMorning->id,
            'personnel_id' => $worker->id,
            'person_name' => 'Roberto DobleTurno',
            'role' => 'Conductor',
            'attendance_status' => 'falto',
            'is_active' => true,
        ]);

        $opNight = Operation::create([
            'code' => 'OP-2026-NGHT',
            'date' => today()->format('Y-m-d'),
            'shift' => 'Turno Noche',
            'shift_id' => $shiftNight->id,
            'zone' => 'Zona Noche',
            'route_name' => 'Ruta Noche',
            'vehicle' => 'VEH-002',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        $crewNight = OperationCrew::create([
            'operation_id' => $opNight->id,
            'personnel_id' => $worker->id,
            'person_name' => 'Roberto DobleTurno',
            'role' => 'Conductor',
            'attendance_status' => 'falto',
            'is_active' => true,
        ]);

        // 1. El trabajador marca su asistencia únicamente en la mañana
        $this->postJson(route('admin.attendances.store'), [
            'personnel_id' => $worker->id,
            'shift_id' => $shiftMorning->id,
            'date' => today()->format('Y-m-d'),
            'time' => '06:00',
            'status' => Attendance::STATUS_PRESENT,
        ])->assertOk()
            ->assertJsonPath('success', true);

        // En el turno mañana figura como asistió, pero en el turno noche sigue como faltó
        $this->assertSame('asistio', $crewMorning->fresh()->attendance_status);
        $this->assertSame('falto', $crewNight->fresh()->attendance_status);

        // 2. Más tarde vuelve a marcar su asistencia en el turno noche
        $this->postJson(route('admin.attendances.store'), [
            'personnel_id' => $worker->id,
            'shift_id' => $shiftNight->id,
            'date' => today()->format('Y-m-d'),
            'time' => '22:02',
            'status' => Attendance::STATUS_PRESENT,
        ])->assertOk()
            ->assertJsonPath('success', true);

        // Ahora sí figura como asistió en ambos turnos
        $this->assertSame('asistio', $crewMorning->fresh()->attendance_status);
        $this->assertSame('asistio', $crewNight->fresh()->attendance_status);
    }

    public function test_schedule_changes_track_and_display_before_and_after_dates(): void
    {
        $reason = ChangeReason::create([
            'name' => 'Reprogramación de Fecha',
            'description' => 'Cambio de fecha programada',
            'status' => 'active',
        ]);

        $shift = Shift::create([
            'name' => 'Turno Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'is_active' => true,
        ]);

        $originalDate = today()->format('Y-m-d');
        $newDate = today()->addDays(2)->format('Y-m-d');

        $op = Operation::create([
            'code' => 'OP-2026-DATE',
            'date' => $originalDate,
            'shift' => 'Turno Mañana',
            'shift_id' => $shift->id,
            'zone' => 'Zona Este',
            'route_name' => 'Ruta Este',
            'vehicle' => 'VEH-003',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
        ]);

        // Reprogramar fecha desde el Dashboard
        $this->post(route('admin.schedules.dashboard-update', $op), [
            'new_date' => $newDate,
            'change_reason_id' => $reason->id,
            'reason_detail' => 'Se movió la programación dos días después',
        ])->assertRedirect(route('admin.schedules.dashboard', ['date' => $newDate]))
            ->assertSessionHas('success');

        $this->assertSame($newDate, $op->fresh()->date->format('Y-m-d'));

        $substitution = OperationSubstitution::where('operation_id', $op->id)
            ->where('type', 'fecha')
            ->firstOrFail();

        $this->assertSame($originalDate, $substitution->previous_date->format('Y-m-d'));
        $this->assertSame($newDate, $substitution->new_date->format('Y-m-d'));

        // Verificar que la vista y el endpoint de detalle muestran la fecha anterior y la nueva fecha
        $this->get(route('admin.schedule-changes.index'))
            ->assertOk()
            ->assertSee($substitution->previousDateFormatted())
            ->assertSee($substitution->newDateFormatted());

        $this->getJson(route('admin.schedule-changes.show', $substitution))
            ->assertOk()
            ->assertJsonPath('previous_date', $substitution->previousDateFormatted())
            ->assertJsonPath('new_date', $substitution->newDateFormatted());
    }
}
