<?php

namespace Tests\Feature;

use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationGpsPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function operation(string $status, array $attributes = []): Operation
    {
        $operation = Operation::create(array_merge([
            'date' => today()->toDateString(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Zona Norte',
            'route_name' => 'Recorrido Zona Norte',
            'vehicle' => 'VEH-01 - ABC-123',
            'vehicle_status' => 'disponible',
            'status' => $status,
            'scheduled_start_time' => '06:00',
            'scheduled_end_time' => '14:00',
        ], $attributes));

        OperationCrew::create([
            'operation_id' => $operation->id,
            'person_name' => 'Juan Pérez',
            'dni' => '12345678',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        return $operation;
    }

    public function test_history_page_renders_and_is_in_the_menu(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.operations.history'))
            ->assertOk()
            ->assertSee('Historial de recorridos');
    }

    public function test_history_lists_started_and_finished_routes_only(): void
    {
        $this->actingAs(User::factory()->create());
        $finished = $this->operation(Operation::STATUS_FINISHED, [
            'real_start_time' => today()->setTime(6, 5),
            'real_end_time' => today()->setTime(9, 50),
        ]);
        $this->operation(Operation::STATUS_IN_PROGRESS, ['real_start_time' => now()->subHour()]);
        $this->operation(Operation::STATUS_SCHEDULED);
        OperationGpsPoint::create(['operation_id' => $finished->id, 'latitude' => -6.77, 'longitude' => -79.84, 'recorded_at' => today()->setTime(6, 10)]);

        $rows = collect($this->getJson(route('admin.operations.history'))->assertOk()->json('data'));

        $this->assertCount(2, $rows);
        $row = $rows->firstWhere('id', $finished->id);
        $this->assertSame('3 h 45 min', $row['duration']);
        $this->assertSame(1, $row['points']);
        $this->assertSame('Juan Pérez', $row['driver']);
    }

    public function test_route_points_are_returned_in_order(): void
    {
        $this->actingAs(User::factory()->create());
        $op = $this->operation(Operation::STATUS_IN_PROGRESS, ['real_start_time' => now()->subHour()]);
        OperationGpsPoint::create(['operation_id' => $op->id, 'latitude' => -6.761, 'longitude' => -79.841, 'recorded_at' => now()->subMinutes(5)]);
        OperationGpsPoint::create(['operation_id' => $op->id, 'latitude' => -6.760, 'longitude' => -79.840, 'recorded_at' => now()->subMinutes(30)]);

        $this->getJson(route('admin.operations.history', ['operation' => $op->id]))
            ->assertOk()
            ->assertJsonPath('status', Operation::STATUS_IN_PROGRESS)
            ->assertJsonPath('points.0', [-6.76, -79.84])
            ->assertJsonCount(2, 'points');
    }

    public function test_history_requires_operations_permission(): void
    {
        $this->actingAs(User::factory()->withPermissions(['colors.view'])->create());

        $this->get(route('admin.operations.history'))->assertForbidden();
    }
}
