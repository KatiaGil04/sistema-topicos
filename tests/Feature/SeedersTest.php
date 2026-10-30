<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Contract;
use App\Models\DriverProfile;
use App\Models\Personnel;
use App\Models\Vacation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_populate_personnel_contracts_attendances_and_vacations(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        // 1. Verificar personal y perfiles de conductor
        $this->assertGreaterThanOrEqual(10, Personnel::count());
        $this->assertGreaterThanOrEqual(3, DriverProfile::count());

        // 2. Verificar contratos y que los temporales terminen en diciembre
        $contracts = Contract::all();
        $this->assertGreaterThanOrEqual(10, $contracts->count());

        $temporalActiveContracts = Contract::active()
            ->whereNotNull('end_date')
            ->get();

        $this->assertNotEmpty($temporalActiveContracts);
        foreach ($temporalActiveContracts as $contract) {
            $this->assertSame(12, (int) $contract->end_date->month);
            $this->assertTrue($contract->end_date->gte(today()));
        }

        // El comando de expiración no debe dar de baja ningún contrato vigente
        $this->artisan('contracts:expire')->expectsOutput('Contratos dados de baja: 0');

        // 3. Verificar asistencias y turnos
        $this->assertGreaterThanOrEqual(8, Attendance::count());

        // 4. Verificar vacaciones y elegibilidad
        $this->assertGreaterThanOrEqual(3, Vacation::count());
        $this->assertTrue(Vacation::where('status', Vacation::STATUS_APPROVED)->exists());
        $this->assertTrue(Vacation::where('status', Vacation::STATUS_PENDING)->exists());
        $this->assertTrue(Vacation::where('status', Vacation::STATUS_REJECTED)->exists());
    }
}
