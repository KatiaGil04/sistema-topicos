<?php

namespace Tests\Feature;

use App\Models\Contract;
use Database\Seeders\ContractSeeder;
use Database\Seeders\ContractTypeSeeder;
use Database\Seeders\PersonnelSeeder;
use Database\Seeders\PersonnelTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_personnel_have_idempotent_active_contracts_covering_scheduled_dates(): void
    {
        $this->seed([
            PersonnelTypeSeeder::class,
            PersonnelSeeder::class,
            ContractTypeSeeder::class,
            ContractSeeder::class,
        ]);
        $this->seed(ContractSeeder::class);

        $this->assertDatabaseCount('contracts', 2);
        $this->assertDatabaseHas('contracts', [
            'start_date' => '2026-01-01',
            'end_date' => null,
            'status' => Contract::STATUS_ACTIVE,
        ]);
        $this->assertSame(2, Contract::active()
            ->whereDate('start_date', '<=', '2026-10-13')
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', '2026-10-13');
            })
            ->count());
    }
}
