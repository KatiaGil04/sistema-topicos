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

        // 1. Conductor emblemático Mg. Miguel Díaz Vidarte
        $driver1 = Personnel::updateOrCreate(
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
            ['personnel_id' => $driver1->id],
            [
                'license_number' => 'Q10293847',
                'license_category' => 'A-IIIc',
                'license_issue_date' => '2020-01-10',
                'license_expiration_date' => '2028-01-10',
            ]
        );

        // 2. Conductora María Elena Gómez Ruiz
        $driver2 = Personnel::where('dni', '87654321')->first() ?? Personnel::updateOrCreate(
            ['dni' => '87654321'],
            [
                'personnel_type_id' => $driverType->id,
                'first_name' => 'María Elena',
                'last_name' => 'Gómez Ruiz',
                'birth_date' => '1995-08-22',
                'phone' => '912345678',
                'email' => 'maria.gomez@example.com',
                'password' => '123456',
                'address' => 'Jr. Las Flores 456',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        DriverProfile::updateOrCreate(
            ['personnel_id' => $driver2->id],
            [
                'license_number' => 'Q87654321',
                'license_category' => 'A-IIb',
                'license_issue_date' => '2022-03-15',
                'license_expiration_date' => '2027-03-15',
            ]
        );

        // 3. Conductor Carlos Alberto Mendoza Quispe
        $driver3 = Personnel::where('dni', '45892147')->first() ?? Personnel::updateOrCreate(
            ['dni' => '45892147'],
            [
                'personnel_type_id' => $driverType->id,
                'first_name' => 'Carlos Alberto',
                'last_name' => 'Mendoza Quispe',
                'birth_date' => '1986-04-18',
                'phone' => '978123456',
                'email' => 'carlos.mendoza@example.com',
                'password' => '123456',
                'address' => 'Av. Balta 789',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        DriverProfile::updateOrCreate(
            ['personnel_id' => $driver3->id],
            [
                'license_number' => 'Q45892147',
                'license_category' => 'A-IIIc',
                'license_issue_date' => '2021-06-20',
                'license_expiration_date' => '2028-06-20',
            ]
        );

        // Ayudantes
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

        $asst3 = Personnel::where('dni', '71258963')->first() ?? Personnel::updateOrCreate(
            ['dni' => '71258963'],
            [
                'personnel_type_id' => $assistantType->id,
                'first_name' => 'Jorge Luis',
                'last_name' => 'Huamán Castro',
                'birth_date' => '1997-01-25',
                'phone' => '954789123',
                'email' => 'jorge.huaman@example.com',
                'password' => '123456',
                'address' => 'Calle San José 345',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        $asst4 = Personnel::where('dni', '48963214')->first() ?? Personnel::updateOrCreate(
            ['dni' => '48963214'],
            [
                'personnel_type_id' => $assistantType->id,
                'first_name' => 'Manuel Antonio',
                'last_name' => 'Vargas Díaz',
                'birth_date' => '1992-07-14',
                'phone' => '941258963',
                'email' => 'manuel.vargas@example.com',
                'password' => '123456',
                'address' => 'Av. Sáenz Peña 620',
                'status' => Personnel::STATUS_ACTIVE,
            ]
        );

        // Turnos
        $shiftManana = Shift::where('name', 'like', '%Mañana%')->first() ?? Shift::first();
        $shiftTarde = Shift::where('name', 'like', '%Tarde%')->first() ?? $shiftManana;
        $shiftNoche = Shift::where('name', 'like', '%Noche%')->first() ?? Shift::latest()->first();

        // Vehículos
        $vehicle1 = Vehicle::where('code', 'VEH-001')->first() ?? Vehicle::first();
        $vehicle2 = Vehicle::where('code', 'VEH-002')->first() ?? Vehicle::skip(1)->first() ?? $vehicle1;
        $vehicle3 = Vehicle::where('code', 'VEH-003')->first() ?? Vehicle::skip(2)->first() ?? $vehicle1;

        // Zonas
        $zonePrueba = Zone::where('name', 'like', '%Moshoqueque%')->orWhere('name', 'like', '%Zona%')->first() ?? Zone::first();
        $zoneNorte = Zone::where('name', 'like', '%Urrunaga%')->orWhere('name', 'like', '%Norte%')->first() ?? Zone::skip(1)->first() ?? $zonePrueba;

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
                'driver_id' => $driver1->id,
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
                'shift_id' => $shiftTarde?->id ?? $shiftManana->id,
                'zone_id' => $zoneNorte?->id ?? $zonePrueba->id,
                'vehicle_id' => $vehicle2?->id ?? $vehicle1->id,
                'driver_id' => $driver2->id,
                'assistant1_id' => $asst3->id,
                'assistant2_id' => $asst4->id,
                'work_days' => ['martes', 'jueves', 'sabado'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO C (Página 1 de la guía)
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO C'],
            [
                'shift_id' => $shiftNoche?->id ?? $shiftManana->id,
                'zone_id' => $zonePrueba->id,
                'vehicle_id' => $vehicle3?->id ?? $vehicle1->id,
                'driver_id' => $driver3->id,
                'assistant1_id' => $asst2->id,
                'assistant2_id' => $asst1->id,
                'work_days' => ['lunes', 'miercoles', 'viernes', 'domingo'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );
    }
}
