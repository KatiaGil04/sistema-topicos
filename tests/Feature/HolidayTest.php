<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_holidays(): void
    {
        $response = $this->get(route('admin.holidays.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_view_holidays_listing(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Holiday::create([
            'date' => '2026-05-01',
            'name' => 'Día del Trabajo',
            'status' => 1,
            'is_official' => true,
        ]);

        $response = $this->get(route('admin.holidays.index'));
        $response->assertOk();
        $response->assertSee('Listado de Feriados');

        $jsonResponse = $this->getJson(route('admin.holidays.index'));
        $jsonResponse->assertOk()
            ->assertJsonFragment(['name' => 'Día del Trabajo']);
    }

    public function test_admin_can_store_holiday(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $response = $this->postJson(route('admin.holidays.store'), [
            'date' => '2026-10-08',
            'name' => 'Combate de Angamos',
            'status' => 1,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $holiday = Holiday::where('name', 'Combate de Angamos')->first();
        $this->assertNotNull($holiday);
        $this->assertSame('2026-10-08', $holiday->date->format('Y-m-d'));
        $this->assertSame(1, $holiday->status);
    }

    public function test_admin_can_update_holiday(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $holiday = Holiday::create([
            'date' => '2026-11-01',
            'name' => 'Todos los Santos',
            'status' => 1,
        ]);

        $response = $this->putJson(route('admin.holidays.update', $holiday), [
            'date' => '2026-11-01',
            'name' => 'Día de Todos los Santos (Actualizado)',
            'status' => 0,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('holidays', [
            'id' => $holiday->id,
            'name' => 'Día de Todos los Santos (Actualizado)',
            'status' => 0,
        ]);
    }

    public function test_admin_can_toggle_holiday_status(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $holiday = Holiday::create([
            'date' => '2026-12-25',
            'name' => 'Navidad',
            'status' => 1,
        ]);

        $response = $this->patchJson(route('admin.holidays.toggle-status', $holiday));
        $response->assertOk()
            ->assertJson(['status' => 0]);

        $this->assertDatabaseHas('holidays', [
            'id' => $holiday->id,
            'status' => 0,
        ]);
    }

    public function test_admin_can_delete_holiday(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $holiday = Holiday::create([
            'date' => '2026-01-01',
            'name' => 'Año Nuevo',
            'status' => 1,
        ]);

        $response = $this->deleteJson(route('admin.holidays.destroy', $holiday));
        $response->assertOk();

        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
    }

    public function test_admin_can_load_peruvian_holidays(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $response = $this->postJson(route('admin.holidays.load-peru'), ['year' => 2026]);
        $response->assertOk()
            ->assertJson(['success' => true]);

        $anoNuevo = Holiday::where('name', 'Año Nuevo')->first();
        $this->assertNotNull($anoNuevo);
        $this->assertSame('2026-01-01', $anoNuevo->date->format('Y-m-d'));
        $this->assertTrue($anoNuevo->is_official);

        $fiestasPatrias = Holiday::where('name', 'Fiestas Patrias')->first();
        $this->assertNotNull($fiestasPatrias);
    }
}
