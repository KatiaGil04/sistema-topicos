<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentTest extends TestCase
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

    public function test_can_list_incidents_and_view_totals(): void
    {
        $type = IncidentType::factory()->create(['name' => 'Fuga de aceite']);
        $incident = Incident::factory()->create([
            'incident_type_id' => $type->id,
            'urgency' => 'alta',
            'status' => 'abierta',
        ]);

        $response = $this->get(route('admin.incidents.index'));

        $response->assertStatus(200);
        $response->assertSee($incident->code);
        $response->assertSee('Fuga de aceite');
        $response->assertSee('Total Incidencias');
    }

    public function test_can_filter_incidents_by_status(): void
    {
        $type = IncidentType::factory()->create();
        $open = Incident::factory()->create([
            'incident_type_id' => $type->id,
            'status' => 'abierta',
            'description' => 'Incidencia Abierta Específica',
        ]);
        $resolved = Incident::factory()->create([
            'incident_type_id' => $type->id,
            'status' => 'resuelta',
            'description' => 'Incidencia Resuelta Específica',
        ]);

        $response = $this->get(route('admin.incidents.index', ['status' => 'abierta']));

        $response->assertStatus(200);
        $response->assertSee('Incidencia Abierta Específica');
        $response->assertDontSee('Incidencia Resuelta Específica');
    }

    public function test_can_display_mobile_registration_form(): void
    {
        IncidentType::factory()->create(['name' => 'Acceso bloqueado', 'status' => 'active']);

        $response = $this->get(route('admin.incidents.create'));

        $response->assertStatus(200);
        $response->assertSee('Registrar Incidencia');
        $response->assertSee('Acceso bloqueado');
    }

    public function test_can_register_incident_from_field(): void
    {
        $type = IncidentType::factory()->create();

        $payload = [
            'incident_type_id' => $type->id,
            'urgency' => 'critica',
            'description' => 'Neumático reventado en avenida principal',
            'zone' => 'Sector Moshoqueque - JLO',
            'vehicle' => 'Camión Compactador MDJLO #04',
            'latitude' => -6.762200,
            'longitude' => -79.841500,
        ];

        $response = $this->post(route('admin.incidents.store'), $payload);

        $response->assertRedirect(route('admin.incidents.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('incidents', [
            'incident_type_id' => $type->id,
            'urgency' => 'critica',
            'status' => 'abierta',
            'zone' => 'Sector Moshoqueque - JLO',
        ]);

        $this->assertDatabaseHas('incident_histories', [
            'to_status' => 'abierta',
        ]);
    }

    public function test_can_update_incident_status_with_traceability(): void
    {
        $incident = Incident::factory()->create([
            'status' => 'abierta',
        ]);

        $response = $this->patch(route('admin.incidents.update-status', $incident), [
            'status' => 'en_atencion',
            'comment' => 'Se envía mecánico de guardia al lugar',
        ]);

        $response->assertRedirect(route('admin.incidents.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => 'en_atencion',
        ]);

        $this->assertDatabaseHas('incident_histories', [
            'incident_id' => $incident->id,
            'from_status' => 'abierta',
            'to_status' => 'en_atencion',
            'comment' => 'Se envía mecánico de guardia al lugar',
        ]);
    }

    public function test_cannot_delete_incident_type_with_registered_incidents_it_deactivates(): void
    {
        $type = IncidentType::factory()->create([
            'status' => 'active',
        ]);
        Incident::factory()->create([
            'incident_type_id' => $type->id,
        ]);

        $response = $this->delete(route('admin.incident-types.destroy', $type));

        $response->assertRedirect(route('admin.incident-types.index'));
        $response->assertSessionHas('error');

        // Sigue existiendo en la BD pero ahora está inactivo
        $this->assertDatabaseHas('incident_types', [
            'id' => $type->id,
            'status' => 'inactive',
        ]);
    }

    public function test_can_export_incidents_to_csv(): void
    {
        Incident::factory()->create();

        $response = $this->get(route('admin.incidents.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_incident_detail_page_shows_its_traceability(): void
    {
        $incident = Incident::factory()->create(['status' => 'abierta']);

        $this->patch(route('admin.incidents.update-status', $incident), [
            'status' => 'en_atencion',
            'comment' => 'Cuadrilla enviada al lugar',
        ]);

        $this->get(route('admin.incidents.show', $incident))
            ->assertOk()
            ->assertSee($incident->code)
            ->assertSee('Cuadrilla enviada al lugar');
    }

    public function test_can_register_incident_linked_to_operation_and_fetch_json_detail_with_histories(): void
    {
        $type = IncidentType::factory()->create(['name' => 'Falla Hidráulica']);
        $op = Operation::create([
            'code' => 'OP-INC-LINK',
            'date' => today(),
            'shift' => 'Mañana',
            'zone' => 'Zona Industrial',
            'route_name' => 'Ruta Industrial',
            'vehicle' => 'VEH-009 - EFG-999',
            'status' => Operation::STATUS_IN_PROGRESS,
        ]);

        $this->post(route('admin.incidents.store'), [
            'operation_id' => $op->id,
            'incident_type_id' => $type->id,
            'urgency' => 'alta',
            'description' => 'Fuga en manguera de compactación durante recorrido',
            'from_tracking' => '1',
        ])->assertRedirect(route('admin.operations.tracking', $op));

        $incident = Incident::where('operation_id', $op->id)->firstOrFail();
        $this->assertSame('Zona Industrial', $incident->zone);
        $this->assertSame('VEH-009 - EFG-999', $incident->vehicle);

        $this->getJson(route('admin.incidents.show', $incident))
            ->assertOk()
            ->assertJsonPath('code', $incident->code)
            ->assertJsonPath('operation_code', 'OP-INC-LINK')
            ->assertJsonCount(1, 'histories');
    }
}
