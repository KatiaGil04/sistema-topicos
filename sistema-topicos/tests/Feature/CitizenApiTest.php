<?php

namespace Tests\Feature;

use App\Models\Citizen;
use App\Models\Operation;
use App\Models\OperationGpsPoint;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API de la app móvil del ciudadano (Avance 09): /api/citizen/...
 */
class CitizenApiTest extends TestCase
{
    use RefreshDatabase;

    private Zone $zone;

    private Zone $otherZone;

    private Personnel $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->zone = Zone::factory()->create([
            'name' => 'Zona Norte',
            'coordinates' => [[-6.7600, -79.8500], [-6.7600, -79.8400], [-6.7700, -79.8400], [-6.7700, -79.8500]],
        ]);
        $this->otherZone = Zone::factory()->create([
            'name' => 'Zona Sur',
            'coordinates' => [[-6.7800, -79.8500], [-6.7800, -79.8400], [-6.7900, -79.8400], [-6.7900, -79.8500]],
        ]);

        $type = PersonnelType::factory()->create(['name' => PersonnelType::DRIVER_NAME]);
        $this->driver = Personnel::factory()->create([
            'personnel_type_id' => $type->id, 'first_name' => 'Juan', 'last_name' => 'Pérez',
            'email' => 'conductor@rsu.pe', 'password' => 'secreto123',
        ]);
    }

    private function operation(array $attributes = []): Operation
    {
        $shift = Shift::factory()->create(['name' => 'Mañana', 'start_time' => '06:00', 'end_time' => '14:00']);

        return Operation::create(array_merge([
            'date' => today(),
            'shift' => $shift->name, 'shift_id' => $shift->id,
            'zone' => $this->zone->name, 'zone_id' => $this->zone->id,
            'route_name' => 'Ruta Norte', 'vehicle' => 'Camión 01', 'vehicle_status' => 'disponible',
            'status' => Operation::STATUS_SCHEDULED,
            'driver_id' => $this->driver->id,
        ], $attributes));
    }

    private function citizen(array $attributes = []): Citizen
    {
        return Citizen::factory()->create(array_merge([
            'email' => 'vecino@correo.pe', 'password' => 'secreto123', 'zone_id' => $this->zone->id,
        ], $attributes));
    }

    private function auth(?Citizen $citizen = null): array
    {
        $citizen ??= Citizen::where('email', 'vecino@correo.pe')->first() ?? $this->citizen();
        // En los tests la app no se reinicia entre peticiones: se olvida el usuario del guard anterior.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$citizen->createToken('test')->plainTextToken];
    }

    public function test_citizen_can_register_and_login(): void
    {
        $this->postJson('/api/citizen/register', [
            'dni' => '70123456', 'first_name' => 'Ana', 'last_name' => 'Torres',
            'email' => 'Ana@Correo.pe', 'password' => 'clave1234', 'zone_id' => $this->zone->id,
        ])->assertCreated()
            ->assertJsonPath('citizen.email', 'ana@correo.pe')
            ->assertJsonPath('citizen.zone.name', 'Zona Norte')
            ->assertJsonStructure(['token']);

        $this->postJson('/api/citizen/register', [
            'dni' => '70123456', 'first_name' => 'Otra', 'last_name' => 'Persona',
            'email' => 'otra@correo.pe', 'password' => 'clave1234',
        ])->assertUnprocessable()->assertJsonValidationErrors('dni');

        $this->postJson('/api/citizen/login', ['email' => 'ana@correo.pe', 'password' => 'mala'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $token = $this->postJson('/api/citizen/login', ['email' => 'ana@correo.pe', 'password' => 'clave1234'])
            ->assertOk()->json('token');

        $this->getJson('/api/citizen/me', ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertJsonPath('full_name', 'Ana Torres');
    }

    public function test_zone_is_found_from_location_and_can_be_selected(): void
    {
        $this->getJson('/api/citizen/zones')->assertOk()->assertJsonCount(2);

        $this->getJson('/api/citizen/zones/locate?latitude=-6.765&longitude=-79.845')
            ->assertOk()->assertJsonPath('zone.name', 'Zona Norte');
        $this->getJson('/api/citizen/zones/locate?latitude=-6.785&longitude=-79.845')
            ->assertOk()->assertJsonPath('zone.name', 'Zona Sur');
        $this->getJson('/api/citizen/zones/locate?latitude=-6.700&longitude=-79.800')
            ->assertOk()->assertJsonPath('zone', null);

        $citizen = $this->citizen(['zone_id' => null]);
        $this->putJson('/api/citizen/me/zone', ['zone_id' => $this->otherZone->id], $this->auth($citizen))
            ->assertOk()->assertJsonPath('zone.name', 'Zona Sur');
        $this->assertSame($this->otherZone->id, $citizen->fresh()->zone_id);
    }

    public function test_lists_schedules_of_my_zone_by_month(): void
    {
        $mine = $this->operation(['date' => today()]);
        $this->operation(['date' => today(), 'zone_id' => $this->otherZone->id, 'zone' => 'Zona Sur']);
        $this->operation(['date' => today()->addMonthNoOverflow()]);

        $response = $this->getJson('/api/citizen/schedules?month='.today()->format('Y-m'), $this->auth())
            ->assertOk()
            ->assertJsonPath('zone.name', 'Zona Norte')
            ->assertJsonCount(1, 'schedules')
            ->assertJsonPath('schedules.0.id', $mine->id)
            ->assertJsonPath('schedules.0.status', 'scheduled')
            ->assertJsonPath('schedules.0.shift.start_time', '06:00');

        $this->getJson("/api/citizen/schedules/{$mine->id}", $this->auth())
            ->assertOk()
            ->assertJsonPath('driver', 'Juan Pérez')
            ->assertJsonPath('can_rate', false)
            ->assertJsonCount(4, 'zone_detail.coordinates');
    }

    public function test_tracking_returns_points_in_order(): void
    {
        $op = $this->operation(['status' => Operation::STATUS_IN_PROGRESS, 'real_start_time' => now()->subMinutes(10)]);
        OperationGpsPoint::create(['operation_id' => $op->id, 'latitude' => -6.762, 'longitude' => -79.842, 'recorded_at' => now()->subMinute()]);
        OperationGpsPoint::create(['operation_id' => $op->id, 'latitude' => -6.761, 'longitude' => -79.841, 'recorded_at' => now()->subMinutes(2)]);

        $this->getJson("/api/citizen/schedules/{$op->id}/tracking", $this->auth())
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonCount(2, 'points')
            ->assertJsonPath('points.0.latitude', -6.761)
            ->assertJsonPath('last_point.latitude', -6.762);
    }

    public function test_citizen_rates_finished_route_of_own_zone_once(): void
    {
        $citizen = $this->citizen();
        $finished = $this->operation(['status' => Operation::STATUS_FINISHED, 'real_start_time' => now()->subHours(3), 'real_end_time' => now()]);
        $pending = $this->operation();
        $otherZone = $this->operation(['status' => Operation::STATUS_FINISHED, 'zone_id' => $this->otherZone->id, 'zone' => 'Zona Sur']);
        $headers = $this->auth($citizen);

        $this->postJson("/api/citizen/schedules/{$pending->id}/rating", ['rating' => 5], $headers)->assertUnprocessable();
        $this->postJson("/api/citizen/schedules/{$otherZone->id}/rating", ['rating' => 5], $headers)->assertForbidden();
        $this->postJson("/api/citizen/schedules/{$finished->id}/rating", ['rating' => 6], $headers)->assertUnprocessable();

        $this->postJson("/api/citizen/schedules/{$finished->id}/rating", ['rating' => 4, 'comment' => 'Buen servicio'], $headers)
            ->assertOk()->assertJsonPath('rating.mine.rating', 4)->assertJsonPath('rating.count', 1);
        // Corregir la calificación no crea otra.
        $this->postJson("/api/citizen/schedules/{$finished->id}/rating", ['rating' => 5], $headers)
            ->assertOk()->assertJsonPath('rating.mine.rating', 5)->assertJsonPath('rating.count', 1);

        $neighbor = $this->citizen(['email' => 'otro@correo.pe']);
        $this->postJson("/api/citizen/schedules/{$finished->id}/rating", ['rating' => 4], $this->auth($neighbor))->assertOk();

        $this->getJson('/api/citizen/history', $this->auth($citizen))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $finished->id)
            ->assertJsonPath('0.rating.average', 4.5)
            ->assertJsonPath('0.rating.count', 2);
    }

    public function test_tokens_are_not_shared_between_driver_and_citizen_apps(): void
    {
        $this->getJson('/api/mobile/schedules', $this->auth())->assertForbidden();

        $driverToken = $this->postJson('/api/mobile/login', ['email' => 'conductor@rsu.pe', 'password' => 'secreto123'])->json('token');
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/citizen/me', ['Authorization' => 'Bearer '.$driverToken])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/citizen/schedules', ['Authorization' => ''])->assertUnauthorized();
    }
}
