<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Personnel;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $morningShift = Shift::where('name', 'Turno Mañana')->first();
        $afternoonShift = Shift::where('name', 'Turno Tarde')->first();

        if (! $morningShift || ! $afternoonShift) {
            return;
        }

        $personnel = Personnel::whereIn('dni', [
            '45892147', // Carlos Alberto Mendoza (Conductor)
            '87654321', // María Elena Gómez (Conductor)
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

        $today = today();
        $yesterday = today()->subDay();

        $attendances = [
            // Registros de HOY (Turno Mañana)
            [
                'personnel_dni' => '45892147', // Carlos Mendoza (Conductor)
                'shift_id' => $morningShift->id,
                'date' => $today->toDateString(),
                'time' => '05:55:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Ingreso puntual e inspección previa del vehículo.',
            ],
            [
                'personnel_dni' => '45892147',
                'shift_id' => $morningShift->id,
                'date' => $today->toDateString(),
                'time' => '14:05:00',
                'type' => Attendance::TYPE_EXIT,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Fin de turno y entrega de llaves.',
            ],
            [
                'personnel_dni' => '71258963', // Jorge Huamán (Ayudante)
                'shift_id' => $morningShift->id,
                'date' => $today->toDateString(),
                'time' => '05:58:30',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Ingreso de cuadrilla turno mañana.',
            ],
            [
                'personnel_dni' => '71258963',
                'shift_id' => $morningShift->id,
                'date' => $today->toDateString(),
                'time' => '14:02:15',
                'type' => Attendance::TYPE_EXIT,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Salida conforme de ruta.',
            ],
            [
                'personnel_dni' => '48963214', // Manuel Vargas (Ayudante)
                'shift_id' => $morningShift->id,
                'date' => $today->toDateString(),
                'time' => '06:00:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Ingreso puntual a labores.',
            ],
            [
                'personnel_dni' => '48963214',
                'shift_id' => $morningShift->id,
                'date' => $today->toDateString(),
                'time' => '14:00:00',
                'type' => Attendance::TYPE_EXIT,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Salida regular.',
            ],

            // Registros de HOY (Turno Tarde)
            [
                'personnel_dni' => '87654321', // María Elena Gómez (Conductor)
                'shift_id' => $afternoonShift->id,
                'date' => $today->toDateString(),
                'time' => '13:52:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Ingreso anticipado para verificación de combustible y neumáticos.',
            ],
            [
                'personnel_dni' => '72341905', // Fernando Alonso Silva (Ayudante)
                'shift_id' => $afternoonShift->id,
                'date' => $today->toDateString(),
                'time' => '14:00:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Ingreso asignado a ruta vespertina.',
            ],

            // Registros de AYER
            [
                'personnel_dni' => '30458912', // Roberto Carlos Vega (Conductor)
                'shift_id' => $afternoonShift->id,
                'date' => $yesterday->toDateString(),
                'time' => '14:12:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Tardanza justificada por tráfico en Av. Balta.',
            ],
            [
                'personnel_dni' => '30458912',
                'shift_id' => $afternoonShift->id,
                'date' => $yesterday->toDateString(),
                'time' => '22:04:00',
                'type' => Attendance::TYPE_EXIT,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Salida de turno tarde conforme.',
            ],
            [
                'personnel_dni' => '25684719', // Carmen Rosa Morales (Barrendero)
                'shift_id' => $morningShift->id,
                'date' => $yesterday->toDateString(),
                'time' => '05:50:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Ingreso al sector comercial Moshoqueque.',
            ],
            [
                'personnel_dni' => '25684719',
                'shift_id' => $morningShift->id,
                'date' => $yesterday->toDateString(),
                'time' => '14:01:00',
                'type' => Attendance::TYPE_EXIT,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => 'Salida normal de turno.',
            ],
            [
                'personnel_dni' => '19842563', // Juana Mercedes Ortiz (Barrendero)
                'shift_id' => $morningShift->id,
                'date' => $yesterday->toDateString(),
                'time' => '06:00:00',
                'type' => Attendance::TYPE_ENTRY,
                'status' => Attendance::STATUS_ABSENT,
                'notes' => 'Falta justificada con descanso médico presentado.',
            ],
        ];

        foreach ($attendances as $data) {
            $person = $personnel->get($data['personnel_dni']);
            if (! $person) {
                continue;
            }

            Attendance::updateOrCreate(
                [
                    'personnel_id' => $person->id,
                    'date' => $data['date'],
                    'type' => $data['type'],
                ],
                [
                    'shift_id' => $data['shift_id'],
                    'time' => $data['time'],
                    'status' => $data['status'],
                    'notes' => $data['notes'],
                ]
            );
        }
    }
}
