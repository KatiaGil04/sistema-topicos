<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use App\Models\PersonnelType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AddTenPersonnelSeeder extends Seeder
{
    public function run(): void
    {
        $typeDriver = PersonnelType::where('name', 'Conductor')->first()->id;
        $typeAssistant = PersonnelType::where('name', 'Ayudante')->first()->id;
        $typeSweeper = PersonnelType::where('name', 'Barrendero')->first()->id;
        $typeAdmin = PersonnelType::where('name', 'Administrador')->first()->id;

        $contractPermanent = ContractType::where('name', 'Permanente')->first()->id;
        $contractNombrado = ContractType::where('name', 'Nombrado')->first()->id;
        $contractTemporal = ContractType::where('name', 'Temporal')->first()->id;

        $peopleData = [
            // 4 Conductores
            [
                'dni' => '45891234',
                'first_name' => 'Carlos Alberto',
                'last_name' => 'Mendoza Salazar',
                'personnel_type_id' => $typeDriver,
                'phone' => '984512301',
                'email' => 'carlos.mendoza@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1800.00,
            ],
            [
                'dni' => '46782345',
                'first_name' => 'Luis Fernando',
                'last_name' => 'Vargas Quispe',
                'personnel_type_id' => $typeDriver,
                'phone' => '976512302',
                'email' => 'luis.vargas@rsu.gob.pe',
                'contract_type_id' => $contractNombrado,
                'salary' => 1950.00,
            ],
            [
                'dni' => '47893456',
                'first_name' => 'Héctor Manuel',
                'last_name' => 'Ramos Castillo',
                'personnel_type_id' => $typeDriver,
                'phone' => '965412303',
                'email' => 'hector.ramos@rsu.gob.pe',
                'contract_type_id' => $contractTemporal,
                'salary' => 1750.00,
            ],
            [
                'dni' => '48904567',
                'first_name' => 'Ricardo Javier',
                'last_name' => 'Benites Chávez',
                'personnel_type_id' => $typeDriver,
                'phone' => '954312304',
                'email' => 'ricardo.benites@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1850.00,
            ],
            // 4 Ayudantes
            [
                'dni' => '49015678',
                'first_name' => 'Víctor Hugo',
                'last_name' => 'Flores Campos',
                'personnel_type_id' => $typeAssistant,
                'phone' => '943212305',
                'email' => 'victor.flores@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1300.00,
            ],
            [
                'dni' => '50126789',
                'first_name' => 'César Augusto',
                'last_name' => 'Paredes Rojas',
                'personnel_type_id' => $typeAssistant,
                'phone' => '932112306',
                'email' => 'cesar.paredes@rsu.gob.pe',
                'contract_type_id' => $contractNombrado,
                'salary' => 1400.00,
            ],
            [
                'dni' => '51237890',
                'first_name' => 'Rosa Ysabel',
                'last_name' => 'Gutiérrez Morales',
                'personnel_type_id' => $typeAssistant,
                'phone' => '921012307',
                'email' => 'rosa.gutierrez@rsu.gob.pe',
                'contract_type_id' => $contractTemporal,
                'salary' => 1250.00,
            ],
            [
                'dni' => '52348901',
                'first_name' => 'Óscar David',
                'last_name' => 'Aguilar Coronado',
                'personnel_type_id' => $typeAssistant,
                'phone' => '910912308',
                'email' => 'oscar.aguilar@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1350.00,
            ],
            // 1 Barrendero
            [
                'dni' => '53459012',
                'first_name' => 'Raúl Esteban',
                'last_name' => 'Sánchez Villanueva',
                'personnel_type_id' => $typeSweeper,
                'phone' => '998812309',
                'email' => 'raul.sanchez@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1200.00,
            ],
            // 1 Administrador
            [
                'dni' => '54560123',
                'first_name' => 'Ana Patricia',
                'last_name' => 'Delgado Cárdenas',
                'personnel_type_id' => $typeAdmin,
                'phone' => '987712310',
                'email' => 'ana.delgado@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 2500.00,
            ],
        ];

        DB::transaction(function () use ($peopleData) {
            foreach ($peopleData as $p) {
                $person = Personnel::create([
                    'dni' => $p['dni'],
                    'first_name' => $p['first_name'],
                    'last_name' => $p['last_name'],
                    'personnel_type_id' => $p['personnel_type_id'],
                    'birth_date' => '1992-04-15',
                    'phone' => $p['phone'],
                    'email' => $p['email'],
                    'password' => Hash::make($p['dni']),
                    'address' => 'Av. Principal JLO #100',
                    'status' => 1,
                ]);

                Contract::create([
                    'personnel_id' => $person->id,
                    'contract_type_id' => $p['contract_type_id'],
                    'start_date' => '2026-01-01',
                    'end_date' => '2027-12-31',
                    'salary' => $p['salary'],
                    'trial_period' => '3 meses',
                    'status' => 1,
                ]);
            }
        });
    }
}
