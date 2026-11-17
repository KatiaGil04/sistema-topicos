<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Personnel $personnel, array $overrides = []): array
    {
        return array_merge([
            'personnel_id' => $personnel->id,
            'contract_type_id' => ContractType::factory()->create()->id,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonth()->toDateString(),
            'salary' => 1200,
            'status' => Contract::STATUS_ACTIVE,
        ], $overrides);
    }

    public function test_personnel_cannot_have_two_active_contracts(): void
    {
        $personnel = Personnel::factory()->create();
        Contract::factory()->for($personnel)->create();

        $response = $this->postJson(route('admin.contracts.store'), $this->payload($personnel));

        $response->assertStatus(422)->assertJsonValidationErrors('personnel_id');
        $this->assertSame(1, Contract::where('personnel_id', $personnel->id)->count());
    }

    public function test_personnel_can_have_new_active_contract_after_previous_is_inactive(): void
    {
        $personnel = Personnel::factory()->create();
        Contract::factory()->for($personnel)->create(['status' => Contract::STATUS_INACTIVE]);

        $this->postJson(route('admin.contracts.store'), $this->payload($personnel))->assertOk();

        $this->assertSame(1, Contract::active()->where('personnel_id', $personnel->id)->count());
    }

    public function test_cannot_reactivate_contract_when_personnel_has_another_active_one(): void
    {
        $personnel = Personnel::factory()->create();
        Contract::factory()->for($personnel)->create();
        $inactive = Contract::factory()->for($personnel)->create(['status' => Contract::STATUS_INACTIVE]);

        $this->patchJson(route('admin.contracts.toggle-status', $inactive))
            ->assertStatus(422)
            ->assertJsonValidationErrors('personnel_id');

        $this->assertSame(Contract::STATUS_INACTIVE, $inactive->fresh()->status);
    }

    public function test_cannot_create_active_contract_with_past_end_date(): void
    {
        $personnel = Personnel::factory()->create();

        $this->postJson(route('admin.contracts.store'), $this->payload($personnel, [
            'start_date' => today()->subMonths(2)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('end_date');
    }

    public function test_cannot_rehire_personnel_before_waiting_period_after_temporary_contract(): void
    {
        $personnel = Personnel::factory()->create();
        Contract::factory()->for($personnel)->create([
            'start_date' => today()->subMonths(3)->toDateString(),
            'end_date' => today()->subDays(10)->toDateString(),
            'status' => Contract::STATUS_INACTIVE,
        ]);

        $this->postJson(route('admin.contracts.store'), $this->payload($personnel))
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_date');

        $this->assertSame(1, Contract::where('personnel_id', $personnel->id)->count());
    }

    public function test_can_rehire_personnel_after_waiting_period_or_after_permanent_contract(): void
    {
        $personnel = Personnel::factory()->create();
        Contract::factory()->for($personnel)->create([
            'start_date' => today()->subMonths(5)->toDateString(),
            // NoOverflow: el 31 de un mes, subMonths(1) "desborda" al día 1 del mes actual
            // (ej. 31/10 - 1 mes = 01/10) y la prueba fallaba solo esos días.
            'end_date' => today()->subMonthsNoOverflow(Contract::REHIRE_WAITING_MONTHS)->toDateString(),
            'status' => Contract::STATUS_INACTIVE,
        ]);

        $this->postJson(route('admin.contracts.store'), $this->payload($personnel))->assertOk();

        $other = Personnel::factory()->create();
        $permanentType = ContractType::factory()->create(['has_end_date' => false]);
        Contract::factory()->for($other)->create([
            'contract_type_id' => $permanentType->id,
            'end_date' => today()->subDay()->toDateString(),
            'status' => Contract::STATUS_INACTIVE,
        ]);

        $this->postJson(route('admin.contracts.store'), $this->payload($other))->assertOk();
    }

    public function test_expire_command_deactivates_only_expired_active_contracts(): void
    {
        $expired = Contract::factory()->create(['end_date' => today()->subDay()->toDateString()]);
        $endsToday = Contract::factory()->create(['end_date' => today()->toDateString()]);
        $future = Contract::factory()->create();
        $permanent = Contract::factory()->create(['end_date' => null]);

        $this->artisan('contracts:expire')->assertSuccessful();

        $this->assertSame(Contract::STATUS_INACTIVE, $expired->fresh()->status);
        $this->assertSame(Contract::STATUS_ACTIVE, $endsToday->fresh()->status);
        $this->assertSame(Contract::STATUS_ACTIVE, $future->fresh()->status);
        $this->assertSame(Contract::STATUS_ACTIVE, $permanent->fresh()->status);
    }
}
