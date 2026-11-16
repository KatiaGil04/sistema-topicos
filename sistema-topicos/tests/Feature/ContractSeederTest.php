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
        $contractsAfterFirstRun = Contract::count();

        // Volver a ejecutarlo no debe duplicar contratos (antes fallaba en SQLite).
        $this->seed(ContractSeeder::class);
        $this->assertGreaterThan(0, $contractsAfterFirstRun);
        $this->assertDatabaseCount('contracts', $contractsAfterFirstRun);

        // Hay personal con contrato indefinido (sin fecha de fin) activo.
        $this->assertDatabaseHas('contracts', [
            'end_date' => null,
            'status' => Contract::STATUS_ACTIVE,
        ]);

        // Los conductores usados en la programación (seeders de grupos) tienen
        // un contrato activo que cubre las fechas programadas del año en curso.
        $scheduledDate = now()->setMonth(10)->setDay(13)->toDateString();
        foreach (['87654321', '45892147'] as $dni) {
            $this->assertTrue(
                Contract::active()
                    ->whereHas('personnel', fn ($query) => $query->where('dni', $dni))
                    ->whereDate('start_date', '<=', $scheduledDate)
                    ->where(function ($query) use ($scheduledDate): void {
                        $query->whereNull('end_date')->orWhereDate('end_date', '>=', $scheduledDate);
                    })
                    ->exists(),
                "El personal con DNI {$dni} no tiene un contrato activo que cubra {$scheduledDate}."
            );
        }
    }
}
