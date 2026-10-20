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
        $conductorTypeId = PersonnelType::where('name', 'Conductor')->value('id') ?? PersonnelType::first()?->id;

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
            ],
        ];

        foreach ($personnelList as $data) {
            // Usamos updateOrCreate buscando por email para evitar duplicados si corres el seeder varias veces
            $personnel = Personnel::updateOrCreate(['email' => $data['email']], $data);

            if ($data['personnel_type_id'] === $conductorTypeId && $conductorTypeId !== $adminTypeId) {
                DriverProfile::updateOrCreate(['personnel_id' => $personnel->id], [
                    'license_number' => 'Q87654321',
                    'license_category' => 'A-IIb',
                    'license_issue_date' => '2022-03-15',
                    'license_expiration_date' => '2027-03-15',
                ]);
            }
        }
    }
}
