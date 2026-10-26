<?php

namespace Database\Seeders;

use App\Models\DriverProfile;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class PersonnelGroupSeeder extends Seeder
{
    public function run(): void
    {
        $driverType = PersonnelType::where('name', PersonnelType::DRIVER_NAME)->first();
        $assistantType = PersonnelType::where('name', 'Ayudante')->first();

        if (! $driverType || ! $assistantType) {
            return;
        }

        // Crear/obtener el personal emblemático mostrado en la guía de Avance 05 del Mg. Miguel Díaz Vidarte
        $driver = Personnel::updateOrCreate(
            ['dni' => '10293847'],
            [
                'personnel_type_id' => $driverType->id,
                'first_name' => 'Miguel',
                'last_name' => 'Díaz Vidarte',
                'birth_date' => '1980-04-15',
                'phone' => '978654321',
                'email' => 'miguel.diaz@usat.edu.pe',
                'password' => '123456',
                'address' => 'Av. San Josemaría Escrivá de Balaguer 855',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        DriverProfile::updateOrCreate(
            ['personnel_id' => $driver->id],
            [
                'license_number' => 'Q10293847',
                'license_category' => 'A-IIIc',
                'license_issue_date' => '2020-01-10',
                'license_expiration_date' => '2028-01-10',
            ]
        );

        $asst1 = Personnel::updateOrCreate(
            ['dni' => '20394857'],
            [
                'personnel_type_id' => $assistantType->id,
                'first_name' => 'Miguel',
                'last_name' => 'Gómez',
                'birth_date' => '1994-06-20',
                'phone' => '987123456',
                'email' => 'miguel.gomez@example.com',
                'password' => '123456',
                'address' => 'Calle Grau 520, Chiclayo',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        $asst2 = Personnel::updateOrCreate(
            ['dni' => '30495867'],
            [
                'personnel_type_id' => $assistantType->id,
                'first_name' => 'Fernando',
                'last_name' => 'Ramírez',
                'birth_date' => '1996-09-12',
                'phone' => '976543210',
                'email' => 'fernando.ramirez@example.com',
                'password' => '123456',
                'address' => 'Av. Bolognesi 340, Chiclayo',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        // Turnos
        $shiftManana = Shift::where('name', 'like', '%Mañana%')->first() ?? Shift::first();
        $shiftNoche = Shift::where('name', 'like', '%Noche%')->first() ?? Shift::latest()->first();

        // Vehículos
        $vehicle1 = Vehicle::where('code', 'VEH-001')->first() ?? Vehicle::first();
        $vehicle2 = Vehicle::where('code', 'VEH-002')->orWhere('code', 'VEH-004')->first() ?? Vehicle::latest()->first();

        // Zonas
        $zonePrueba = Zone::where('name', 'like', '%prueba%')->orWhere('name', 'like', '%Zona%')->first() ?? Zone::first();
        $zoneNorte = Zone::where('name', 'like', '%Norte%')->orWhere('name', 'like', '%Sector%')->first() ?? Zone::skip(1)->first() ?? $zonePrueba;
        $zoneSur = Zone::where('name', 'like', '%Sur%')->orWhere('name', 'like', '%Oeste%')->first() ?? Zone::skip(2)->first() ?? $zonePrueba;

        if (! $shiftManana || ! $vehicle1 || ! $zonePrueba) {
            return;
        }

        // GRUPO A (Página 1 de la guía)
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO A'],
            [
                'shift_id' => $shiftManana->id,
                'zone_id' => $zonePrueba->id,
                'vehicle_id' => $vehicle1->id,
                'driver_id' => $driver->id,
                'assistant1_id' => $asst1->id,
                'assistant2_id' => $asst2->id,
                'work_days' => ['lunes', 'miercoles', 'viernes', 'domingo'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO B (Página 1 de la guía)
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO B'],
            [
                'shift_id' => $shiftManana->id,
                'zone_id' => $zoneNorte?->id ?? $zonePrueba->id,
                'vehicle_id' => $vehicle1->id,
                'driver_id' => $driver->id,
                'assistant1_id' => $asst2->id,
                'assistant2_id' => $asst1->id,
                'work_days' => ['martes', 'jueves', 'sabado'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO C (Página 1 de la guía)
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO C'],
            [
                'shift_id' => $shiftNoche?->id ?? $shiftManana->id,
                'zone_id' => $zoneSur?->id ?? $zonePrueba->id,
                'vehicle_id' => $vehicle2?->id ?? $vehicle1->id,
                'driver_id' => $driver->id,
                'assistant1_id' => $asst2->id,
                'assistant2_id' => $asst1->id,
                'work_days' => ['lunes', 'miercoles', 'viernes', 'domingo'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );
    }
}
