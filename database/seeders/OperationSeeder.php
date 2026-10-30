<?php

namespace Database\Seeders;

use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationGpsPoint;
use Illuminate\Database\Seeder;

class OperationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Operation::query()->exists()) {
            return;
        }

        // 1. Operación Lista para Iniciar en José Leonardo Ortiz (Asistencia completa)
        $op1 = Operation::create([
            'code' => 'OP-2026-0001',
            'date' => today(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Sector Moshoqueque - JLO',
            'route_name' => 'Ruta 01: Mercado Mayorista Moshoqueque - Av. Kennedy',
            'vehicle' => 'Camión Compactador MDJLO #04 (EAG-402)',
            'vehicle_status' => 'disponible',
            'status' => 'PROGRAMADA',
            'scheduled_start_time' => '06:00',
            'scheduled_end_time' => '14:00',
            'notes' => 'Recolección prioritaria en perímetro del Mercado Moshoqueque y zonas comerciales.',
        ]);

        OperationCrew::create([
            'operation_id' => $op1->id,
            'person_name' => 'Carlos Mendoza Quispe',
            'dni' => '45892147',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op1->id,
            'person_name' => 'Jorge Huamán Castro',
            'dni' => '71258963',
            'role' => 'Ayudante 1',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op1->id,
            'person_name' => 'Manuel Vargas Díaz',
            'dni' => '48963214',
            'role' => 'Ayudante 2',
            'attendance_status' => 'asistio',
        ]);

        // 2. Operación EN RECORRIDO en JLO (Para monitoreo satelital en Chiclayo)
        $op2 = Operation::create([
            'code' => 'OP-2026-0002',
            'date' => today(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Urb. Urrunaga - JLO',
            'route_name' => 'Ruta 02: Av. México - Parque Principal JLO - Av. Sáenz Peña',
            'vehicle' => 'Camión Compactador MDJLO #07 (EAG-510)',
            'vehicle_status' => 'disponible',
            'status' => 'EN_RECORRIDO',
            'scheduled_start_time' => '06:00',
            'scheduled_end_time' => '14:00',
            'real_start_time' => now()->subHours(2)->subMinutes(15),
            'compacted_count' => 19,
            'notes' => 'Operación activa con ruta regular en cuadrantes residenciales de Urrunaga.',
        ]);

        OperationCrew::create([
            'operation_id' => $op2->id,
            'person_name' => 'Luis Alberto Morales',
            'dni' => '40215896',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op2->id,
            'person_name' => 'Pedro Sánchez Ramos',
            'dni' => '74125896',
            'role' => 'Ayudante 1',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op2->id,
            'person_name' => 'Raúl Flores Gómez',
            'dni' => '45632178',
            'role' => 'Ayudante 2',
            'attendance_status' => 'asistio',
        ]);

        // Puntos GPS en José Leonardo Ortiz, Chiclayo
        OperationGpsPoint::create([
            'operation_id' => $op2->id,
            'latitude' => -6.765800,
            'longitude' => -79.840900,
            'speed' => 20.5,
            'recorded_at' => now()->subMinutes(15),
        ]);
        OperationGpsPoint::create([
            'operation_id' => $op2->id,
            'latitude' => -6.763500,
            'longitude' => -79.841500,
            'speed' => 17.0,
            'recorded_at' => now()->subMinutes(5),
        ]);
        OperationGpsPoint::create([
            'operation_id' => $op2->id,
            'latitude' => -6.761200,
            'longitude' => -79.842100,
            'speed' => 14.8,
            'recorded_at' => now(),
        ]);

        // 3. Operación en Sector Atusparia (con alerta de personal para prueba de sustitución)
        $op3 = Operation::create([
            'code' => 'OP-2026-0003',
            'date' => today(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Sector Atusparia - JLO',
            'route_name' => 'Ruta 03: Av. Chiclayo - Cuadrante Atusparia',
            'vehicle' => 'Camión Auxiliar MDJLO #02 (EAG-112)',
            'vehicle_status' => 'disponible',
            'status' => 'PROGRAMADA',
            'scheduled_start_time' => '07:00',
            'scheduled_end_time' => '15:00',
            'notes' => 'Verificar cuadrilla antes de despachar a la Av. Chiclayo.',
        ]);

        OperationCrew::create([
            'operation_id' => $op3->id,
            'person_name' => 'Fernando Ruiz Palacios',
            'dni' => '41526374',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op3->id,
            'person_name' => 'Andrés Silva Paredes',
            'dni' => '70142589',
            'role' => 'Ayudante 1',
            'attendance_status' => 'falto',
            'notes' => 'Ausente sin aviso.',
        ]);

        // 4. Operación en Villa Hermosa (vehículo en mantenimiento preventivo)
        Operation::create([
            'code' => 'OP-2026-0004',
            'date' => today(),
            'shift' => 'Tarde (14:00 - 22:00)',
            'zone' => 'Sector Villa Hermosa - JLO',
            'route_name' => 'Ruta 04: Av. El Dorado - Villa Hermosa',
            'vehicle' => 'Camión Compactador MDJLO #09 (EAG-901)',
            'vehicle_status' => 'en_mantenimiento',
            'status' => 'PROGRAMADA',
            'scheduled_start_time' => '14:00',
            'scheduled_end_time' => '22:00',
            'notes' => 'Unidad en maestranza de JLO para mantenimiento de mangueras hidráulicas.',
        ]);

        // 5. Operación FINALIZADA en Casco Antiguo JLO
        $op5 = Operation::create([
            'code' => 'OP-2026-0005',
            'date' => today(),
            'shift' => 'Noche (22:00 - 06:00)',
            'zone' => 'Casco Urbano Central - JLO',
            'route_name' => 'Ruta 05: Av. Balta Norte - Av. Leguía',
            'vehicle' => 'Camión Compactador MDJLO #03 (EAG-330)',
            'vehicle_status' => 'disponible',
            'status' => 'FINALIZADA',
            'scheduled_start_time' => '22:00',
            'scheduled_end_time' => '06:00',
            'real_start_time' => now()->subHours(10),
            'real_end_time' => now()->subHours(3),
            'compacted_count' => 34,
            'notes' => 'Ruta nocturna completada sin observaciones.',
        ]);

        OperationCrew::create([
            'operation_id' => $op5->id,
            'person_name' => 'Tomás Aguilar Rojas',
            'dni' => '42589631',
            'role' => 'Conductor',
            'attendance_status' => 'asistio',
        ]);
        OperationCrew::create([
            'operation_id' => $op5->id,
            'person_name' => 'César Medina Soto',
            'dni' => '72365418',
            'role' => 'Ayudante 1',
            'attendance_status' => 'asistio',
        ]);
    }
}
