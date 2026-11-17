<?php

namespace Tests\Feature;

use App\Models\PersonnelType;
use App\Models\User;
use Database\Seeders\PersonnelTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelTypeProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->seed(PersonnelTypeSeeder::class);
    }

    public function test_seeder_protects_driver_and_helper_types(): void
    {
        $this->assertTrue(PersonnelType::where('name', 'Conductor')->firstOrFail()->is_protected);
        $this->assertTrue(PersonnelType::where('name', 'Ayudante')->firstOrFail()->is_protected);
        $this->assertFalse(PersonnelType::where('name', 'Barrendero')->firstOrFail()->is_protected);
    }

    public function test_protected_type_cannot_be_updated_toggled_or_deleted(): void
    {
        $type = PersonnelType::where('name', 'Conductor')->firstOrFail();

        $this->putJson(route('admin.personnel-types.update', $type), [
            'name' => 'Otro nombre',
            'status' => PersonnelType::STATUS_ACTIVE,
        ])->assertStatus(422);

        $this->patchJson(route('admin.personnel-types.toggle-status', $type))->assertStatus(422);
        $this->deleteJson(route('admin.personnel-types.destroy', $type))->assertStatus(422);

        $type->refresh();
        $this->assertSame('Conductor', $type->name);
        $this->assertTrue($type->isActive());
    }

    public function test_unprotected_type_can_still_be_updated(): void
    {
        $type = PersonnelType::where('name', 'Barrendero')->firstOrFail();

        $this->putJson(route('admin.personnel-types.update', $type), [
            'name' => 'Barrendero 2',
            'status' => PersonnelType::STATUS_ACTIVE,
        ])->assertOk();

        $this->assertSame('Barrendero 2', $type->fresh()->name);
    }
}
