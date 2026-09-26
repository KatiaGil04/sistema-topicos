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
        // 1. Operación Lista para Iniciar (Asistencia completa)
        $op1 = Operation::create([
            'code' => 'OP-2026-0001',
            'date' => today(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Zona Norte - Sector 1',
            'route_name' => 'Ruta N1: Av. Central - Casco Antiguo',
            'vehicle' => 'Camión Compactador #04 (GH-402)',
            'vehicle_status' => 'disponible',
            'status' => 'PROGRAMADA',
            'scheduled_start_time' => '06:00',
            'scheduled_end_time' => '14:00',
            'notes' => 'Recorrido regular de recolección de residuos domiciliarios.',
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

        // 2. Operación EN RECORRIDO (Para monitoreo y pantalla móvil de recorrido en curso)
        $op2 = Operation::create([
            'code' => 'OP-2026-0002',
            'date' => today(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Zona Sur - Sector 4',
            'route_name' => 'Ruta S2: Mercados y Avenidas Principales',
            'vehicle' => 'Camión Compactador #07 (GH-510)',
            'vehicle_status' => 'disponible',
            'status' => 'EN_RECORRIDO',
            'scheduled_start_time' => '06:00',
            'scheduled_end_time' => '14:00',
            'real_start_time' => now()->subHours(2)->subMinutes(15),
            'compacted_count' => 18,
            'notes' => 'Ruta con alta generación en zonas comerciales.',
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

        // Puntos GPS para monitoreo
        OperationGpsPoint::create([
            'operation_id' => $op2->id,
            'latitude' => -12.046374,
            'longitude' => -77.042793,
            'speed' => 22.5,
            'recorded_at' => now()->subMinutes(15),
        ]);
        OperationGpsPoint::create([
            'operation_id' => $op2->id,
            'latitude' => -12.049120,
            'longitude' => -77.045300,
            'speed' => 18.0,
            'recorded_at' => now()->subMinutes(5),
        ]);
        OperationGpsPoint::create([
            'operation_id' => $op2->id,
            'latitude' => -12.051500,
            'longitude' => -77.047800,
            'speed' => 15.2,
            'recorded_at' => now(),
        ]);

        // 3. Operación con Faltante para probar semáforo y sustitución
        $op3 = Operation::create([
            'code' => 'OP-2026-0003',
            'date' => today(),
            'shift' => 'Mañana (06:00 - 14:00)',
            'zone' => 'Centro Histórico',
            'route_name' => 'Ruta C1: Plazas y Jirón Comercial',
            'vehicle' => 'Camión Auxiliar #02 (GH-112)',
            'vehicle_status' => 'disponible',
            'status' => 'PROGRAMADA',
            'scheduled_start_time' => '07:00',
            'scheduled_end_time' => '15:00',
            'notes' => 'Requiere atención a la asistencia del personal.',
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
            'notes' => 'Sin comunicación previa.',
        ]);

        // 4. Operación con Vehículo en mantenimiento
        Operation::create([
            'code' => 'OP-2026-0004',
            'date' => today(),
            'shift' => 'Tarde (14:00 - 22:00)',
            'zone' => 'Zona Este - Sector 3',
            'route_name' => 'Ruta E1: Vía Evitamiento y Colectoras',
            'vehicle' => 'Camión Compactador #09 (GH-901)',
            'vehicle_status' => 'en_mantenimiento',
            'status' => 'PROGRAMADA',
            'scheduled_start_time' => '14:00',
            'scheduled_end_time' => '22:00',
            'notes' => 'Vehículo programado para cambio de aceite.',
        ]);

        // 5. Operación FINALIZADA
        $op5 = Operation::create([
            'code' => 'OP-2026-0005',
            'date' => today(),
            'shift' => 'Noche (22:00 - 06:00)',
            'zone' => 'Zona Norte - Sector 2',
            'route_name' => 'Ruta N2: Avenidas Industriales',
            'vehicle' => 'Camión Compactador #03 (GH-330)',
            'vehicle_status' => 'disponible',
            'status' => 'FINALIZADA',
            'scheduled_start_time' => '22:00',
            'scheduled_end_time' => '06:00',
            'real_start_time' => now()->subHours(10),
            'real_end_time' => now()->subHours(3),
            'compacted_count' => 32,
            'notes' => 'Recorrido culminado satisfactoriamente sin novedades.',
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
