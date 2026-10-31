<?php

namespace Database\Seeders;

use App\Models\DriverProfile;
use App\Models\Personnel;
use App\Models\PersonnelType;
use Illuminate\Database\Seeder;

class PersonnelSeeder extends Seeder
{
    public function run(): void
    {
        // Aseguramos obtener IDs válidos de los tipos de personal existentes
        $adminTypeId = PersonnelType::where('name', 'Administrador')->value('id') ?? PersonnelType::first()?->id;
        $conductorTypeId = PersonnelType::where('name', PersonnelType::DRIVER_NAME)->value('id') ?? PersonnelType::first()?->id;
        $ayudanteTypeId = PersonnelType::where('name', 'Ayudante')->value('id') ?? PersonnelType::first()?->id;
        $barrenderoTypeId = PersonnelType::where('name', 'Barrendero')->value('id') ?? PersonnelType::first()?->id;

        $personnelList = [
            [
                'dni' => '12345678',
                'personnel_type_id' => $adminTypeId,
                'first_name' => 'Juan Carlos',
                'last_name' => 'Pérez Soto',
                'birth_date' => '1990-05-12',
                'phone' => '987654321',
                'email' => 'juan.perez@example.com',
                'password' => '123456', // El modelo lo encripta automáticamente por el cast 'hashed'
                'address' => 'Av. Los Próceres 123',
                'status' => Personnel::STATUS_ACTIVE,
            ],
            [
                'dni' => '41238954',
                'personnel_type_id' => $adminTypeId,
                'first_name' => 'Patricia Viviana',
                'last_name' => 'Ramos Castro',
                'birth_date' => '1988-11-20',
                'phone' => '984512367',
                'email' => 'patricia.ramos@example.com',
                'password' => '123456',
                'address' => 'Calle Los Nogales 210',
                'status' => Personnel::STATUS_ACTIVE,
            ],
            [
                'dni' => '87654321',
                'personnel_type_id' => $conductorTypeId,
                'first_name' => 'María Elena',
                'last_name' => 'Gómez Ruiz',
                'birth_date' => '1995-08-22',
                'phone' => '912345678',
                'email' => 'maria.gomez@example.com',
                'password' => '123456',
                'address' => 'Jr. Las Flores 456',
                'status' => Personnel::STATUS_ACTIVE,
                'driver_profile' => [
                    'license_number' => 'Q87654321',
                    'license_category' => 'A-IIb',
                    'license_issue_date' => '2022-03-15',
                    'license_expiration_date' => '2027-03-15',
                ],
            ],
            [
                'dni' => '45892147',
                'personnel_type_id' => $conductorTypeId,
                'first_name' => 'Carlos Alberto',
                'last_name' => 'Mendoza Quispe',
                'birth_date' => '1986-04-18',
                'phone' => '978123456',
                'email' => 'carlos.mendoza@example.com',
                'password' => '123456',
                'address' => 'Av. Balta 789',
                'status' => Personnel::STATUS_ACTIVE,
                'driver_profile' => [
                    'license_number' => 'Q45892147',
                    'license_category' => 'A-IIIc',
                    'license_issue_date' => '2021-06-20',
                    'license_expiration_date' => '2028-06-20',
                ],
            ],
            [
                'dni' => '30458912',
                'personnel_type_id' => $conductorTypeId,
                'first_name' => 'Roberto Carlos',
                'last_name' => 'Vega Salazar',
                'birth_date' => '1983-09-05',
                'phone' => '965412890',
                'email' => 'roberto.vega@example.com',
                'password' => '123456',
                'address' => 'Urb. Santa Victoria Mz. D Lt. 12',
                'status' => Personnel::STATUS_ACTIVE,
                'driver_profile' => [
                    'license_number' => 'Q30458912',
                    'license_category' => 'A-IIIa',
                    'license_issue_date' => '2022-09-10',
                    'license_expiration_date' => '2027-09-10',
                ],
            ],
            [
                'dni' => '71258963',
                'personnel_type_id' => $ayudanteTypeId,
                'first_name' => 'Jorge Luis',
                'last_name' => 'Huamán Castro',
                'birth_date' => '1997-01-25',
                'phone' => '954789123',
                'email' => 'jorge.huaman@example.com',
                'password' => '123456',
                'address' => 'Calle San José 345',
                'status' => Personnel::STATUS_ACTIVE,
            ],
            [
                'dni' => '48963214',
                'personnel_type_id' => $ayudanteTypeId,
                'first_name' => 'Manuel Antonio',
                'last_name' => 'Vargas Díaz',
                'birth_date' => '1992-07-14',
                'phone' => '941258963',
                'email' => 'manuel.vargas@example.com',
                'password' => '123456',
                'address' => 'Av. Sáenz Peña 620',
                'status' => Personnel::STATUS_ACTIVE,
            ],
            [
                'dni' => '72341905',
                'personnel_type_id' => $ayudanteTypeId,
                'first_name' => 'Fernando Alonso',
                'last_name' => 'Silva Paredes',
                'birth_date' => '1999-12-03',
                'phone' => '932145698',
                'email' => 'fernando.silva@example.com',
                'password' => '123456',
                'address' => 'Jr. Tacna 812',
                'status' => Personnel::STATUS_ACTIVE,
            ],
            [
                'dni' => '25684719',
                'personnel_type_id' => $barrenderoTypeId,
                'first_name' => 'Carmen Rosa',
                'last_name' => 'Morales Flores',
                'birth_date' => '1987-03-30',
                'phone' => '923654781',
                'email' => 'carmen.morales@example.com',
                'password' => '123456',
                'address' => 'Av. Salaverry 1040',
                'status' => Personnel::STATUS_ACTIVE,
            ],
            [
                'dni' => '19842563',
                'personnel_type_id' => $barrenderoTypeId,
                'first_name' => 'Juana Mercedes',
                'last_name' => 'Ortiz Benites',
                'birth_date' => '1985-10-17',
                'phone' => '914785236',
                'email' => 'juana.ortiz@example.com',
                'password' => '123456',
                'address' => 'Calle Grau 430',
                'status' => Personnel::STATUS_ACTIVE,
            ],
        ];

        foreach ($personnelList as $item) {
            $driverData = $item['driver_profile'] ?? null;
            unset($item['driver_profile']);

            $personnel = Personnel::updateOrCreate(['dni' => $item['dni']], $item);

            if ($driverData !== null) {
                DriverProfile::updateOrCreate(
                    ['personnel_id' => $personnel->id],
                    $driverData,
                );
            }
        }
    }
}
