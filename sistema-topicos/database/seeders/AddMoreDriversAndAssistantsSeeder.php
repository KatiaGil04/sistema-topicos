<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use App\Models\PersonnelType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AddMoreDriversAndAssistantsSeeder extends Seeder
{
    public function run(): void
    {
        $typeDriver = PersonnelType::where('name', 'Conductor')->first()->id;
        $typeAssistant = PersonnelType::where('name', 'Ayudante')->first()->id;

        $contractPermanent = ContractType::where('name', 'Permanente')->first()->id;
        $contractNombrado = ContractType::where('name', 'Nombrado')->first()->id;
        $contractTemporal = ContractType::where('name', 'Temporal')->first()->id;

        $peopleData = [
            // 5 Conductores adicionales
            [
                'dni' => '41122334',
                'first_name' => 'Manuel Antonio',
                'last_name' => 'Carrasco Peña',
                'personnel_type_id' => $typeDriver,
                'phone' => '981112233',
                'email' => 'manuel.carrasco@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1850.00,
            ],
            [
                'dni' => '42233445',
                'first_name' => 'Segundo Félix',
                'last_name' => 'Montenegro Dávila',
                'personnel_type_id' => $typeDriver,
                'phone' => '972223344',
                'email' => 'segundo.montenegro@rsu.gob.pe',
                'contract_type_id' => $contractNombrado,
                'salary' => 1900.00,
            ],
            [
                'dni' => '43344556',
                'first_name' => 'Walter Rolando',
                'last_name' => 'Sandoval Huamán',
                'personnel_type_id' => $typeDriver,
                'phone' => '963334455',
                'email' => 'walter.sandoval@rsu.gob.pe',
                'contract_type_id' => $contractTemporal,
                'salary' => 1780.00,
            ],
            [
                'dni' => '44455667',
                'first_name' => 'Javier Edgardo',
                'last_name' => 'Bravo Alarcón',
                'personnel_type_id' => $typeDriver,
                'phone' => '954445566',
                'email' => 'javier.bravo@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1820.00,
            ],
            [
                'dni' => '45566778',
                'first_name' => 'Guillermo Enrique',
                'last_name' => 'Coronel Zamora',
                'personnel_type_id' => $typeDriver,
                'phone' => '945556677',
                'email' => 'guillermo.coronel@rsu.gob.pe',
                'contract_type_id' => $contractNombrado,
                'salary' => 1920.00,
            ],

            // 10 Ayudantes adicionales
            [
                'dni' => '71122334',
                'first_name' => 'Santos Damián',
                'last_name' => 'Bustamante Silva',
                'personnel_type_id' => $typeAssistant,
                'phone' => '936667788',
                'email' => 'santos.bustamante@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1300.00,
            ],
            [
                'dni' => '72233445',
                'first_name' => 'Pedro Pablo',
                'last_name' => 'Castillo Mera',
                'personnel_type_id' => $typeAssistant,
                'phone' => '927778899',
                'email' => 'pedro.castillo@rsu.gob.pe',
                'contract_type_id' => $contractTemporal,
                'salary' => 1250.00,
            ],
            [
                'dni' => '73344556',
                'first_name' => 'Edwin Alexander',
                'last_name' => 'Chonate Rivas',
                'personnel_type_id' => $typeAssistant,
                'phone' => '918889900',
                'email' => 'edwin.chonate@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1350.00,
            ],
            [
                'dni' => '74455667',
                'first_name' => 'Julio César',
                'last_name' => 'Mio Farroñán',
                'personnel_type_id' => $typeAssistant,
                'phone' => '991122334',
                'email' => 'julio.mio@rsu.gob.pe',
                'contract_type_id' => $contractNombrado,
                'salary' => 1400.00,
            ],
            [
                'dni' => '75566778',
                'first_name' => 'Wilmer Alfonso',
                'last_name' => 'Soplapuco Yovera',
                'personnel_type_id' => $typeAssistant,
                'phone' => '982233445',
                'email' => 'wilmer.soplapuco@rsu.gob.pe',
                'contract_type_id' => $contractTemporal,
                'salary' => 1280.00,
            ],
            [
                'dni' => '76677889',
                'first_name' => 'José Luis',
                'last_name' => 'Chavesta Llontop',
                'personnel_type_id' => $typeAssistant,
                'phone' => '973344556',
                'email' => 'jose.chavesta@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1320.00,
            ],
            [
                'dni' => '77788990',
                'first_name' => 'Christian Omar',
                'last_name' => 'Vásquez Santisteban',
                'personnel_type_id' => $typeAssistant,
                'phone' => '964455667',
                'email' => 'christian.vasquez@rsu.gob.pe',
                'contract_type_id' => $contractNombrado,
                'salary' => 1380.00,
            ],
            [
                'dni' => '78899001',
                'first_name' => 'Franklin David',
                'last_name' => 'Serrano Barboza',
                'personnel_type_id' => $typeAssistant,
                'phone' => '955566778',
                'email' => 'franklin.serrano@rsu.gob.pe',
                'contract_type_id' => $contractTemporal,
                'salary' => 1260.00,
            ],
            [
                'dni' => '79900112',
                'first_name' => 'Diego Alonso',
                'last_name' => 'Terrones Gálvez',
                'personnel_type_id' => $typeAssistant,
                'phone' => '946677889',
                'email' => 'diego.terrones@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1340.00,
            ],
            [
                'dni' => '80011223',
                'first_name' => 'Renzo Daniel',
                'last_name' => 'Palacios Oblitas',
                'personnel_type_id' => $typeAssistant,
                'phone' => '937788990',
                'email' => 'renzo.palacios@rsu.gob.pe',
                'contract_type_id' => $contractPermanent,
                'salary' => 1310.00,
            ],
        ];

        DB::transaction(function () use ($peopleData) {
            foreach ($peopleData as $p) {
                $person = Personnel::create([
                    'dni' => $p['dni'],
                    'first_name' => $p['first_name'],
                    'last_name' => $p['last_name'],
                    'personnel_type_id' => $p['personnel_type_id'],
                    'birth_date' => '1993-08-20',
                    'phone' => $p['phone'],
                    'email' => $p['email'],
                    'password' => Hash::make($p['dni']),
                    'address' => 'Av. Principal JLO #250',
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
