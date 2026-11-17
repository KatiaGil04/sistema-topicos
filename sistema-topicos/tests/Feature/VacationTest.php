<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use App\Models\User;
use App\Models\Vacation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function eligiblePersonnel(): Personnel
    {
        $personnel = Personnel::factory()->create();
        Contract::factory()->for($personnel)->create([
            'contract_type_id' => ContractType::factory()->create(['has_end_date' => false])->id,
            'end_date' => null,
        ]);

        return $personnel;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Personnel $personnel, array $overrides = []): array
    {
        return array_merge([
            'personnel_id' => $personnel->id,
            'days_requested' => 5,
            'start_date' => today()->addMonth()->toDateString(),
            'end_date' => today()->addMonth()->addDays(4)->toDateString(),
            'notes' => 'Descanso anual',
        ], $overrides);
    }

    public function test_eligible_personnel_can_request_vacations_and_it_starts_pending(): void
    {
        $personnel = $this->eligiblePersonnel();

        $this->postJson(route('admin.vacations.store'), $this->payload($personnel))->assertOk();

        $this->assertSame(Vacation::STATUS_PENDING, Vacation::firstOrFail()->status);
    }

    public function test_temporary_or_contractless_personnel_cannot_request_vacations(): void
    {
        $temporary = Personnel::factory()->create();
        Contract::factory()->for($temporary)->create(); // tipo temporal por defecto (has_end_date = true)
        $withoutContract = Personnel::factory()->create();

        foreach ([$temporary, $withoutContract] as $personnel) {
            $this->postJson(route('admin.vacations.store'), $this->payload($personnel))
                ->assertStatus(422)
                ->assertJsonValidationErrors('personnel_id');
        }

        $this->assertSame(0, Vacation::count());
    }

    public function test_dates_cannot_overlap_pending_or_approved_requests_but_can_overlap_rejected(): void
    {
        $personnel = $this->eligiblePersonnel();
        Vacation::factory()->for($personnel)->create();

        $this->postJson(route('admin.vacations.store'), $this->payload($personnel))
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_date');

        Vacation::query()->update(['status' => Vacation::STATUS_REJECTED]);

        $this->postJson(route('admin.vacations.store'), $this->payload($personnel))->assertOk();
    }

    public function test_end_date_is_calculated_automatically_by_backend(): void
    {
        $personnel = $this->eligiblePersonnel();

        $startDate = today()->addMonths(2)->toDateString();
        $daysRequested = 10;
        $expectedEndDate = today()->addMonths(2)->addDays(9)->toDateString();

        // Enviamos sin end_date para verificar que el backend lo calcula de forma autónoma
        $payload = [
            'personnel_id' => $personnel->id,
            'days_requested' => $daysRequested,
            'start_date' => $startDate,
            'notes' => 'Cálculo automático de fecha fin',
        ];

        $response = $this->postJson(route('admin.vacations.store'), $payload);
        $response->assertOk();

        $vacation = Vacation::latest('id')->firstOrFail();
        $this->assertSame($expectedEndDate, $vacation->end_date->toDateString());
    }

    public function test_approving_consumes_available_days_and_rejecting_does_not(): void
    {
        $personnel = $this->eligiblePersonnel();
        $toApprove = Vacation::factory()->for($personnel)->create();
        $toReject = Vacation::factory()->for($personnel)->create([
            'start_date' => today()->addMonths(3)->toDateString(),
            'end_date' => today()->addMonths(3)->addDays(4)->toDateString(),
        ]);
        $year = $toApprove->start_date->year;

        $this->assertSame(Vacation::DAYS_PER_YEAR, Vacation::availableDaysFor($personnel->id, $year));

        $this->patchJson(route('admin.vacations.approve', $toApprove))->assertOk();
        $this->assertSame(Vacation::STATUS_APPROVED, $toApprove->fresh()->status);
        $this->assertSame(Vacation::DAYS_PER_YEAR - 5, Vacation::availableDaysFor($personnel->id, $year));

        $this->patchJson(route('admin.vacations.reject', $toReject))->assertOk();
        $this->assertSame(Vacation::STATUS_REJECTED, $toReject->fresh()->status);
        $this->assertSame(Vacation::DAYS_PER_YEAR - 5, Vacation::availableDaysFor($personnel->id, $year));
    }

    public function test_cannot_approve_when_days_exceed_available(): void
    {
        $personnel = $this->eligiblePersonnel();
        $year = today()->addYear()->year;
        Vacation::factory()->for($personnel)->approved()->create([
            'days_requested' => 28,
            'start_date' => "{$year}-01-01",
            'end_date' => "{$year}-01-28",
        ]);
        $pending = Vacation::factory()->for($personnel)->create([
            'days_requested' => 5,
            'start_date' => "{$year}-03-01",
            'end_date' => "{$year}-03-05",
        ]);

        $this->patchJson(route('admin.vacations.approve', $pending))->assertStatus(422);
        $this->assertSame(Vacation::STATUS_PENDING, $pending->fresh()->status);
    }

    public function test_only_pending_requests_can_be_edited_or_deleted(): void
    {
        $personnel = $this->eligiblePersonnel();
        $approved = Vacation::factory()->for($personnel)->approved()->create();

        $this->putJson(route('admin.vacations.update', $approved), $this->payload($personnel))->assertStatus(422);
        $this->deleteJson(route('admin.vacations.destroy', $approved))->assertStatus(422);
        $this->patchJson(route('admin.vacations.reject', $approved))->assertStatus(422);

        $pending = Vacation::factory()->for($personnel)->create([
            'start_date' => today()->addMonths(4)->toDateString(),
            'end_date' => today()->addMonths(4)->addDays(4)->toDateString(),
        ]);

        $this->putJson(route('admin.vacations.update', $pending), $this->payload($personnel, [
            'start_date' => today()->addMonths(4)->toDateString(),
            'end_date' => today()->addMonths(4)->addDays(4)->toDateString(),
            'days_requested' => 3,
        ]))->assertOk();
        $this->assertSame(3, $pending->fresh()->days_requested);

        $this->deleteJson(route('admin.vacations.destroy', $pending))->assertOk();
        $this->assertModelMissing($pending);
    }

    public function test_approved_vacations_make_personnel_unavailable_on_those_dates(): void
    {
        $personnel = $this->eligiblePersonnel();
        $vacation = Vacation::factory()->for($personnel)->approved()->create();

        $this->assertTrue($personnel->isOnVacationOn($vacation->start_date));
        $this->assertFalse($personnel->isOnVacationOn($vacation->end_date->copy()->addDay()));
        $this->assertFalse(Personnel::notOnVacationOn($vacation->start_date)->whereKey($personnel->id)->exists());
    }
}
