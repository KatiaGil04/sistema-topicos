<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ContractSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $temporalType = ContractType::where('name', 'Temporal')->first();
        $permanenteType = ContractType::where('name', 'Permanente')->first();
        $nombradoType = ContractType::where('name', 'Nombrado')->first();

        if (! $temporalType || ! $permanenteType || ! $nombradoType) {
            return;
        }

        // Año de referencia: toma el año actual para que las fechas en diciembre
        // coincidan con la duración del curso y no generen advertencias de expiración.
        $year = now()->year;

        // Buscamos personal por su DNI
        $personnel = Personnel::whereIn('dni', [
            '12345678', // Juan Carlos Pérez (Admin)
            '41238954', // Patricia Viviana Ramos (Admin)
            '87654321', // María Elena Gómez (Conductor)
            '45892147', // Carlos Alberto Mendoza (Conductor)
            '30458912', // Roberto Carlos Vega (Conductor)
            '71258963', // Jorge Luis Huamán (Ayudante)
            '48963214', // Manuel Antonio Vargas (Ayudante)
            '72341905', // Fernando Alonso Silva (Ayudante)
            '25684719', // Carmen Rosa Morales (Barrendero)
            '19842563', // Juana Mercedes Ortiz (Barrendero)
        ])->get()->keyBy('dni');

        if ($personnel->isEmpty()) {
            return;
        }

        $contracts = [
            // 1. Personal con contrato Nombrado / Permanente (habilitados para solicitar vacaciones)
            [
                'personnel_dni' => '12345678',
                'contract_type_id' => $nombradoType->id,
                'start_date' => Carbon::create($year - 2, 1, 15)->toDateString(),
                'end_date' => null,
                'salary' => 3500.00,
                'trial_period' => 'Superado',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '41238954',
                'contract_type_id' => $permanenteType->id,
                'start_date' => Carbon::create($year - 1, 2, 1)->toDateString(),
                'end_date' => null,
                'salary' => 3200.00,
                'trial_period' => 'Superado',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '71258963',
                'contract_type_id' => $permanenteType->id,
                'start_date' => Carbon::create($year - 1, 4, 1)->toDateString(),
                'end_date' => null,
                'salary' => 1600.00,
                'trial_period' => 'Superado',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '25684719',
                'contract_type_id' => $permanenteType->id,
                'start_date' => Carbon::create($year - 2, 6, 1)->toDateString(),
                'end_date' => null,
                'salary' => 1400.00,
                'trial_period' => 'Superado',
                'status' => Contract::STATUS_ACTIVE,
            ],

            // 2. Contratos temporales con fechas de término en DICIEMBRE (duración del curso)
            [
                'personnel_dni' => '87654321', // María Elena Gómez (Conductor)
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year, 1, 1)->toDateString(),
                'end_date' => Carbon::create($year, 12, 31)->toDateString(),
                'salary' => 2200.00,
                'trial_period' => '3 meses',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '45892147', // Carlos Alberto Mendoza (Conductor)
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year, 3, 1)->toDateString(),
                'end_date' => Carbon::create($year, 12, 31)->toDateString(),
                'salary' => 2500.00,
                'trial_period' => '3 meses',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '30458912', // Roberto Carlos Vega (Conductor)
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year, 5, 1)->toDateString(),
                'end_date' => Carbon::create($year, 12, 20)->toDateString(),
                'salary' => 2300.00,
                'trial_period' => '2 meses',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '48963214', // Manuel Antonio Vargas (Ayudante)
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year, 2, 1)->toDateString(),
                'end_date' => Carbon::create($year, 12, 31)->toDateString(),
                'salary' => 1500.00,
                'trial_period' => '1 mes',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '72341905', // Fernando Alonso Silva (Ayudante)
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year, 4, 1)->toDateString(),
                'end_date' => Carbon::create($year, 12, 15)->toDateString(),
                'salary' => 1500.00,
                'trial_period' => '1 mes',
                'status' => Contract::STATUS_ACTIVE,
            ],
            [
                'personnel_dni' => '19842563', // Juana Mercedes Ortiz (Barrendero)
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year, 6, 1)->toDateString(),
                'end_date' => Carbon::create($year, 12, 31)->toDateString(),
                'salary' => 1350.00,
                'trial_period' => '1 mes',
                'status' => Contract::STATUS_ACTIVE,
            ],

            // 3. Contrato histórico finalizado (inactivo) para tener registro de ejemplo
            [
                'personnel_dni' => '87654321', // Historial de María Elena
                'contract_type_id' => $temporalType->id,
                'start_date' => Carbon::create($year - 1, 1, 1)->toDateString(),
                'end_date' => Carbon::create($year - 1, 10, 31)->toDateString(),
                'salary' => 2000.00,
                'trial_period' => 'Superado',
                'status' => Contract::STATUS_INACTIVE,
            ],
        ];

        foreach ($contracts as $contractData) {
            $person = $personnel->get($contractData['personnel_dni']);
            if (! $person) {
                continue;
            }

            // whereDate en lugar de updateOrCreate: en SQLite las fechas se guardan como
            // "2026-01-01 00:00:00" y una comparación exacta con "2026-01-01" no encuentra
            // el registro, así que el seeder duplicaba contratos cada vez que se ejecutaba.
            $contract = Contract::query()
                ->where('personnel_id', $person->id)
                ->where('contract_type_id', $contractData['contract_type_id'])
                ->whereDate('start_date', $contractData['start_date'])
                ->first() ?? new Contract([
                    'personnel_id' => $person->id,
                    'contract_type_id' => $contractData['contract_type_id'],
                    'start_date' => $contractData['start_date'],
                ]);

            $contract->fill([
                'end_date' => $contractData['end_date'],
                'salary' => $contractData['salary'],
                'trial_period' => $contractData['trial_period'],
                'status' => $contractData['status'],
            ])->save();
        }
    }
}
