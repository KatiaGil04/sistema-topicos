<?php

namespace Database\Seeders;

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

        if (! $groupA || ! $groupB) {
            return;
        }

        $shiftManana = Shift::where('name', 'like', '%Mañana%')->first() ?? $groupA->shift;
        $shiftTarde = Shift::where('name', 'like', '%Tarde%')->first() ?? $groupB->shift;
        $shiftNoche = Shift::where('name', 'like', '%Noche%')->first() ?? $shiftManana;

        $veh1 = Vehicle::where('code', 'VEH-001')->first() ?? $groupA->vehicle;
        $veh2 = Vehicle::where('code', 'VEH-002')->first() ?? $groupB->vehicle;
        $veh3 = Vehicle::where('code', 'VEH-003')->first() ?? $veh1;

        $zone1 = Zone::where('name', 'like', '%Moshoqueque%')->first() ?? $groupA->zone;
        $zone2 = Zone::where('name', 'like', '%Urrunaga%')->first() ?? $groupB->zone;

        $driverMiguel = Personnel::where('dni', '10293847')->first() ?? $groupA->driver;
        $driverMaria = Personnel::where('dni', '87654321')->first() ?? $groupB->driver;
        $driverCarlos = Personnel::where('dni', '45892147')->first() ?? $groupA->driver;

        $asstGomez = Personnel::where('dni', '20394857')->first() ?? $groupA->assistant1;
        $asstRamirez = Personnel::where('dni', '30495867')->first() ?? $groupA->assistant2;
        $asstHuaman = Personnel::where('dni', '71258963')->first() ?? $groupB->assistant1;
        $asstVargas = Personnel::where('dni', '48963214')->first() ?? $groupB->assistant2;
        $asstSilva = Personnel::where('dni', '72341905')->first() ?? $asstGomez;

        // 1. Vacación aprobada para probar la detección inteligente en Programación Masiva
        if ($asstRamirez) {
            Vacation::updateOrCreate(
                [
                    'personnel_id' => $asstRamirez->id,
                    'start_date' => '2026-11-02',
                    'end_date' => '2026-11-06',
                ],
                [
                    'days_requested' => 5,
                    'status' => Vacation::STATUS_APPROVED,
                    'notes' => 'Vacaciones anuales programadas.',
                    'reviewed_at' => now(),
                ]
            );
        }

        // Operaciones a generar para demostración de Avance 05
        $today = today();

        // 1. HOY (2026-10-27) - Turno Mañana: REPROGRAMADO (Con historial de sustitución)
        $opReprogramada = Operation::updateOrCreate(
            ['code' => 'OP-2026-0041'],
            [
                'personnel_group_id' => $groupA->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zone1->name,
                'zone_id' => $zone1->id,
                'route_name' => "Recorrido {$zone1->name}",
                'vehicle' => "{$veh2->code} - {$veh2->plate}",
                'vehicle_id' => $veh2->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_RESCHEDULED,
                'scheduled_start_time' => '06:00',
                'scheduled_end_time' => '14:00',
                'notes' => 'Reprogramación por descanso médico del conductor titular y mantenimiento de unidad VEH-001.',
            ]
        );

        $opReprogramada->crews()->delete();
        OperationCrew::create([
            'operation_id' => $opReprogramada->id,
            'person_name' => "{$driverCarlos->first_name} {$driverCarlos->last_name}",
            'dni' => $driverCarlos->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opReprogramada->id,
            'person_name' => "{$asstGomez->first_name} {$asstGomez->last_name}",
            'dni' => $asstGomez->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opReprogramada->id,
            'person_name' => "{$asstSilva->first_name} {$asstSilva->last_name}",
            'dni' => $asstSilva->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // Registrar bitácora de sustitución para mostrar en el modal "Ver Detalle del Grupo"
        $opReprogramada->substitutions()->delete();
        OperationSubstitution::create([
            'operation_id' => $opReprogramada->id,
            'type' => 'conductor',
            'outgoing_resource' => "{$driverMiguel->first_name} {$driverMiguel->last_name} ({$driverMiguel->dni})",
            'incoming_resource' => "{$driverCarlos->first_name} {$driverCarlos->last_name} ({$driverCarlos->dni})",
            'reason' => 'Descanso médico',
            'description' => 'El titular presentó descanso médico de 48 horas certificado por EsSalud.',
            'authorized_by' => 'Ing. Supervisor de Operaciones',
            'substituted_at' => $today->copy()->setTime(5, 45),
        ]);
        OperationSubstitution::create([
            'operation_id' => $opReprogramada->id,
            'type' => 'vehiculo',
            'outgoing_resource' => "{$veh1->code} - {$veh1->plate}",
            'incoming_resource' => "{$veh2->code} - {$veh2->plate}",
            'reason' => 'Mantenimiento preventivo',
            'description' => 'Unidad VEH-001 ingresó al taller para cambio de émbolos y mangueras hidráulicas.',
            'authorized_by' => 'Jefe de Mantenimiento',
            'substituted_at' => $today->copy()->setTime(5, 50),
        ]);

        // 2. HOY (2026-10-27) - Turno Tarde: EN RECORRIDO (Para demostrar monitoreo y avance en curso)
        $opEnRecorrido = Operation::updateOrCreate(
            ['code' => 'OP-2026-0042'],
            [
                'personnel_group_id' => $groupB->id,
                'date' => $today->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zone2->name,
                'zone_id' => $zone2->id,
                'route_name' => "Recorrido {$zone2->name}",
                'vehicle' => "{$veh1->code} - {$veh1->plate}",
                'vehicle_id' => $veh1->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_IN_PROGRESS,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'real_start_time' => now()->subMinutes(45),
                'compacted_count' => 4,
                'notes' => 'Operación iniciada puntualmente. En pleno recorrido por el sector norte.',
            ]
        );

        $opEnRecorrido->crews()->delete();
        OperationCrew::create([
            'operation_id' => $opEnRecorrido->id,
            'person_name' => "{$driverMaria->first_name} {$driverMaria->last_name}",
            'dni' => $driverMaria->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opEnRecorrido->id,
            'person_name' => "{$asstHuaman->first_name} {$asstHuaman->last_name}",
            'dni' => $asstHuaman->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opEnRecorrido->id,
            'person_name' => "{$asstVargas->first_name} {$asstVargas->last_name}",
            'dni' => $asstVargas->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // 3. MAÑANA (2026-10-28) - PROGRAMADA (GRUPO A, Turno Mañana)
        $opProg1 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0043'],
            [
                'personnel_group_id' => $groupA->id,
                'date' => $today->copy()->addDay()->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zone1->name,
                'zone_id' => $zone1->id,
                'route_name' => "Recorrido {$zone1->name}",
                'vehicle' => "{$veh1->code} - {$veh1->plate}",
                'vehicle_id' => $veh1->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_SCHEDULED,
                'scheduled_start_time' => '06:00',
                'scheduled_end_time' => '14:00',
            ]
        );
        $opProg1->crews()->delete();
        OperationCrew::create([
            'operation_id' => $opProg1->id,
            'person_name' => "{$driverMiguel->first_name} {$driverMiguel->last_name}",
            'dni' => $driverMiguel->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opProg1->id,
            'person_name' => "{$asstGomez->first_name} {$asstGomez->last_name}",
            'dni' => $asstGomez->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opProg1->id,
            'person_name' => "{$asstRamirez->first_name} {$asstRamirez->last_name}",
            'dni' => $asstRamirez->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // 4. PASADO MAÑANA (2026-10-29) - PROGRAMADA (GRUPO B, Turno Tarde)
        $opProg2 = Operation::updateOrCreate(
            ['code' => 'OP-2026-0044'],
            [
                'personnel_group_id' => $groupB->id,
                'date' => $today->copy()->addDays(2)->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zone2->name,
                'zone_id' => $zone2->id,
                'route_name' => "Recorrido {$zone2->name}",
                'vehicle' => "{$veh2->code} - {$veh2->plate}",
                'vehicle_id' => $veh2->id,
                'vehicle_status' => 'disponible',
                'status' => Operation::STATUS_SCHEDULED,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
            ]
        );
        $opProg2->crews()->delete();
        OperationCrew::create([
            'operation_id' => $opProg2->id,
            'person_name' => "{$driverMaria->first_name} {$driverMaria->last_name}",
            'dni' => $driverMaria->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opProg2->id,
            'person_name' => "{$asstHuaman->first_name} {$asstHuaman->last_name}",
            'dni' => $asstHuaman->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opProg2->id,
            'person_name' => "{$asstVargas->first_name} {$asstVargas->last_name}",
            'dni' => $asstVargas->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // 5. VIERNES (2026-10-30) - PROGRAMADA (GRUPO C, Turno Noche)
        if ($groupC) {
            $opProg3 = Operation::updateOrCreate(
                ['code' => 'OP-2026-0045'],
                [
                    'personnel_group_id' => $groupC->id,
                    'date' => $today->copy()->addDays(3)->format('Y-m-d'),
                    'shift' => "{$shiftNoche->name} ({$shiftNoche->start_time} - {$shiftNoche->end_time})",
                    'shift_id' => $shiftNoche->id,
                    'zone' => $zone1->name,
                    'zone_id' => $zone1->id,
                    'route_name' => "Recorrido Nocturno {$zone1->name}",
                    'vehicle' => "{$veh3->code} - {$veh3->plate}",
                    'vehicle_id' => $veh3->id,
                    'vehicle_status' => 'disponible',
                    'status' => Operation::STATUS_SCHEDULED,
                    'scheduled_start_time' => '22:00',
                    'scheduled_end_time' => '06:00',
                ]
            );
            $opProg3->crews()->delete();
            OperationCrew::create([
                'operation_id' => $opProg3->id,
                'person_name' => "{$driverCarlos->first_name} {$driverCarlos->last_name}",
                'dni' => $driverCarlos->dni,
                'role' => 'Conductor',
                'attendance_status' => 'asistio',
                'is_active' => true,
            ]);
            OperationCrew::create([
                'operation_id' => $opProg3->id,
                'person_name' => "{$asstSilva->first_name} {$asstSilva->last_name}",
                'dni' => $asstSilva->dni,
                'role' => 'Ayudante',
                'attendance_status' => 'asistio',
                'is_active' => true,
            ]);
            OperationCrew::create([
                'operation_id' => $opProg3->id,
                'person_name' => "{$asstRamirez->first_name} {$asstRamirez->last_name}",
                'dni' => $asstRamirez->dni,
                'role' => 'Ayudante',
                'attendance_status' => 'asistio',
                'is_active' => true,
            ]);
        }

        // 6. AYER (2026-10-26) - FINALIZADA (Demostración de estado finalizado)
        $opFinalizada = Operation::updateOrCreate(
            ['code' => 'OP-2026-0040'],
            [
                'personnel_group_id' => $groupA->id,
                'date' => $today->copy()->subDay()->format('Y-m-d'),
                'shift' => "{$shiftManana->name} ({$shiftManana->start_time} - {$shiftManana->end_time})",
                'shift_id' => $shiftManana->id,
                'zone' => $zone1->name,
                'zone_id' => $zone1->id,
                'route_name' => "Recorrido {$zone1->name}",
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
        $opFinalizada->crews()->delete();
        OperationCrew::create([
            'operation_id' => $opFinalizada->id,
            'person_name' => "{$driverMiguel->first_name} {$driverMiguel->last_name}",
            'dni' => $driverMiguel->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opFinalizada->id,
            'person_name' => "{$asstGomez->first_name} {$asstGomez->last_name}",
            'dni' => $asstGomez->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);
        OperationCrew::create([
            'operation_id' => $opFinalizada->id,
            'person_name' => "{$asstRamirez->first_name} {$asstRamirez->last_name}",
            'dni' => $asstRamirez->dni,
            'role' => 'Ayudante',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // 7. ANTEAYER (2026-10-25) - CANCELADA (Demostración de estado cancelado)
        $opCancelada = Operation::updateOrCreate(
            ['code' => 'OP-2026-0039'],
            [
                'personnel_group_id' => $groupB->id,
                'date' => $today->copy()->subDays(2)->format('Y-m-d'),
                'shift' => "{$shiftTarde->name} ({$shiftTarde->start_time} - {$shiftTarde->end_time})",
                'shift_id' => $shiftTarde->id,
                'zone' => $zone2->name,
                'zone_id' => $zone2->id,
                'route_name' => "Recorrido {$zone2->name}",
                'vehicle' => "{$veh2->code} - {$veh2->plate}",
                'vehicle_id' => $veh2->id,
                'vehicle_status' => 'en_mantenimiento',
                'status' => Operation::STATUS_CANCELLED,
                'scheduled_start_time' => '14:00',
                'scheduled_end_time' => '22:00',
                'notes' => 'Servicio suspendido preventivamente por alerta meteorológica y mantenimiento de vía de acceso.',
            ]
        );
        $opCancelada->crews()->delete();
        OperationCrew::create([
            'operation_id' => $opCancelada->id,
            'personnel_id' => $driverMaria->id,
            'person_name' => "{$driverMaria->first_name} {$driverMaria->last_name}",
            'dni' => $driverMaria->dni,
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
            'is_active' => true,
        ]);

        // Puntos GPS para la operación en recorrido (OP-2026-0042)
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

        // Incidencias de demostración conectadas a las operaciones, zonas y vehículos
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
                    'zone' => $zone2->name,
                    'zone_id' => $zone2->id,
                    'vehicle' => "{$veh1->code} - {$veh1->plate}",
                    'vehicle_id' => $veh1->id,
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
                    'zone' => $zone1->name,
                    'zone_id' => $zone1->id,
                    'vehicle' => "{$veh1->code} - {$veh1->plate}",
                    'vehicle_id' => $veh1->id,
                    'description' => 'Pérdida de presión en manguera hidráulica antes de iniciar el servicio matutino.',
                    'latitude' => -6.758500,
                    'longitude' => -79.839000,
                    'reported_at' => now()->subHours(4),
                    'resolved_at' => now()->subHours(3),
                    'resolution_notes' => 'Se procedió a sustituir la unidad VEH-001 por VEH-002.',
                ]
            );

            IncidentHistory::firstOrCreate(
                ['incident_id' => $inc2->id, 'to_status' => 'resuelta'],
                [
                    'from_status' => 'en_atencion',
                    'comment' => 'Unidad reemplazada por vehículo de retén VEH-002.',
                ]
            );
        }
    }
}
