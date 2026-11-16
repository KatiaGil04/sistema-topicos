<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\ChangeReason;
use App\Models\Incident;
use App\Models\IncidentHistory;
use App\Models\IncidentType;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationGpsPoint;
use App\Models\OperationSubstitution;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\Shift;
use App\Models\Vacation;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $groupA = PersonnelGroup::where('name', 'GRUPO A')->first();
        $groupB = PersonnelGroup::where('name', 'GRUPO B')->first();
        $groupC = PersonnelGroup::where('name', 'GRUPO C')->first();
        $groupD = PersonnelGroup::where('name', 'GRUPO D')->first();
        $groupE = PersonnelGroup::where('name', 'GRUPO E')->first();
        $groupF = PersonnelGroup::where('name', 'GRUPO F')->first();

        if (! $groupA || ! $groupB) {
            return;
        }

        // Limpiar operaciones antiguas sin grupo (creadas antes de vincular catálogos)
        Operation::whereNull('personnel_group_id')
            ->whereIn('code', ['OP-2026-0001', 'OP-2026-0002', 'OP-2026-0003', 'OP-2026-0004', 'OP-2026-0005'])
            ->delete();

        $shiftManana = Shift::where('name', 'like', '%Mañana%')->first() ?? $groupA->shift;
        $shiftTarde = Shift::where('name', 'like', '%Tarde%')->first() ?? $groupB->shift;
        $shiftNoche = Shift::where('name', 'like', '%Noche%')->first() ?? $shiftManana;

        $veh1 = Vehicle::where('code', 'VEH-001')->first() ?? $groupA->vehicle;
        $veh2 = Vehicle::where('code', 'VEH-002')->first() ?? $groupB->vehicle;
        $veh3 = Vehicle::where('code', 'VEH-003')->first() ?? $veh1;
        $veh4 = Vehicle::where('code', 'VEH-004')->first() ?? $veh2;
        $veh5 = Vehicle::where('code', 'VEH-005')->first() ?? $veh1;
        $veh6 = Vehicle::where('code', 'VEH-006')->first() ?? $veh3;
        $veh7 = Vehicle::where('code', 'VEH-007')->first() ?? $veh2;
        $veh8 = Vehicle::where('code', 'VEH-008')->first() ?? $veh1;

        $zoneMoshoqueque = Zone::where('name', 'like', '%Moshoqueque%')->first() ?? $groupA->zone;
        $zoneUrrunaga = Zone::where('name', 'like', '%Urrunaga%')->first() ?? $groupB->zone;
        $zoneAtusparia = Zone::where('name', 'like', '%Atusparia%')->first() ?? $zoneMoshoqueque;
        $zoneVillaHermosa = Zone::where('name', 'like', '%Villa Hermosa%')->first() ?? $zoneUrrunaga;
        $zoneCascoCentral = Zone::where('name', 'like', '%Casco Urbano%')->first() ?? $zoneMoshoqueque;
        $zoneSantaVictoria = Zone::where('name', 'like', '%Santa Victoria%')->first() ?? $zoneUrrunaga;

        // Conductores titulares y de retén
        $driverMiguel = Personnel::where('dni', '10293847')->first() ?? $groupA->driver;
        $driverMaria = Personnel::where('dni', '87654321')->first() ?? $groupB->driver;
        $driverCarlos = Personnel::where('dni', '45892147')->first() ?? $groupA->driver;
        $driverRoberto = Personnel::where('dni', '30458912')->first() ?? $driverCarlos;
        $driverCarrasco = Personnel::where('dni', '41122334')->first() ?? $driverMiguel;
        $driverMontenegro = Personnel::where('dni', '42233445')->first() ?? $driverMaria;
        $driverWalter = Personnel::where('dni', '43344556')->first() ?? $driverCarlos;
        $driverJavier = Personnel::where('dni', '44455667')->first() ?? $driverCarlos;
        $driverGuillermo = Personnel::where('dni', '45566778')->first() ?? $driverMiguel;

        // Ayudantes titulares y de retén
        $asstGomez = Personnel::where('dni', '20394857')->first() ?? $groupA->assistant1;
        $asstRamirez = Personnel::where('dni', '30495867')->first() ?? $groupA->assistant2;
        $asstHuaman = Personnel::where('dni', '71258963')->first() ?? $groupB->assistant1;
        $asstVargas = Personnel::where('dni', '48963214')->first() ?? $groupB->assistant2;
        $asstSilva = Personnel::where('dni', '72341905')->first() ?? $asstGomez;
        $asstFlores = Personnel::where('dni', '49015678')->first() ?? $asstGomez;
        $asstParedes = Personnel::where('dni', '50126789')->first() ?? $asstHuaman;
        $asstGutierrez = Personnel::where('dni', '51237890')->first() ?? $asstVargas;
        $asstAguilar = Personnel::where('dni', '52348901')->first() ?? $asstGomez;
        $asstBustamante = Personnel::where('dni', '71122334')->first() ?? $asstHuaman;
        $asstCastillo = Personnel::where('dni', '72233445')->first() ?? $asstVargas;
        $asstChonate = Personnel::where('dni', '73344556')->first() ?? $asstSilva;
        $asstMio = Personnel::where('dni', '74455667')->first() ?? $asstGomez;
        $asstSoplapuco = Personnel::where('dni', '75566778')->first() ?? $asstHuaman;
        $asstChavesta = Personnel::where('dni', '76677889')->first() ?? $asstVargas;
        $asstVasquez = Personnel::where('dni', '77788990')->first() ?? $asstSilva;

        // Motivos de cambio del catálogo (Avance 06)
        $reasonImprevistos = ChangeReason::where('name', 'IMPREVISTOS')->first();
        $reasonReprogramacion = ChangeReason::where('name', 'REPROGRAMACIÓN')->first();
        $reasonFaltaPersonal = ChangeReason::where('name', 'FALTA DE PERSONAL')->first();
        $reasonAveria = ChangeReason::where('name', 'AVERÍA DEL VEHÍCULO')->first();
        $reasonMantenimiento = ChangeReason::where('name', 'MANTENIMIENTO PREVENTIVO')->first();
        $reasonDescanso = ChangeReason::where('name', 'DESCANSO MÉDICO')->first();
        $reasonObras = ChangeReason::where('name', 'CIERRE DE VÍAS / OBRAS MUNICIPALES')->first() ?? $reasonReprogramacion;
        $reasonCambioTurno = ChangeReason::where('name', 'CAMBIO DE TURNO OPERATIVO')->first() ?? $reasonReprogramacion;

        $today = today();

        // 1. Vacación aprobada futura (fuera de los próximos 10 días para no bloquear pruebas inmediatas)
        if ($asstVasquez) {
            Vacation::updateOrCreate(
                [
                    'personnel_id' => $asstVasquez->id,
                    'start_date' => $today->copy()->addDays(20)->format('Y-m-d'),
                    'end_date' => $today->copy()->addDays(24)->format('Y-m-d'),
                ],
                [
                    'days_requested' => 5,
                    'status' => Vacation::STATUS_APPROVED,
                    'notes' => 'Vacaciones programadas de fin de mes.',
                    'reviewed_at' => now(),
                ]
            );
        }

        // 2. Sincronizar Asistencias de HOY para que el Dashboard muestre 3 Completas y 3 Incompletas (4 Faltantes)
        // y para que los conductores/ayudantes de retén salgan como "- Presente" en el Editor de Programación.
        $presentTodayPeople = array_filter([
            // Tripulantes presentes hoy
            $driverMiguel, $driverMaria, $driverCarlos, $driverCarrasco, $driverMontenegro,
            $asstGomez, $asstSilva, $asstHuaman, $asstVargas, $asstFlores,
            $asstGutierrez, $asstBustamante, $asstCastillo, $asstChonate,
            // Conductores de retén disponibles hoy con asistencia presente
            $driverWalter, $driverJavier, $driverGuillermo,
            // Ayudantes de retén disponibles hoy con asistencia presente
            $asstMio, $asstSoplapuco, $asstChavesta,
        ]);

        foreach ($presentTodayPeople as $person) {
            Attendance::updateOrCreate(
                [
                    'personnel_id' => $person->id,
                    'date' => $today->toDateString(),
                    'type' => Attendance::TYPE_ENTRY,
                ],
                [
                    'shift_id' => $shiftManana->id,
                    'time' => '05:52:00',
                    'status' => Attendance::STATUS_PRESENT,
                    'notes' => 'Asistencia puntual registrada en garita.',
                ]
            );
        }

        // Los 4 faltantes de HOY en las 3 tarjetas incompletas del Dashboard
        $absentTodayPeople = array_filter([
            $asstRamirez,   // Faltante en OP-2026-0047 (Zona Sur - Atusparia)
            $driverRoberto, // Conductor faltante en OP-2026-0048 (Zona Villa Hermosa)
            $asstParedes,   // Ayudante faltante en OP-2026-0048 (Zona Villa Hermosa)
            $asstAguilar,   // Ayudante faltante en OP-2026-0049 (Zona Casco Urbano Central)
        ]);

        foreach ($absentTodayPeople as $person) {
            Attendance::updateOrCreate(
                [
                    'personnel_id' => $person->id,
                    'date' => $today->toDateString(),
                    'type' => Attendance::TYPE_ENTRY,
                ],
                [
                    'shift_id' => $shiftManana->id,
                    'time' => '06:00:00',
                    'status' => Attendance::STATUS_ABSENT,
                    'notes' => 'Inasistencia reportada al inicio del turno para reemplazo en Dashboard.',
                ]
            );
        }

        // =========================================================================
        // A. OPERACIONES DE HOY (6 Programaciones en el Dashboard General)
        //    - 3 Programaciones Completas
        //    - 3 Programaciones Incompletas (Total: 4 Personal Faltante)
        // =========================================================================

        // HOY #1 (COMPLETA): Zona Mercado Moshoqueque — GRUPO A — Turno Mañana — VEH-001
        $opReprogramada = Operation::updateOrCreate(
            ['code' => 'OP-2026-0041'],
            [
                'personnel_group_id' => $groupA->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zoneMoshoqueque->name,
                'zone_id' => $zoneMoshoqueque->id,
                'route_name' => "Recorrido {$zoneMoshoqueque->name}",
                'vehicle' => "{$veh1->code} - {$veh1->plate}",
                'vehicle_id' => $veh1->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_RESCHEDULED,
                'scheduled_start_time' => '06:00',
                'scheduled_end_time' => '14:00',
                'notes' => 'Reprogramación matutina con cuadrilla completa y unidad operativa.',
            ]
        );
        $this->seedCrew($opReprogramada, [
            [$driverMiguel, 'Conductor', 'asistio'],
            [$asstGomez, 'Ayudante', 'asistio'],
            [$asstSilva, 'Ayudante', 'asistio'],
        ]);

        // HOY #2 (COMPLETA - EN RECORRIDO): Zona Urrunaga Norte — GRUPO B — Turno Tarde — VEH-002
        $opEnRecorrido = Operation::updateOrCreate(
            ['code' => 'OP-2026-0042'],
            [
                'personnel_group_id' => $groupB->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zoneUrrunaga->name,
                'zone_id' => $zoneUrrunaga->id,
                'route_name' => "Recorrido {$zoneUrrunaga->name}",
                'vehicle' => "{$veh2->code} - {$veh2->plate}",
                'vehicle_id' => $veh2->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_IN_PROGRESS,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'real_start_time' => now()->subMinutes(45),
                'compacted_count' => 6,
                'notes' => 'Operación iniciada puntualmente. En pleno recorrido por el sector norte.',
            ]
        );
        $this->seedCrew($opEnRecorrido, [
            [$driverMaria, 'Conductor', 'asistio'],
            [$asstHuaman, 'Ayudante', 'asistio'],
            [$asstVargas, 'Ayudante', 'asistio'],
        ]);

        // HOY #3 (COMPLETA): Zona Santa Victoria — GRUPO E — Turno Mañana — VEH-005
        $opCompleta3 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0046'],
            [
                'personnel_group_id' => $groupE?->id ?? $groupA->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zoneSantaVictoria->name,
                'zone_id' => $zoneSantaVictoria->id,
                'route_name' => "Recorrido {$zoneSantaVictoria->name}",
                'vehicle' => "{$veh5->code} - {$veh5->plate}",
                'vehicle_id' => $veh5->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_SCHEDULED,
                'scheduled_start_time' => '06:00',
                'scheduled_end_time' => '14:00',
                'notes' => 'Cuadrilla completa verificada en base, lista para despacho.',
            ]
        );
        $this->seedCrew($opCompleta3, [
            [$driverCarrasco, 'Conductor', 'asistio'],
            [$asstBustamante, 'Ayudante', 'asistio'],
            [$asstCastillo, 'Ayudante', 'asistio'],
        ]);

        // HOY #4 (INCOMPLETA - 1 Ayudante Faltante): Zona Sur - Atusparia — GRUPO C — Turno Noche — VEH-003
        $opIncompleta1 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0047'],
            [
                'personnel_group_id' => $groupC?->id ?? $groupA->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftNoche->name} ({$shiftNoche->start_time} - {$shiftNoche->end_time})",
                'shift_id' => $shiftNoche->id,
                'zone' => $zoneAtusparia->name,
                'zone_id' => $zoneAtusparia->id,
                'route_name' => "Recorrido {$zoneAtusparia->name}",
                'vehicle' => "{$veh3->code} - {$veh3->plate}",
                'vehicle_id' => $veh3->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_SCHEDULED,
                'scheduled_start_time' => '22:00',
                'scheduled_end_time' => '06:00',
                'notes' => 'Falta 1 ayudante en cuadrilla. Disponible para reemplazo desde el botón Ver Detalles del Dashboard.',
            ]
        );
        $this->seedCrew($opIncompleta1, [
            [$driverCarlos, 'Conductor', 'asistio'],
            [$asstFlores, 'Ayudante', 'asistio'],
            [$asstRamirez, 'Ayudante', 'falto'],
        ]);

        // HOY #5 (INCOMPLETA - 2 Faltantes: 1 Conductor + 1 Ayudante): Zona Villa Hermosa — GRUPO D — Turno Tarde — VEH-004
        $opIncompleta2 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0048'],
            [
                'personnel_group_id' => $groupD?->id ?? $groupB->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zoneVillaHermosa->name,
                'zone_id' => $zoneVillaHermosa->id,
                'route_name' => "Recorrido {$zoneVillaHermosa->name}",
                'vehicle' => "{$veh4->code} - {$veh4->plate}",
                'vehicle_id' => $veh4->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_SCHEDULED,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'notes' => 'Conductor y primer ayudante no registraron asistencia. Listo para reemplazo en el Editor del Dashboard.',
            ]
        );
        $this->seedCrew($opIncompleta2, [
            [$driverRoberto, 'Conductor', 'falto'],
            [$asstParedes, 'Ayudante', 'falto'],
            [$asstGutierrez, 'Ayudante', 'asistio'],
        ]);

        // HOY #6 (INCOMPLETA - 1 Ayudante Faltante): Zona Casco Urbano Central — GRUPO F — Turno Noche — VEH-006
        $opIncompleta3 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0049'],
            [
                'personnel_group_id' => $groupF?->id ?? $groupC?->id ?? $groupA->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftNoche->name} ({$shiftNoche->start_time} - {$shiftNoche->end_time})",
                'shift_id' => $shiftNoche->id,
                'zone' => $zoneCascoCentral->name,
                'zone_id' => $zoneCascoCentral->id,
                'route_name' => "Recorrido Nocturno {$zoneCascoCentral->name}",
                'vehicle' => "{$veh6->code} - {$veh6->plate}",
                'vehicle_id' => $veh6->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_SCHEDULED,
                'scheduled_start_time' => '22:00',
                'scheduled_end_time' => '06:00',
                'notes' => 'Falta confirmar reemplazo de un ayudante para el turno nocturno.',
            ]
        );
        $this->seedCrew($opIncompleta3, [
            [$driverMontenegro, 'Conductor', 'asistio'],
            [$asstChonate, 'Ayudante', 'asistio'],
            [$asstAguilar, 'Ayudante', 'falto'],
        ]);

        // =========================================================================
        // B. PROGRAMACIONES FUTURAS (PRÓXIMOS 14 DÍAS) PARA PROBAR CAMBIO MASIVO
        // =========================================================================
        $futureScheduleTemplates = [
            // Plantilla 0: GRUPO A - Mañana - Moshoqueque - VEH-001
            [
                'group' => $groupA,
                'shift' => $shiftManana,
                'zone' => $zoneMoshoqueque,
                'vehicle' => $veh1,
                'start' => '06:00',
                'end' => '14:00',
                'crew' => [
                    [$driverMiguel, 'Conductor', 'asistio'],
                    [$asstGomez, 'Ayudante', 'asistio'],
                    [$asstSilva, 'Ayudante', 'asistio'],
                ],
            ],
            // Plantilla 1: GRUPO B - Tarde - Urrunaga - VEH-002
            [
                'group' => $groupB,
                'shift' => $shiftTarde,
                'zone' => $zoneUrrunaga,
                'vehicle' => $veh2,
                'start' => '14:00',
                'end' => '22:00',
                'crew' => [
                    [$driverMaria, 'Conductor', 'asistio'],
                    [$asstHuaman, 'Ayudante', 'asistio'],
                    [$asstVargas, 'Ayudante', 'asistio'],
                ],
            ],
            // Plantilla 2: GRUPO C - Mañana - Atusparia - VEH-003
            [
                'group' => $groupC ?? $groupA,
                'shift' => $shiftManana,
                'zone' => $zoneAtusparia,
                'vehicle' => $veh3,
                'start' => '06:00',
                'end' => '14:00',
                'crew' => [
                    [$driverCarlos, 'Conductor', 'asistio'],
                    [$asstFlores, 'Ayudante', 'asistio'],
                    [$asstRamirez, 'Ayudante', 'asistio'],
                ],
            ],
            // Plantilla 3: GRUPO D - Tarde - Villa Hermosa - VEH-004
            [
                'group' => $groupD ?? $groupB,
                'shift' => $shiftTarde,
                'zone' => $zoneVillaHermosa,
                'vehicle' => $veh4,
                'start' => '14:00',
                'end' => '22:00',
                'crew' => [
                    [$driverRoberto, 'Conductor', 'asistio'],
                    [$asstParedes, 'Ayudante', 'asistio'],
                    [$asstGutierrez, 'Ayudante', 'asistio'],
                ],
            ],
            // Plantilla 4: GRUPO E - Mañana - Santa Victoria - VEH-005
            [
                'group' => $groupE ?? $groupA,
                'shift' => $shiftManana,
                'zone' => $zoneSantaVictoria,
                'vehicle' => $veh5,
                'start' => '06:00',
                'end' => '14:00',
                'crew' => [
                    [$driverCarrasco, 'Conductor', 'asistio'],
                    [$asstBustamante, 'Ayudante', 'asistio'],
                    [$asstCastillo, 'Ayudante', 'asistio'],
                ],
            ],
            // Plantilla 5: GRUPO F - Noche - Casco Urbano Central - VEH-006
            [
                'group' => $groupF ?? $groupB,
                'shift' => $shiftNoche,
                'zone' => $zoneCascoCentral,
                'vehicle' => $veh6,
                'start' => '22:00',
                'end' => '06:00',
                'crew' => [
                    [$driverMontenegro, 'Conductor', 'asistio'],
                    [$asstChonate, 'Ayudante', 'asistio'],
                    [$asstAguilar, 'Ayudante', 'asistio'],
                ],
            ],
        ];

        $opCounter = 50;
        for ($dayOffset = 1; $dayOffset <= 10; $dayOffset++) {
            $targetDate = $today->copy()->addDays($dayOffset)->format('Y-m-d');

            // Programar 3 grupos por día en 3 turnos distintos (Mañana, Tarde y Noche) para evitar cruces de horario en Cambio Masivo
            $indices = $dayOffset % 2 === 1 ? [0, 1, 5] : [2, 3, 5];

            foreach ($indices as $tplIdx) {
                $tpl = $futureScheduleTemplates[$tplIdx];
                $code = sprintf('OP-2026-%04d', $opCounter++);

                $futureOp = Operation::updateOrCreate(
                    ['code' => $code],
                    [
                        'personnel_group_id' => $tpl['group']->id,
                        'date' => $targetDate,
                        'shift' => "{$tpl['shift']->name} ({$tpl['shift']->start_time} - {$tpl['shift']->end_time})",
                        'shift_id' => $tpl['shift']->id,
                        'zone' => $tpl['zone']->name,
                        'zone_id' => $tpl['zone']->id,
                        'route_name' => "Recorrido {$tpl['zone']->name}",
                        'vehicle' => "{$tpl['vehicle']->code} - {$tpl['vehicle']->plate}",
                        'vehicle_id' => $tpl['vehicle']->id,
                        'vehicle_status' => 'disponible',
                        'status' => Operation::STATUS_SCHEDULED,
                        'scheduled_start_time' => $tpl['start'],
                        'scheduled_end_time' => $tpl['end'],
                        'notes' => 'Programación regular generada para pruebas de Cambio Masivo.',
                    ]
                );

                $this->seedCrew($futureOp, $tpl['crew']);
            }
        }

        // =========================================================================
        // C. OPERACIONES HISTÓRICAS (AYER Y DÍAS ANTERIORES)
        // =========================================================================

        // AYER #1: FINALIZADA
        $opFinalizada1 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0040'],
            [
                'personnel_group_id' => $groupA->id,
                'date' => $today->copy()->subDay()->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zoneMoshoqueque->name,
                'zone_id' => $zoneMoshoqueque->id,
                'route_name' => "Recorrido {$zoneMoshoqueque->name}",
                'vehicle' => "{$veh1->code} - {$veh1->plate}",
                'vehicle_id' => $veh1->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_FINISHED,
                'scheduled_start_time' => '06:00',
                'scheduled_end_time' => '14:00',
                'real_start_time' => $today->copy()->subDay()->setTime(6, 3),
                'real_end_time' => $today->copy()->subDay()->setTime(13, 52),
                'compacted_count' => 8,
                'notes' => 'Recorrido concluido con éxito y descarga en relleno sanitario.',
            ]
        );
        $this->seedCrew($opFinalizada1, [
            [$driverMiguel, 'Conductor', 'asistio'],
            [$asstGomez, 'Ayudante', 'asistio'],
            [$asstRamirez, 'Ayudante', 'asistio'],
        ]);

        // AYER #2: FINALIZADA CON CAMBIOS PREVIOS
        $opFinalizada2 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0038'],
            [
                'personnel_group_id' => $groupB->id,
                'date' => $today->copy()->subDay()->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zoneUrrunaga->name,
                'zone_id' => $zoneUrrunaga->id,
                'route_name' => "Recorrido {$zoneUrrunaga->name}",
                'vehicle' => "{$veh2->code} - {$veh2->plate}",
                'vehicle_id' => $veh2->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_FINISHED,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'real_start_time' => $today->copy()->subDay()->setTime(14, 5),
                'real_end_time' => $today->copy()->subDay()->setTime(21, 50),
                'compacted_count' => 7,
                'notes' => 'Servicio vespertino completado al 100%.',
            ]
        );
        $this->seedCrew($opFinalizada2, [
            [$driverMaria, 'Conductor', 'asistio'],
            [$asstHuaman, 'Ayudante', 'asistio'],
            [$asstVargas, 'Ayudante', 'asistio'],
        ]);

        // ANTEAYER #1: CANCELADA
        $opCancelada = Operation::updateOrCreate(
            ['code' => 'OP-2026-0039'],
            [
                'personnel_group_id' => $groupB->id,
                'date' => $today->copy()->subDays(2)->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zoneUrrunaga->name,
                'zone_id' => $zoneUrrunaga->id,
                'route_name' => "Recorrido {$zoneUrrunaga->name}",
                'vehicle' => "{$veh2->code} - {$veh2->plate}",
                'vehicle_id' => $veh2->id,
                'vehicle_status' => 'en_mantenimiento',
                'status' => Operation::STATUS_CANCELLED,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'notes' => 'Servicio suspendido preventivamente por mantenimiento mayor en vía de acceso.',
            ]
        );
        $this->seedCrew($opCancelada, [
            [$driverMaria, 'Conductor', 'asistio'],
        ]);

        // HACE 3 DÍAS: FINALIZADA (Zona Sur - Atusparia)
        $opHist3 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0037'],
            [
                'personnel_group_id' => $groupC?->id ?? $groupA->id,
                'date' => $today->copy()->subDays(3)->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zoneAtusparia->name,
                'zone_id' => $zoneAtusparia->id,
                'route_name' => "Recorrido {$zoneAtusparia->name}",
                'vehicle' => "{$veh3->code} - {$veh3->plate}",
                'vehicle_id' => $veh3->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_FINISHED,
                'scheduled_start_time' => '06:00',
                'scheduled_end_time' => '14:00',
                'real_start_time' => $today->copy()->subDays(3)->setTime(6, 0),
                'real_end_time' => $today->copy()->subDays(3)->setTime(13, 55),
                'compacted_count' => 9,
                'notes' => 'Operación completada tras cambio de turno.',
            ]
        );
        $this->seedCrew($opHist3, [
            [$driverCarlos, 'Conductor', 'asistio'],
            [$asstFlores, 'Ayudante', 'asistio'],
            [$asstRamirez, 'Ayudante', 'asistio'],
        ]);

        // HACE 4 DÍAS: FINALIZADA (Zona Villa Hermosa)
        $opHist4 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0036'],
            [
                'personnel_group_id' => $groupD?->id ?? $groupB->id,
                'date' => $today->copy()->subDays(4)->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zoneVillaHermosa->name,
                'zone_id' => $zoneVillaHermosa->id,
                'route_name' => "Recorrido {$zoneVillaHermosa->name}",
                'vehicle' => "{$veh4->code} - {$veh4->plate}",
                'vehicle_id' => $veh4->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_FINISHED,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'real_start_time' => $today->copy()->subDays(4)->setTime(14, 2),
                'real_end_time' => $today->copy()->subDays(4)->setTime(21, 58),
                'compacted_count' => 6,
                'notes' => 'Operación ejecutada con unidad de retén.',
            ]
        );
        $this->seedCrew($opHist4, [
            [$driverRoberto, 'Conductor', 'asistio'],
            [$asstParedes, 'Ayudante', 'asistio'],
            [$asstGutierrez, 'Ayudante', 'asistio'],
        ]);

        // =========================================================================
        // D. HISTORIAL DE CAMBIOS DE PROGRAMACIONES (15 Registros en Avance 06)
        //    Cubre los 4 tipos: Turno, Conductor, Ocupante y Vehículo
        // =========================================================================
        OperationSubstitution::whereIn('operation_id', [
            $opReprogramada->id,
            $opEnRecorrido->id,
            $opCompleta3->id,
            $opFinalizada1->id,
            $opFinalizada2->id,
            $opHist3->id,
            $opHist4->id,
        ])->delete();

        $substitutionsData = [
            // 1. Cambio de Turno (Hoy)
            [
                'operation_id' => $opReprogramada->id,
                'change_reason_id' => $reasonReprogramacion?->id,
                'type' => 'turno',
                'outgoing_resource' => 'Turno Mañana (06:00:00 - 14:00:00)',
                'incoming_resource' => 'Turno Tarde (14:00:00 - 22:00:00)',
                'reason' => $reasonReprogramacion?->name ?? 'REPROGRAMACIÓN',
                'description' => 'REPROGRAMACIÓN - Obras de pavimentación en el acceso principal de la municipalidad.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->setTime(5, 35),
            ],
            // 2. Cambio de Conductor (Hoy)
            [
                'operation_id' => $opReprogramada->id,
                'change_reason_id' => $reasonDescanso?->id,
                'type' => 'conductor',
                'outgoing_resource' => "{$driverCarlos->first_name} {$driverCarlos->last_name} ({$driverCarlos->dni})",
                'incoming_resource' => "{$driverMiguel->first_name} {$driverMiguel->last_name} ({$driverMiguel->dni})",
                'reason' => $reasonDescanso?->name ?? 'DESCANSO MÉDICO',
                'description' => 'DESCANSO MÉDICO - El conductor titular presentó certificado médico de 48 horas por EsSalud.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->setTime(5, 45),
            ],
            // 3. Cambio de Vehículo (Hoy)
            [
                'operation_id' => $opReprogramada->id,
                'change_reason_id' => $reasonMantenimiento?->id,
                'type' => 'vehiculo',
                'outgoing_resource' => "{$veh7->code} - {$veh7->plate}",
                'incoming_resource' => "{$veh1->code} - {$veh1->plate}",
                'reason' => $reasonMantenimiento?->name ?? 'MANTENIMIENTO PREVENTIVO',
                'description' => 'MANTENIMIENTO PREVENTIVO - Unidad ingresó a maestranza para revisión del sistema hidráulico.',
                'authorized_by' => 'Jefe de Mantenimiento',
                'substituted_at' => $today->copy()->setTime(5, 50),
            ],
            // 4. Cambio de Ocupante (Hoy)
            [
                'operation_id' => $opReprogramada->id,
                'change_reason_id' => $reasonFaltaPersonal?->id,
                'type' => 'ocupante',
                'outgoing_resource' => "{$asstRamirez->first_name} {$asstRamirez->last_name} ({$asstRamirez->dni})",
                'incoming_resource' => "{$asstSilva->first_name} {$asstSilva->last_name} ({$asstSilva->dni})",
                'reason' => $reasonFaltaPersonal?->name ?? 'FALTA DE PERSONAL',
                'description' => 'FALTA DE PERSONAL - Cobertura inmediata desde el Dashboard por inasistencia del ayudante titular.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->setTime(5, 55),
            ],
            // 5. Cambio de Turno (Hoy - Zona Santa Victoria)
            [
                'operation_id' => $opCompleta3->id,
                'change_reason_id' => $reasonObras?->id,
                'type' => 'turno',
                'outgoing_resource' => 'Turno Tarde (14:00:00 - 22:00:00)',
                'incoming_resource' => 'Turno Mañana (06:00:00 - 14:00:00)',
                'reason' => $reasonObras?->name ?? 'CIERRE DE VÍAS / OBRAS MUNICIPALES',
                'description' => 'CIERRE DE VÍAS / OBRAS MUNICIPALES - Adelanto de turno por cierre programado de Av. Santa Victoria.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->setTime(6, 10),
            ],
            // 6. Cambio de Vehículo (Hoy - Zona Urrunaga)
            [
                'operation_id' => $opEnRecorrido->id,
                'change_reason_id' => $reasonAveria?->id,
                'type' => 'vehiculo',
                'outgoing_resource' => "{$veh8->code} - {$veh8->plate}",
                'incoming_resource' => "{$veh2->code} - {$veh2->plate}",
                'reason' => $reasonAveria?->name ?? 'AVERÍA DEL VEHÍCULO',
                'description' => 'AVERÍA DEL VEHÍCULO - Cambio de unidad compactadora antes de iniciar el recorrido vespertino.',
                'authorized_by' => 'Ing. Supervisor de Operaciones',
                'substituted_at' => $today->copy()->setTime(13, 30),
            ],
            // 7. Cambio de Ocupante (Ayer)
            [
                'operation_id' => $opFinalizada1->id,
                'change_reason_id' => $reasonFaltaPersonal?->id,
                'type' => 'ocupante',
                'outgoing_resource' => "{$asstMio->first_name} {$asstMio->last_name} ({$asstMio->dni})",
                'incoming_resource' => "{$asstGomez->first_name} {$asstGomez->last_name} ({$asstGomez->dni})",
                'reason' => $reasonFaltaPersonal?->name ?? 'FALTA DE PERSONAL',
                'description' => 'FALTA DE PERSONAL - Asignación de personal disponible con asistencia confirmada.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->subDay()->setTime(6, 5),
            ],
            // 8. Cambio de Turno (Ayer)
            [
                'operation_id' => $opFinalizada1->id,
                'change_reason_id' => $reasonCambioTurno?->id,
                'type' => 'turno',
                'outgoing_resource' => 'Turno Noche (22:00:00 - 06:00:00)',
                'incoming_resource' => 'Turno Mañana (06:00:00 - 14:00:00)',
                'reason' => $reasonCambioTurno?->name ?? 'CAMBIO DE TURNO OPERATIVO',
                'description' => 'CAMBIO DE TURNO OPERATIVO - Priorización de recolección matutina en perímetro del mercado.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->subDay()->setTime(5, 40),
            ],
            // 9. Cambio de Conductor (Ayer - Turno Tarde)
            [
                'operation_id' => $opFinalizada2->id,
                'change_reason_id' => $reasonImprevistos?->id,
                'type' => 'conductor',
                'outgoing_resource' => "{$driverWalter->first_name} {$driverWalter->last_name} ({$driverWalter->dni})",
                'incoming_resource' => "{$driverMaria->first_name} {$driverMaria->last_name} ({$driverMaria->dni})",
                'reason' => $reasonImprevistos?->name ?? 'IMPREVISTOS',
                'description' => 'IMPREVISTOS - Relevo de conductor para cubrir ruta residencial de Urrunaga Norte.',
                'authorized_by' => 'Ing. Supervisor de Operaciones',
                'substituted_at' => $today->copy()->subDay()->setTime(13, 45),
            ],
            // 10. Cambio de Ocupante (Ayer - Turno Tarde)
            [
                'operation_id' => $opFinalizada2->id,
                'change_reason_id' => $reasonDescanso?->id,
                'type' => 'ocupante',
                'outgoing_resource' => "{$asstSoplapuco->first_name} {$asstSoplapuco->last_name} ({$asstSoplapuco->dni})",
                'incoming_resource' => "{$asstHuaman->first_name} {$asstHuaman->last_name} ({$asstHuaman->dni})",
                'reason' => $reasonDescanso?->name ?? 'DESCANSO MÉDICO',
                'description' => 'DESCANSO MÉDICO - Reemplazo de ayudante por atención médica programada.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->subDay()->setTime(13, 50),
            ],
            // 11. Cambio de Turno (Hace 3 días - Zona Atusparia)
            [
                'operation_id' => $opHist3->id,
                'change_reason_id' => $reasonReprogramacion?->id,
                'type' => 'turno',
                'outgoing_resource' => 'Turno Mañana (06:00:00 - 14:00:00)',
                'incoming_resource' => 'Turno Tarde (14:00:00 - 22:00:00)',
                'reason' => $reasonReprogramacion?->name ?? 'REPROGRAMACIÓN',
                'description' => 'REPROGRAMACIÓN - Cambio masivo de turno por campaña de limpieza distrital.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->subDays(3)->setTime(8, 15),
            ],
            // 12. Cambio de Vehículo (Hace 3 días - Zona Atusparia)
            [
                'operation_id' => $opHist3->id,
                'change_reason_id' => $reasonMantenimiento?->id,
                'type' => 'vehiculo',
                'outgoing_resource' => "{$veh6->code} - {$veh6->plate}",
                'incoming_resource' => "{$veh3->code} - {$veh3->plate}",
                'reason' => $reasonMantenimiento?->name ?? 'MANTENIMIENTO PREVENTIVO',
                'description' => 'MANTENIMIENTO PREVENTIVO - Cambio de neumáticos y calibración de frenos.',
                'authorized_by' => 'Jefe de Mantenimiento',
                'substituted_at' => $today->copy()->subDays(3)->setTime(8, 25),
            ],
            // 13. Cambio de Conductor (Hace 4 días - Zona Villa Hermosa)
            [
                'operation_id' => $opHist4->id,
                'change_reason_id' => $reasonFaltaPersonal?->id,
                'type' => 'conductor',
                'outgoing_resource' => "{$driverJavier->first_name} {$driverJavier->last_name} ({$driverJavier->dni})",
                'incoming_resource' => "{$driverRoberto->first_name} {$driverRoberto->last_name} ({$driverRoberto->dni})",
                'reason' => $reasonFaltaPersonal?->name ?? 'FALTA DE PERSONAL',
                'description' => 'FALTA DE PERSONAL - Sustitución de conductor desde bolsa de personal disponible.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->subDays(4)->setTime(13, 40),
            ],
            // 14. Cambio de Vehículo (Hace 4 días - Zona Villa Hermosa)
            [
                'operation_id' => $opHist4->id,
                'change_reason_id' => $reasonAveria?->id,
                'type' => 'vehiculo',
                'outgoing_resource' => "{$veh7->code} - {$veh7->plate}",
                'incoming_resource' => "{$veh4->code} - {$veh4->plate}",
                'reason' => $reasonAveria?->name ?? 'AVERÍA DEL VEHÍCULO',
                'description' => 'AVERÍA DEL VEHÍCULO - Sustitución por falla eléctrica en tablero de compactación.',
                'authorized_by' => 'Jefe de Mantenimiento',
                'substituted_at' => $today->copy()->subDays(4)->setTime(13, 55),
            ],
            // 15. Cambio de Ocupante (Hace 4 días - Zona Villa Hermosa)
            [
                'operation_id' => $opHist4->id,
                'change_reason_id' => $reasonImprevistos?->id,
                'type' => 'ocupante',
                'outgoing_resource' => "{$asstChavesta->first_name} {$asstChavesta->last_name} ({$asstChavesta->dni})",
                'incoming_resource' => "{$asstGutierrez->first_name} {$asstGutierrez->last_name} ({$asstGutierrez->dni})",
                'reason' => $reasonImprevistos?->name ?? 'IMPREVISTOS',
                'description' => 'IMPREVISTOS - Refuerzo de cuadrilla vespertina en Av. El Dorado.',
                'authorized_by' => 'Mg. Miguel Díaz Vidarte',
                'substituted_at' => $today->copy()->subDays(4)->setTime(14, 0),
            ],
        ];

        foreach ($substitutionsData as $subData) {
            OperationSubstitution::create($subData);
        }

        // =========================================================================
        // E. PUNTOS GPS E INCIDENCIAS DE DEMOSTRACIÓN
        // =========================================================================
        OperationGpsPoint::where('operation_id', $opEnRecorrido->id)->delete();
        OperationGpsPoint::create([
            'operation_id' => $opEnRecorrido->id,
            'latitude' => -6.764100,
            'longitude' => -79.840200,
            'speed' => 18.5,
            'recorded_at' => now()->subMinutes(10),
        ]);
        OperationGpsPoint::create([
            'operation_id' => $opEnRecorrido->id,
            'latitude' => -6.762800,
            'longitude' => -79.841400,
            'speed' => 15.2,
            'recorded_at' => now()->subMinutes(2),
        ]);

        $incTypeVias = IncidentType::where('name', 'like', '%Vía Bloqueada%')->first() ?? IncidentType::first();
        $incTypeMecanica = IncidentType::where('name', 'like', '%Falla Mecánica%')->first() ?? IncidentType::first();

        if ($incTypeVias) {
            $inc1 = Incident::updateOrCreate(
                ['code' => 'INC-2026-0001'],
                [
                    'incident_type_id' => $incTypeVias->id,
                    'operation_id' => $opEnRecorrido->id,
                    'urgency' => 'media',
                    'status' => 'en_atencion',
                    'zone' => $zoneUrrunaga->name,
                    'zone_id' => $zoneUrrunaga->id,
                    'vehicle' => "{$veh2->code} - {$veh2->plate}",
                    'vehicle_id' => $veh2->id,
                    'description' => 'Acumulación de desmonte y comercio ambulatorio obstruye acceso en esquina principal de la zona.',
                    'latitude' => -6.762800,
                    'longitude' => -79.841400,
                    'reported_at' => now()->subHour(),
                ]
            );

            IncidentHistory::firstOrCreate(
                ['incident_id' => $inc1->id, 'to_status' => 'en_atencion'],
                [
                    'from_status' => 'abierta',
                    'comment' => 'Se coordina con fiscalización municipal para despejar el tramo.',
                ]
            );
        }

        if ($incTypeMecanica) {
            $inc2 = Incident::updateOrCreate(
                ['code' => 'INC-2026-0002'],
                [
                    'incident_type_id' => $incTypeMecanica->id,
                    'operation_id' => $opReprogramada->id,
                    'urgency' => 'alta',
                    'status' => 'resuelta',
                    'zone' => $zoneMoshoqueque->name,
                    'zone_id' => $zoneMoshoqueque->id,
                    'vehicle' => "{$veh1->code} - {$veh1->plate}",
                    'vehicle_id' => $veh1->id,
                    'description' => 'Pérdida de presión en manguera hidráulica antes de iniciar el servicio matutino.',
                    'latitude' => -6.758500,
                    'longitude' => -79.839000,
                    'reported_at' => now()->subHours(4),
                    'resolved_at' => now()->subHours(3),
                    'resolution_notes' => 'Se procedió a sustituir la unidad por el vehículo operativo VEH-001.',
                ]
            );

            IncidentHistory::firstOrCreate(
                ['incident_id' => $inc2->id, 'to_status' => 'resuelta'],
                [
                    'from_status' => 'en_atencion',
                    'comment' => 'Unidad reemplazada oportunamente en maestranza.',
                ]
            );
        }
    }

    /**
     * @param  list<array{0: ?Personnel, 1: string, 2: string}>  $members
     */
    private function seedCrew(Operation $operation, array $members): void
    {
        $operation->crews()->delete();

        foreach ($members as [$person, $role, $attendanceStatus]) {
            if (! $person) {
                continue;
            }

            OperationCrew::create([
                'operation_id' => $operation->id,
                'personnel_id' => $person->id,
                'person_name' => "{$person->first_name} {$person->last_name}",
                'dni' => $person->dni,
                'role' => $role,
                'attendance_status' => $attendanceStatus,
                'is_active' => true,
            ]);
        }
    }
}
