<?php

namespace Tests\Feature\Admin\Attendance;

use App\Models\Attendance;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $this->actingAs($admin);
    }

    public function test_default_listing_only_shows_today_attendances(): void
    {
        $personnelType = PersonnelType::factory()->create();
        $shift = Shift::factory()->create();
        $personnel = Personnel::factory()->create(['personnel_type_id' => $personnelType->id]);

        $today = '2026-11-16';
        $yesterday = '2026-11-15';
        $tomorrow = '2026-11-17';

        Carbon::setTestNow("{$today} 10:00:00");

        // Crear una asistencia de ayer, una de hoy y una de mañana
        Attendance::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => $yesterday,
            'time' => '08:00:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => 'Ayer',
        ]);

        $todayAttendance = Attendance::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => $today,
            'time' => '08:00:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => 'Hoy',
        ]);

        Attendance::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => $tomorrow,
            'time' => '08:00:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => 'Mañana',
        ]);

        // Sin parámetros de fecha, debe listar solo hoy por defecto
        $response = $this->getJson(route('admin.attendances.index'));
        $response->assertOk();

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame($todayAttendance->id, $data[0]['id']);
        $this->assertSame($today, $data[0]['date']);

        Carbon::setTestNow();
    }

    public function test_can_filter_attendances_by_date_range(): void
    {
        $personnelType = PersonnelType::factory()->create();
        $shift = Shift::factory()->create();
        $personnel = Personnel::factory()->create(['personnel_type_id' => $personnelType->id]);

        Attendance::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => '2026-11-01',
            'time' => '08:00:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => 'Día 1',
        ]);

        Attendance::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => '2026-11-05',
            'time' => '08:00:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => 'Día 5',
        ]);

        Attendance::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => '2026-11-10',
            'time' => '08:00:00',
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => 'Día 10',
        ]);

        // Filtrar del 2026-11-04 al 2026-11-08 (debe retornar solo Día 5)
        $response = $this->getJson(route('admin.attendances.index', [
            'start_date' => '2026-11-04',
            'end_date' => '2026-11-08',
        ]));

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('Día 5', $data[0]['notes']);
    }

    public function test_cannot_filter_when_start_date_is_after_end_date(): void
    {
        $response = $this->getJson(route('admin.attendances.index', [
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-05',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors('start_date');
    }
}
