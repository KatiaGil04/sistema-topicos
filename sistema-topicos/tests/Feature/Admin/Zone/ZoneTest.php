<?php

namespace Tests\Feature\Admin\Zone;

use App\Models\District;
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
            ->assertViewIs('admin.zones.editor')->assertViewHas('mode', 'create')
            ->assertSee('Volver al listado')->assertDontSee('btn-close js-zone-leave');
        $this->get(route('admin.zones.edit', $zone))->assertOk()
            ->assertViewIs('admin.zones.editor')->assertViewHas('mode', 'edit')
            ->assertSee('Volver al listado');
        $this->get(route('admin.zones.show', $zone))->assertOk()
            ->assertViewIs('admin.zones.editor')->assertViewHas('mode', 'view')
            ->assertSee('Volver al listado');
    }

    public function test_map_explorer_lists_all_registered_zones_with_their_boundaries_and_location(): void
    {
        $district = District::factory()->create([
            'name' => 'José Leonardo Ortiz',
            'province' => 'Chiclayo',
            'department' => 'Lambayeque',
        ]);
        $sector = Sector::factory()->create(['district_id' => $district->id]);
        $active = Zone::factory()->create(['sector_id' => $sector->id, 'name' => 'Zona A']);
        Zone::factory()->create(['sector_id' => $sector->id, 'name' => 'Zona B', 'status' => Zone::STATUS_INACTIVE]);

        $this->get(route('admin.zones.index'))
            ->assertOk()->assertSee(route('admin.zones.map'))->assertSee('Ver mapa de zonas');
        $mapPage = $this->get(route('admin.zones.map'))
            ->assertOk()->assertViewIs('admin.zones.map')
            ->assertSee('zones-map-page')->assertSee('Volver al listado')
            ->assertDontSee('zones-map-modal');
        $document = new \DOMDocument;
        @$document->loadHTML($mapPage->getContent());
        $this->assertSame(1, (new \DOMXPath($document))
            ->query('//*[@id="zones-map-page"]//*[@id="zones-map"]')->length);

        $this->getJson(route('admin.zones.map-data'))
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Zona A')
            ->assertJsonPath('data.0.coordinates', $active->coordinates)
            ->assertJsonPath('data.0.district_name', 'José Leonardo Ortiz')
            ->assertJsonPath('data.0.province', 'Chiclayo')
            ->assertJsonPath('data.0.department', 'Lambayeque')
            ->assertJsonPath('data.1.status', Zone::STATUS_INACTIVE);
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

    /**
     * Cuadrado de $size grados con la esquina inferior izquierda en ($lat, $lng).
     *
     * @return list<array{0: float, 1: float}>
     */
    private function square(float $lat, float $lng, float $size = 0.001): array
    {
        return [[$lat, $lng], [$lat, $lng + $size], [$lat + $size, $lng + $size], [$lat + $size, $lng]];
    }

    public function test_overlap_detection_allows_neighbouring_zones_but_not_shared_surface(): void
    {
        $base = $this->square(0, 0);

        // Comparten superficie.
        $this->assertTrue(Zone::polygonsOverlap($base, $this->square(0.0005, 0.0005)), 'se cruzan');
        $this->assertTrue(Zone::polygonsOverlap($base, $base), 'son iguales');
        $this->assertTrue(Zone::polygonsOverlap($base, $this->square(0.0002, 0.0002, 0.0005)), 'una dentro de otra');
        $this->assertTrue(Zone::polygonsOverlap($base, [[0, 0], [0, 0.001], [0.001, 0.001]]), 'triángulo con 3 esquinas del cuadrado');

        // Solo se tocan o están separadas.
        $this->assertFalse(Zone::polygonsOverlap($base, $this->square(0, 0.001)), 'comparten un borde');
        $this->assertFalse(Zone::polygonsOverlap($base, $this->square(0.001, 0.001)), 'se tocan en una esquina');
        $this->assertFalse(Zone::polygonsOverlap($base, $this->square(0.0005, 0.001)), 'vecina desplazada (unión en T)');
        $this->assertFalse(Zone::polygonsOverlap($base, $this->square(0, 0.00100004)), 'borde redondeado a 7 decimales');
        $this->assertFalse(Zone::polygonsOverlap($base, $this->square(0.01, 0.01)), 'separadas');
    }

    public function test_a_zone_cannot_overlap_an_active_zone_but_can_share_its_border(): void
    {
        $sector = Sector::factory()->create();
        Zone::factory()->create(['name' => 'Zona Norte', 'coordinates' => $this->square(0, 0)]);

        $this->postJson(route('admin.zones.store'), $this->payload($sector, [
            'name' => 'Zona encimada',
            'coordinates' => json_encode($this->square(0.0005, 0.0005)),
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['coordinates' => 'Zona Norte']);

        $this->postJson(route('admin.zones.store'), $this->payload($sector, [
            'name' => 'Zona vecina',
            'coordinates' => json_encode($this->square(0, 0.001)),
        ]))->assertOk();

        $this->assertDatabaseHas('zones', ['name' => 'Zona vecina']);
        $this->assertDatabaseMissing('zones', ['name' => 'Zona encimada']);
    }

    public function test_inactive_zones_do_not_block_and_a_zone_does_not_overlap_itself(): void
    {
        $sector = Sector::factory()->create();
        Zone::factory()->create(['coordinates' => $this->square(0, 0), 'status' => Zone::STATUS_INACTIVE]);

        $this->postJson(route('admin.zones.store'), $this->payload($sector))->assertOk();

        $zone = Zone::where('name', 'Zona Norte 01')->sole();
        $this->putJson(route('admin.zones.update', $zone), $this->payload($sector, ['status' => Zone::STATUS_ACTIVE]))
            ->assertOk();
    }

    public function test_an_inactive_zone_cannot_be_activated_while_it_overlaps_an_active_one(): void
    {
        Zone::factory()->create(['name' => 'Zona activa', 'coordinates' => $this->square(0, 0)]);
        $inactive = Zone::factory()->create([
            'coordinates' => $this->square(0.0005, 0.0005),
            'status' => Zone::STATUS_INACTIVE,
        ]);

        $this->patchJson(route('admin.zones.toggle-status', $inactive))
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'Zona activa'));

        $this->assertSame(Zone::STATUS_INACTIVE, $inactive->fresh()->status);
    }

    public function test_the_editor_shows_the_other_active_zones_as_reference(): void
    {
        $zone = Zone::factory()->create(['name' => 'Zona editada']);
        Zone::factory()->create(['name' => 'Zona vecina']);
        Zone::factory()->create(['name' => 'Zona inactiva', 'status' => Zone::STATUS_INACTIVE]);

        $this->get(route('admin.zones.edit', $zone))
            ->assertOk()
            ->assertViewHas('otherZones', fn ($others) => $others->pluck('name')->all() === ['Zona vecina']);
    }
}
