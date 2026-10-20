<?php

namespace Tests\Feature;

use App\Models\DriverProfile;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\User;
use Database\Seeders\PersonnelTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelDriverProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->seed(PersonnelTypeSeeder::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $typeName, array $overrides = []): array
    {
        return array_merge([
            'dni' => '11112222',
            'personnel_type_id' => PersonnelType::where('name', $typeName)->value('id'),
            'first_name' => 'Pedro',
            'last_name' => 'Ramos',
            'email' => 'pedro@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'status' => Personnel::STATUS_ACTIVE,
        ], $overrides);
    }

    public function test_driver_requires_license_data(): void
    {
        $this->postJson(route('admin.personnel.store'), $this->payload('Conductor'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['license_number', 'license_category', 'license_expiration_date']);

        $this->assertSame(0, Personnel::count());
    }

    public function test_driver_is_created_with_license_data(): void
    {
        $this->postJson(route('admin.personnel.store'), $this->payload('Conductor', [
            'license_number' => 'Q12345678',
            'license_category' => 'A-IIb',
            'license_expiration_date' => today()->addYears(2)->toDateString(),
        ]))->assertOk();

        $personnel = Personnel::firstOrFail();
        $this->assertSame('Q12345678', $personnel->driverProfile->license_number);
    }

    public function test_non_driver_does_not_need_license_and_ignores_it(): void
    {
        $this->postJson(route('admin.personnel.store'), $this->payload('Administrador', [
            'license_number' => 'Q12345678',
        ]))->assertOk();

        $this->assertSame(0, DriverProfile::count());
    }

    public function test_changing_type_away_from_driver_removes_license(): void
    {
        $driverType = PersonnelType::where('name', 'Conductor')->firstOrFail();
        $personnel = Personnel::factory()->create(['personnel_type_id' => $driverType->id]);
        DriverProfile::factory()->for($personnel)->create();

        $this->putJson(route('admin.personnel.update', $personnel), $this->payload('Administrador', [
            'dni' => $personnel->dni,
            'email' => $personnel->email,
            'password' => null,
            'password_confirmation' => null,
        ]))->assertOk();

        $this->assertSame(0, DriverProfile::count());
    }
}
