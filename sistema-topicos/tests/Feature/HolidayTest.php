<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use RefreshDatabase;

    public function test_holiday_pages_require_a_session(): void
    {
        $this->get(route('admin.holidays.index'))->assertRedirect(route('login'));
        $this->post(route('admin.holidays.load-peru'))->assertRedirect(route('login'));
    }

    public function test_holidays_can_be_created_filtered_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.holidays.store'), [
            'date' => '2026-11-05',
            'description' => 'Día del Trabajador Municipal',
            'is_active' => '1',
        ])->assertRedirect(route('admin.holidays.index'));

        $holiday = Holiday::firstOrFail();
        $this->get(route('admin.holidays.index'))
            ->assertOk()->assertSee('crud-header')->assertSee('holidays-table');
        $this->getJson(route('admin.holidays.index', ['start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'status' => '1']))
            ->assertOk()->assertJsonPath('data.0.description', 'Día del Trabajador Municipal');
        $this->getJson(route('admin.holidays.index', ['status' => '0']))
            ->assertOk()->assertJsonCount(0, 'data');

        $this->put(route('admin.holidays.update', $holiday), [
            'date' => '2026-11-05',
            'description' => 'Feriado municipal',
            'is_active' => '0',
        ])->assertRedirect(route('admin.holidays.index'));
        $this->assertDatabaseHas('holidays', ['id' => $holiday->id, 'description' => 'Feriado municipal', 'is_active' => false]);

        $this->delete(route('admin.holidays.destroy', $holiday))->assertRedirect(route('admin.holidays.index'));
        $this->assertModelMissing($holiday);
    }

    public function test_ajax_actions_support_the_shared_crud_interface(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson(route('admin.holidays.store'), [
            'date' => '2026-11-05',
            'description' => 'Día del Trabajador Municipal',
            'is_active' => '1',
        ])->assertOk()->assertJsonPath('success', true);

        $holiday = Holiday::firstOrFail();
        $this->getJson(route('admin.holidays.index'))
            ->assertJsonPath('data.0.date', '2026-11-05')
            ->assertJsonPath('data.0.status', 1);

        $this->patchJson(route('admin.holidays.toggle-status', $holiday))
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('holidays', ['id' => $holiday->id, 'is_active' => false]);

        $this->putJson(route('admin.holidays.update', $holiday), [
            'date' => '2026-11-05',
            'description' => 'Feriado municipal',
            'is_active' => '0',
        ])->assertOk()->assertJsonPath('data.description', 'Feriado municipal');

        $this->deleteJson(route('admin.holidays.destroy', $holiday))->assertOk();
        $this->assertModelMissing($holiday);
    }

    public function test_duplicate_date_and_missing_fields_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        Holiday::factory()->create(['date' => '2026-12-25']);

        $this->post(route('admin.holidays.store'), [
            'date' => '2026-12-25', 'description' => 'Duplicado', 'is_active' => '1',
        ])->assertSessionHasErrors('date');
        $this->post(route('admin.holidays.store'), [])->assertSessionHasErrors(['date', 'description', 'is_active']);
        $this->assertDatabaseCount('holidays', 1);
    }

    public function test_loading_peru_holidays_is_repeatable_and_preserves_inactive_records(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 23));
        $this->actingAs(User::factory()->create());
        Holiday::factory()->create(['date' => '2026-12-25', 'description' => 'Navidad editada', 'is_active' => false]);

        $this->postJson(route('admin.holidays.load-peru'))
            ->assertOk()->assertJsonPath('success', true);
        $this->postJson(route('admin.holidays.load-peru'))
            ->assertOk()
            ->assertJsonPath('message', 'Los feriados nacionales de 2026 ya se habían cargado antes. No hay feriados nuevos para agregar.');

        $this->assertDatabaseCount('holidays', 16);
        $this->assertDatabaseHas('holidays', ['date' => '2026-04-02', 'description' => 'Jueves Santo']);
        $this->assertDatabaseHas('holidays', ['date' => '2026-04-03', 'description' => 'Viernes Santo']);
        $this->assertDatabaseHas('holidays', ['date' => '2026-12-25', 'description' => 'Navidad editada', 'is_active' => false]);
    }

    public function test_active_holiday_blocks_route_start_but_inactive_holiday_does_not(): void
    {
        // Regla de la versión anterior de la programación: bloquear rutas en feriados activos.
        // En la versión unificada (Hugo) la programación masiva permite trabajar en feriados
        // si se desmarca "descanso en feriados", así que esta regla no aplica tal cual.
        $this->markTestSkipped('Pendiente: definir si se bloquean rutas en feriados en la versión unificada.');

        $this->actingAs(User::factory()->create());
        $operation = Operation::create([
            'date' => '2026-11-05',
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'Camión 1',
            'status' => Operation::STATUS_SCHEDULED,
            'vehicle_status' => 'disponible',
        ]);
        $holiday = Holiday::factory()->create(['date' => '2026-11-05', 'is_active' => true]);
        OperationCrew::create([
            'operation_id' => $operation->id,
            'person_name' => 'Conductor de prueba',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);

        $this->post(route('admin.operations.start', $operation))
            ->assertSessionHas('start_errors', fn (array $errors) => str_contains(implode(' ', $errors), 'feriado activo'));
        $this->assertSame(Operation::STATUS_SCHEDULED, $operation->fresh()->status);

        $holiday->update(['is_active' => false]);

        $this->post(route('admin.operations.start', $operation))->assertRedirect(route('admin.operations.tracking', $operation));
        $this->assertSame(Operation::STATUS_IN_PROGRESS, $operation->fresh()->status);
    }

    public function test_route_cannot_be_scheduled_on_an_active_holiday(): void
    {
        // Regla de la versión anterior de la programación: bloquear rutas en feriados activos.
        // En la versión unificada (Hugo) la programación masiva permite trabajar en feriados
        // si se desmarca "descanso en feriados", así que esta regla no aplica tal cual.
        $this->markTestSkipped('Pendiente: definir si se bloquean rutas en feriados en la versión unificada.');

        Holiday::factory()->create(['date' => '2026-11-05']);

        $this->expectException(ValidationException::class);

        Operation::create([
            'date' => '2026-11-05',
            'shift' => 'Mañana',
            'zone' => 'Zona Norte',
            'route_name' => 'Ruta Norte',
            'vehicle' => 'Camión 1',
            'status' => Operation::STATUS_SCHEDULED,
        ]);
    }
}
