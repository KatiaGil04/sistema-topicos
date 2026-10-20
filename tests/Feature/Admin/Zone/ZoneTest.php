<?php

namespace Tests\Feature\Admin\Zone;

use App\Models\Sector;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZoneTest extends TestCase
{
    use RefreshDatabase;

    /** Cuadrado de 0.001° × 0.001° sobre el ecuador: ~111.32 m de lado. */
    private const SQUARE = [[0, 0], [0, 0.001], [0.001, 0.001], [0.001, 0]];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Sector $sector, array $overrides = []): array
    {
        return array_merge([
            'sector_id' => $sector->id,
            'name' => 'Zona Norte 01',
            'coordinates' => json_encode(self::SQUARE),
            'description' => 'Zona de prueba',
        ], $overrides);
    }

    public function test_create_edit_and_show_use_the_same_editor_screen(): void
    {
        $zone = Zone::factory()->create();

        $this->get(route('admin.zones.create'))->assertOk()
            ->assertViewIs('admin.zones.editor')->assertViewHas('mode', 'create');
        $this->get(route('admin.zones.edit', $zone))->assertOk()
            ->assertViewIs('admin.zones.editor')->assertViewHas('mode', 'edit');
        $this->get(route('admin.zones.show', $zone))->assertOk()
            ->assertViewIs('admin.zones.editor')->assertViewHas('mode', 'view');
    }

    public function test_storing_a_zone_calculates_its_area_from_the_polygon(): void
    {
        $sector = Sector::factory()->create();

        $this->postJson(route('admin.zones.store'), $this->payload($sector, ['area_m2' => 1]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sector_name', $sector->name);

        $zone = Zone::sole();
        $this->assertSame(Zone::STATUS_ACTIVE, $zone->status);
        $this->assertCount(4, $zone->coordinates);
        $this->assertEqualsWithDelta(12392, (float) $zone->area_m2, 15);
    }

    public function test_a_zone_needs_a_polygon_with_at_least_three_valid_vertices(): void
    {
        $sector = Sector::factory()->create();

        $this->postJson(route('admin.zones.store'), $this->payload($sector, ['coordinates' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('coordinates');
        $this->postJson(route('admin.zones.store'), $this->payload($sector, ['coordinates' => '[[0,0],[0,1]]']))
            ->assertUnprocessable()->assertJsonValidationErrors('coordinates');
        $this->postJson(route('admin.zones.store'), $this->payload($sector, ['coordinates' => '[[0,0],[0,1],[95,1]]']))
            ->assertUnprocessable()->assertJsonValidationErrors('coordinates');

        $this->assertDatabaseCount('zones', 0);
    }

    public function test_new_zones_cannot_use_an_inactive_sector_but_existing_ones_keep_theirs(): void
    {
        $inactiveSector = Sector::factory()->create(['status' => Sector::STATUS_INACTIVE]);

        $this->postJson(route('admin.zones.store'), $this->payload($inactiveSector))
            ->assertUnprocessable()->assertJsonValidationErrors('sector_id');

        $zone = Zone::factory()->create(['sector_id' => $inactiveSector->id]);

        $this->putJson(route('admin.zones.update', $zone), $this->payload($inactiveSector, [
            'name' => 'Zona renombrada',
            'status' => Zone::STATUS_ACTIVE,
        ]))->assertOk();

        $this->assertSame('Zona renombrada', $zone->fresh()->name);
    }

    public function test_an_inactive_zone_cannot_be_activated_while_another_active_one_has_its_name(): void
    {
        Zone::factory()->create(['name' => 'Zona Centro']);
        $inactive = Zone::factory()->create(['name' => 'Zona Centro', 'status' => Zone::STATUS_INACTIVE]);

        $this->patchJson(route('admin.zones.toggle-status', $inactive))
            ->assertUnprocessable()->assertJsonPath('success', false);

        $this->assertSame(Zone::STATUS_INACTIVE, $inactive->fresh()->status);
    }
}
