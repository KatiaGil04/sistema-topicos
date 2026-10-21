<?php

namespace Tests\Feature;

use App\Models\IncidentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentTypeTest extends TestCase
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

    public function test_can_display_incident_types_list(): void
    {
        IncidentType::factory()->create([
            'name' => 'Avería de compactador',
            'suggested_urgency' => 'alta',
            'status' => 'active',
        ]);

        $response = $this->get(route('admin.incident-types.index'));

        $response->assertStatus(200);
        $response->assertSee('Avería de compactador');
        $response->assertSee('Catálogo de tipos de incidencia');
    }

    public function test_can_create_incident_type(): void
    {
        $payload = [
            'name' => 'Fuga de combustible',
            'description' => 'Pérdida de combustible detectada en ruta',
            'suggested_urgency' => 'critica',
            'status' => 'active',
        ];

        $response = $this->post(route('admin.incident-types.store'), $payload);

        $response->assertRedirect(route('admin.incident-types.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('incident_types', [
            'name' => 'Fuga de combustible',
            'suggested_urgency' => 'critica',
            'status' => 'active',
        ]);
    }

    public function test_cannot_create_incident_type_with_duplicate_name(): void
    {
        IncidentType::factory()->create([
            'name' => 'Vía bloqueada',
        ]);

        $payload = [
            'name' => 'Vía bloqueada',
            'description' => 'Otro intento con el mismo nombre',
            'suggested_urgency' => 'media',
            'status' => 'active',
        ];

        $response = $this->post(route('admin.incident-types.store'), $payload);

        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseCount('incident_types', 1);
    }

    public function test_can_update_incident_type(): void
    {
        $type = IncidentType::factory()->create([
            'name' => 'Contenedor dañado',
            'suggested_urgency' => 'baja',
            'status' => 'active',
        ]);

        $payload = [
            'name' => 'Contenedor completamente dañado',
            'description' => 'Requiere recambio urgente',
            'suggested_urgency' => 'media',
            'status' => 'active',
        ];

        $response = $this->put(route('admin.incident-types.update', $type), $payload);

        $response->assertRedirect(route('admin.incident-types.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('incident_types', [
            'id' => $type->id,
            'name' => 'Contenedor completamente dañado',
            'suggested_urgency' => 'media',
        ]);
    }

    public function test_can_toggle_incident_type_status(): void
    {
        $type = IncidentType::factory()->create([
            'status' => 'active',
        ]);

        $response = $this->patch(route('admin.incident-types.toggle-status', $type));

        $response->assertRedirect(route('admin.incident-types.index'));
        $this->assertDatabaseHas('incident_types', [
            'id' => $type->id,
            'status' => 'inactive',
        ]);

        // Toggle back to active
        $response2 = $this->patch(route('admin.incident-types.toggle-status', $type));
        $response2->assertRedirect(route('admin.incident-types.index'));
        $this->assertDatabaseHas('incident_types', [
            'id' => $type->id,
            'status' => 'active',
        ]);
    }

    public function test_can_delete_incident_type_without_incidents(): void
    {
        $type = IncidentType::factory()->create([
            'name' => 'Tipo temporal',
        ]);

        $response = $this->delete(route('admin.incident-types.destroy', $type));

        $response->assertRedirect(route('admin.incident-types.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('incident_types', [
            'id' => $type->id,
        ]);
    }
}
