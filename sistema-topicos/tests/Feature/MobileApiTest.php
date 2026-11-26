<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Contract;
use App\Models\DriverProfile;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationGpsPoint;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private Personnel $driver;

    private Personnel $helperOne;

    private Personnel $helperTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $driverType = PersonnelType::factory()->create(['name' => PersonnelType::DRIVER_NAME]);
        $helperType = PersonnelType::factory()->create(['name' => 'Ayudante']);

        $this->driver = Personnel::factory()->create([
            'personnel_type_id' => $driverType->id,
            'first_name' => 'Juan', 'last_name' => 'Pérez',
            'dni' => '12345678', 'email' => 'conductor@rsu.pe', 'password' => 'secreto123',
        ]);
        $this->helperOne = Personnel::factory()->create(['personnel_type_id' => $helperType->id, 'first_name' => 'Carlos', 'last_name' => 'López']);
        $this->helperTwo = Personnel::factory()->create(['personnel_type_id' => $helperType->id, 'first_name' => 'Luis', 'last_name' => 'García']);
    }

    private function token(): string
    {
        return $this->postJson('/api/mobile/login', [
            'email' => 'conductor@rsu.pe', 'password' => 'secreto123', 'device_name' => 'test',
        ])->assertOk()->json('token');
    }

    private function auth(): array
    {
        return ['Authorization' => 'Bearer '.$this->token()];
    }

    private function operation(array $attributes = [], string $helperTwoStatus = 'asistio'): Operation
    {
        $shift = Shift::factory()->create();
        $zone = Zone::factory()->create(['name' => 'Zona Norte']);

        $op = Operation::create(array_merge([
            'date' => today(),
            'shift' => $shift->name, 'shift_id' => $shift->id,
            'zone' => $zone->name, 'zone_id' => $zone->id,
            'route_name' => 'Ruta Norte',
            'vehicle' => 'Camión 01',
            'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
            'driver_id' => $this->driver->id,
            'assistant_one_id' => $this->helperOne->id,
            'assistant_two_id' => $this->helperTwo->id,
        ], $attributes));

        foreach ([
            [$this->driver, 'Conductor', 'asistio'],
            [$this->helperOne, 'Ayudante', 'asistio'],
            [$this->helperTwo, 'Ayudante', $helperTwoStatus],
        ] as [$person, $role, $status]) {
            OperationCrew::create([
                'operation_id' => $op->id, 'personnel_id' => $person->id,
                'person_name' => $person->first_name.' '.$person->last_name, 'dni' => $person->dni,
                'role' => $role, 'attendance_status' => $status,
            ]);
        }

        return $op;
    }

    public function test_driver_logs_in_with_personnel_credentials(): void
    {
        $this->postJson('/api/mobile/login', ['email' => 'conductor@rsu.pe', 'password' => 'secreto123'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Juan Pérez')
            ->assertJsonPath('user.dni', '12345678')
            ->assertJsonStructure(['token']);
    }

    public function test_login_rejects_wrong_password_non_drivers_and_inactive_personnel(): void
    {
        $this->postJson('/api/mobile/login', ['email' => 'conductor@rsu.pe', 'password' => 'mala'])
            ->assertStatus(422)->assertJsonPath('message', 'Usuario o contraseña incorrectos.');

        $this->helperOne->update(['email' => 'ayudante@rsu.pe', 'password' => 'clave123']);
        $this->postJson('/api/mobile/login', ['email' => 'ayudante@rsu.pe', 'password' => 'clave123'])
            ->assertStatus(422)->assertJsonPath('message', 'Solo el personal con función Conductor puede usar esta aplicación (tu función: Ayudante).');

        $this->driver->update(['status' => Personnel::STATUS_INACTIVE]);
        $this->postJson('/api/mobile/login', ['email' => 'conductor@rsu.pe', 'password' => 'secreto123'])
            ->assertStatus(422);
    }

    public function test_panel_user_can_log_in_when_dni_matches_a_driver(): void
    {
        User::factory()->create(['email' => 'rosa.panel@rsu.pe', 'password' => 'panel123', 'dni' => '12345678']);

        $this->postJson('/api/mobile/login', ['email' => 'rosa.panel@rsu.pe', 'password' => 'panel123'])
            ->assertOk()
            ->assertJsonPath('user.id', $this->driver->id)
            ->assertJsonPath('user.name', 'Juan Pérez');
    }

    public function test_panel_user_without_driver_record_gets_a_clear_message(): void
    {
        User::factory()->create(['email' => 'operador@rsu.pe', 'password' => 'panel123', 'dni' => '87654321']);
        User::factory()->create(['email' => 'ayudante.panel@rsu.pe', 'password' => 'panel123', 'dni' => $this->helperOne->dni]);

        $this->postJson('/api/mobile/login', ['email' => 'operador@rsu.pe', 'password' => 'panel123'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tu usuario del panel (DNI 87654321) no está registrado en Gestión de personal. Regístralo allí como Conductor con el mismo DNI.');

        $this->postJson('/api/mobile/login', ['email' => 'ayudante.panel@rsu.pe', 'password' => 'panel123'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Solo el personal con función Conductor puede usar esta aplicación (tu función: Ayudante).');
    }

    public function test_endpoints_require_token(): void
    {
        $this->getJson('/api/mobile/schedules')->assertUnauthorized();
    }

    public function test_lists_only_own_current_and_upcoming_schedules(): void
    {
        $today = $this->operation();
        $this->operation(['date' => today()->addDays(2)]);
        $this->operation(['date' => today()->subDay()]);
        $this->operation(['date' => today()->addDay(), 'driver_id' => $this->helperOne->id]);
        OperationCrew::where('operation_id', Operation::latest('id')->value('id'))->where('role', 'Conductor')->update(['personnel_id' => $this->helperOne->id]);

        $response = $this->getJson('/api/mobile/schedules', $this->auth())->assertOk();

        $response->assertJsonCount(2);
        $response->assertJsonPath('0.id', $today->id);
        $response->assertJsonPath('0.zone.name', 'Zona Norte');
        $response->assertJsonPath('0.shift.start_time', '06:00');
        $response->assertJsonPath('0.helpers.0.name', 'Carlos López');
    }

    public function test_today_shows_attendance_and_enables_start_when_everyone_is_present(): void
    {
        $op = $this->operation();

        $this->getJson('/api/mobile/schedules/today', $this->auth())
            ->assertOk()
            ->assertJsonPath('schedule.id', $op->id)
            ->assertJsonPath('all_present', true)
            ->assertJsonPath('blocking_reasons', [])
            ->assertJsonPath('attendance.0.is_me', true)
            ->assertJsonPath('attendance.0.name', 'Conductor (Tú)')
            ->assertJsonCount(3, 'attendance');
    }

    public function test_real_absence_mark_blocks_starting_the_route(): void
    {
        $op = $this->operation();
        Attendance::create([
            'personnel_id' => $this->helperTwo->id, 'shift_id' => $op->shift_id,
            'date' => today(), 'time' => '06:00:00', 'type' => Attendance::TYPE_ENTRY, 'status' => Attendance::STATUS_ABSENT,
        ]);
        $headers = $this->auth();

        $this->getJson('/api/mobile/schedules/today', $headers)
            ->assertOk()
            ->assertJsonPath('all_present', false)
            ->assertJsonPath('attendance.2.status', 'absent');

        $this->postJson('/api/mobile/routes', ['schedule_id' => $op->id], $headers)->assertStatus(422);
        $this->assertSame(Operation::STATUS_SCHEDULED, $op->fresh()->status);
    }

    public function test_full_route_flow_start_gps_finish_history_detail(): void
    {
        $op = $this->operation();
        $headers = $this->auth();

        $this->postJson('/api/mobile/routes', ['schedule_id' => $op->id], $headers)
            ->assertCreated()
            ->assertJsonPath('route.status', 'in_progress');
        $this->assertSame(Operation::STATUS_IN_PROGRESS, $op->fresh()->status);
        $this->assertNotNull($op->fresh()->real_start_time);

        $this->postJson('/api/mobile/routes', ['schedule_id' => $op->id], $headers)->assertOk()->assertJsonPath('route.id', $op->id);

        $this->postJson("/api/mobile/routes/{$op->id}/points", ['points' => [
            ['latitude' => -6.7714, 'longitude' => -79.8409, 'speed' => 3.2, 'recorded_at' => '2026-11-07T11:00:00Z'],
            ['latitude' => -6.7720, 'longitude' => -79.8400, 'speed' => null, 'recorded_at' => '2026-11-07T11:00:05Z'],
        ]], $headers)->assertOk()->assertJsonPath('saved', 2);

        $this->assertSame(2, OperationGpsPoint::where('operation_id', $op->id)->count());
        $this->assertSame('06:00:00', OperationGpsPoint::where('operation_id', $op->id)->orderBy('recorded_at')->first()->recorded_at->format('H:i:s'));

        $this->postJson("/api/mobile/routes/{$op->id}/finish", ['observation' => ''], $headers)->assertStatus(422);
        $this->postJson("/api/mobile/routes/{$op->id}/finish", ['observation' => 'Sin incidencias.'], $headers)
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('observation', 'Sin incidencias.');

        $this->assertSame(Operation::STATUS_FINISHED, $op->fresh()->status);
        $this->assertNotNull($op->fresh()->real_end_time);

        $this->postJson("/api/mobile/routes/{$op->id}/points", ['points' => [['latitude' => 1, 'longitude' => 1]]], $headers)->assertStatus(422);

        $this->getJson('/api/mobile/routes', $headers)->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $op->id);
        $this->getJson("/api/mobile/routes/{$op->id}", $headers)
            ->assertOk()
            ->assertJsonCount(2, 'points')
            ->assertJsonPath('points.0.latitude', -6.7714);
    }

    public function test_cannot_start_a_schedule_of_another_day(): void
    {
        $op = $this->operation(['date' => today()->addDay()]);

        $this->postJson('/api/mobile/routes', ['schedule_id' => $op->id], $this->auth())
            ->assertStatus(422)
            ->assertJsonPath('message', 'Solo puedes iniciar el recorrido el día programado.');
    }

    public function test_driver_marks_own_attendance_from_the_app(): void
    {
        $op = $this->operation();
        OperationCrew::where('operation_id', $op->id)->where('personnel_id', $this->driver->id)->update(['attendance_status' => 'pendiente']);
        $headers = $this->auth();

        $this->getJson('/api/mobile/schedules/today', $headers)
            ->assertOk()
            ->assertJsonPath('attendance.0.status', 'pending')
            ->assertJsonPath('attendance.1.full_name', 'Carlos López')
            ->assertJsonPath('can_mark_attendance', true);

        $this->postJson("/api/mobile/schedules/{$op->id}/attendance", [], $headers)
            ->assertOk()
            ->assertJsonPath('attendance.0.status', 'present')
            ->assertJsonPath('can_mark_attendance', false);

        $this->assertDatabaseHas('attendances', [
            'personnel_id' => $this->driver->id,
            'shift_id' => $op->shift_id,
            'status' => Attendance::STATUS_PRESENT,
            'type' => Attendance::TYPE_ENTRY,
        ]);
        $this->assertSame(1, Attendance::count());

        $this->postJson("/api/mobile/schedules/{$op->id}/attendance", [], $headers)->assertStatus(422);
    }

    public function test_attendance_only_on_the_day_and_for_own_open_schedules(): void
    {
        $tomorrow = $this->operation(['date' => today()->addDay()]);
        $finished = $this->operation(['status' => Operation::STATUS_FINISHED]);
        $other = $this->operation(['driver_id' => $this->helperOne->id]);
        OperationCrew::where('operation_id', $other->id)->where('role', 'Conductor')->update(['personnel_id' => $this->helperOne->id]);
        $headers = $this->auth();

        $this->postJson("/api/mobile/schedules/{$tomorrow->id}/attendance", [], $headers)->assertStatus(422);
        $this->postJson("/api/mobile/schedules/{$finished->id}/attendance", [], $headers)->assertStatus(422);
        $this->postJson("/api/mobile/schedules/{$other->id}/attendance", [], $headers)->assertNotFound();
        $this->assertSame(0, Attendance::count());
    }

    public function test_driver_cannot_see_or_touch_other_drivers_routes(): void
    {
        $op = $this->operation(['driver_id' => $this->helperOne->id]);
        OperationCrew::where('operation_id', $op->id)->where('role', 'Conductor')->update(['personnel_id' => $this->helperOne->id]);
        $headers = $this->auth();

        $this->getJson("/api/mobile/routes/{$op->id}", $headers)->assertNotFound();
        $this->getJson("/api/mobile/schedules/{$op->id}/today", $headers)->assertNotFound();
        $this->postJson('/api/mobile/routes', ['schedule_id' => $op->id], $headers)->assertNotFound();
    }

    public function test_profile_includes_license_contract_and_stats(): void
    {
        DriverProfile::factory()->create(['personnel_id' => $this->driver->id, 'license_number' => 'Q12345678', 'license_category' => 'A-IIIc']);
        Contract::factory()->create(['personnel_id' => $this->driver->id]);
        $this->operation(['status' => Operation::STATUS_FINISHED]);

        $this->getJson('/api/mobile/me', $this->auth())
            ->assertOk()
            ->assertJsonPath('name', 'Juan Pérez')
            ->assertJsonPath('personnel_type', 'Conductor')
            ->assertJsonPath('license.number', 'Q12345678')
            ->assertJsonPath('license.category', 'A-IIIc')
            ->assertJsonPath('license.expired', false)
            ->assertJsonPath('stats.completed_routes', 1);
    }

    public function test_logout_revokes_the_token(): void
    {
        $headers = $this->auth();

        $this->postJson('/api/mobile/logout', [], $headers)->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
