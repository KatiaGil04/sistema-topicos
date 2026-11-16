<?php

namespace Database\Seeders;

use App\Models\Personnel;
use App\Models\Vacation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class VacationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Solo el personal con contrato activo Permanente o Nombrado es elegible para vacaciones
        $personnel = Personnel::eligibleForVacation()->get()->keyBy('dni');

        if ($personnel->isEmpty()) {
            return;
        }

        $year = now()->year;

        $vacations = [
            // 1. Solicitud Aprobada (descuenta días disponibles)
            [
                'personnel_dni' => '12345678', // Juan Carlos Pérez (Admin)
                'days_requested' => 7,
                'start_date' => Carbon::create($year, 11, 10)->toDateString(),
                'end_date' => Carbon::create($year, 11, 16)->toDateString(),
                'notes' => 'Vacaciones regulares aprobadas por jefatura de recursos humanos.',
                'status' => Vacation::STATUS_APPROVED,
                'reviewed_at' => now(),
            ],

            // 2. Solicitudes Pendientes en DICIEMBRE (el usuario puede probar los botones Aprobar / Rechazar)
            [
                'personnel_dni' => '25684719', // Carmen Rosa Morales (Barrendero)
                'days_requested' => 5,
                'start_date' => Carbon::create($year, 12, 10)->toDateString(),
                'end_date' => Carbon::create($year, 12, 14)->toDateString(),
                'notes' => 'Solicitud de descanso por festividades familiares de fin de año.',
                'status' => Vacation::STATUS_PENDING,
                'reviewed_at' => null,
            ],
            [
                'personnel_dni' => '41238954', // Patricia Viviana Ramos (Admin)
                'days_requested' => 10,
                'start_date' => Carbon::create($year, 12, 18)->toDateString(),
                'end_date' => Carbon::create($year, 12, 27)->toDateString(),
                'notes' => 'Vacaciones de fin de año con la familia.',
                'status' => Vacation::STATUS_PENDING,
                'reviewed_at' => null,
            ],

            // 3. Solicitud Rechazada (no descuenta días disponibles)
            [
                'personnel_dni' => '71258963', // Jorge Luis Huamán (Ayudante)
                'days_requested' => 6,
                'start_date' => Carbon::create($year, 9, 5)->toDateString(),
                'end_date' => Carbon::create($year, 9, 10)->toDateString(),
                'notes' => 'Solicitud no procedente por alta necesidad operativa en cuadrilla de recojo.',
                'status' => Vacation::STATUS_REJECTED,
                'reviewed_at' => Carbon::create($year, 9, 3, 10, 30, 0),
            ],
        ];

        foreach ($vacations as $data) {
            $person = $personnel->get($data['personnel_dni']);
            if (! $person) {
                continue;
            }

            Vacation::updateOrCreate(
                [
                    'personnel_id' => $person->id,
                    'start_date' => $data['start_date'],
                ],
                [
                    'days_requested' => $data['days_requested'],
                    'end_date' => $data['end_date'],
                    'notes' => $data['notes'],
                    'status' => $data['status'],
                    'reviewed_at' => $data['reviewed_at'],
                ]
            );
        }
    }
}
