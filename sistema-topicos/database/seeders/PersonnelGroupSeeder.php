<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Contract;
use App\Models\ContractType;
use App\Models\DriverProfile;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\VehicleColor;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PersonnelGroupSeeder extends Seeder
{
    public function run(): void
    {
        $driverType = PersonnelType::where('name', PersonnelType::DRIVER_NAME)->first();
        $assistantType = PersonnelType::where('name', 'Ayudante')->first();

        if (! $driverType || ! $assistantType) {
            return;
        }

        $permanenteType = ContractType::where('name', 'Permanente')->first() ?? ContractType::first();
        $nombradoType = ContractType::where('name', 'Nombrado')->first() ?? $permanenteType;
        $temporalType = ContractType::where('name', 'Temporal')->first() ?? $permanenteType;
        $year = now()->year;

        // 1. Vehículos adicionales para tener suficientes unidades asignadas y libres en el Editor y Cambio Masivo
        $extraVehicles = [
            [
                'code' => 'VEH-004', 'name' => 'Camión Compactador MDJLO #08', 'plate' => 'EAG-615',
                'type' => 'Compactadora', 'brand' => 'Mercedes Benz', 'model' => 'Atego', 'model_code' => 'MB-ATEGO',
                'color' => 'Blanco', 'rgb_code' => '#FFFFFF', 'year' => 2022,
                'load_capacity' => 12.5, 'fuel_capacity_l' => 140, 'compaction_capacity_tn' => 9.0,
                'occupant_capacity' => 3,
            ],
            [
                'code' => 'VEH-005', 'name' => 'Camión Compactador MDJLO #09', 'plate' => 'EAG-720',
                'type' => 'Compactadora', 'brand' => 'Volvo', 'model' => 'FE', 'model_code' => 'VOL-FE',
                'color' => 'Verde', 'rgb_code' => '#16A34A', 'year' => 2023,
                'load_capacity' => 14.0, 'fuel_capacity_l' => 160, 'compaction_capacity_tn' => 10.5,
                'occupant_capacity' => 3,
            ],
            [
                'code' => 'VEH-006', 'name' => 'Camión Baranda MDJLO #05', 'plate' => 'EAG-834',
                'type' => 'Volquete', 'brand' => 'Hino', 'model' => 'FM', 'model_code' => 'HINO-FM',
                'color' => 'Blanco', 'rgb_code' => '#FFFFFF', 'year' => 2021,
                'load_capacity' => 8.0, 'fuel_capacity_l' => 110, 'compaction_capacity_tn' => 0,
                'occupant_capacity' => 3,
            ],
            [
                'code' => 'VEH-007', 'name' => 'Camión Compactador Retén #10', 'plate' => 'EAG-945',
                'type' => 'Compactadora', 'brand' => 'Volkswagen', 'model' => 'Constellation', 'model_code' => 'VW-CONST',
                'color' => 'Blanco', 'rgb_code' => '#FFFFFF', 'year' => 2024,
                'load_capacity' => 13.0, 'fuel_capacity_l' => 150, 'compaction_capacity_tn' => 9.5,
                'occupant_capacity' => 3,
            ],
            [
                'code' => 'VEH-008', 'name' => 'Camión Compactador Retén #11', 'plate' => 'EAG-988',
                'type' => 'Compactadora', 'brand' => 'Mercedes Benz', 'model' => 'Axor', 'model_code' => 'MB-AXOR',
                'color' => 'Gris', 'rgb_code' => '#808080', 'year' => 2024,
                'load_capacity' => 13.5, 'fuel_capacity_l' => 155, 'compaction_capacity_tn' => 10.0,
                'occupant_capacity' => 3,
            ],
        ];

        foreach ($extraVehicles as $vData) {
            $vType = VehicleType::firstOrCreate(['name' => $vData['type']]);
            $vBrand = Brand::firstOrCreate(['name' => $vData['brand']]);
            $vModel = BrandModel::firstOrCreate(
                ['code' => $vData['model_code']],
                ['brand_id' => $vBrand->id, 'name' => $vData['model']],
            );
            $vColor = VehicleColor::firstOrCreate(
                ['name' => $vData['color']],
                ['rgb_code' => $vData['rgb_code']],
            );

            Vehicle::updateOrCreate(['code' => $vData['code']], [
                'type_id' => $vType->id,
                'brand_id' => $vBrand->id,
                'model_id' => $vModel->id,
                'color_id' => $vColor->id,
                'name' => $vData['name'],
                'plate' => $vData['plate'],
                'year' => $vData['year'],
                'load_capacity' => $vData['load_capacity'],
                'fuel_capacity_l' => $vData['fuel_capacity_l'],
                'compaction_capacity_tn' => $vData['compaction_capacity_tn'],
                'occupant_capacity' => $vData['occupant_capacity'],
                'description' => 'Unidad operativa disponible para programación y reemplazos.',
                'status' => Vehicle::STATUS_ACTIVE,
            ]);
        }

        // 2. Conductores titulares y de retén (todos con licencia y contrato vigente)
        $driversData = [
            [
                'dni' => '10293847',
                'first_name' => 'Miguel',
                'last_name' => 'Díaz Vidarte',
                'birth_date' => '1980-04-15',
                'phone' => '978654321',
                'email' => 'miguel.diaz@usat.edu.pe',
                'address' => 'Av. San Josemaría Escrivá de Balaguer 855',
                'license_category' => 'A-IIIc',
                'contract_type' => $nombradoType,
                'salary' => 2800.00,
                'is_permanent' => true,
            ],
            [
                'dni' => '87654321',
                'first_name' => 'María Elena',
                'last_name' => 'Gómez Ruiz',
                'birth_date' => '1995-08-22',
                'phone' => '912345678',
                'email' => 'maria.gomez@example.com',
                'address' => 'Jr. Las Flores 456',
                'license_category' => 'A-IIb',
                'contract_type' => $temporalType,
                'salary' => 2200.00,
                'is_permanent' => false,
            ],
            [
                'dni' => '45892147',
                'first_name' => 'Carlos Alberto',
                'last_name' => 'Mendoza Quispe',
                'birth_date' => '1986-04-18',
                'phone' => '978123456',
                'email' => 'carlos.mendoza@example.com',
                'address' => 'Av. Balta 789',
                'license_category' => 'A-IIIc',
                'contract_type' => $temporalType,
                'salary' => 2500.00,
                'is_permanent' => false,
            ],
            [
                'dni' => '30458912',
                'first_name' => 'Roberto Carlos',
                'last_name' => 'Vega Salazar',
                'birth_date' => '1983-09-05',
                'phone' => '965412890',
                'email' => 'roberto.vega@example.com',
                'address' => 'Urb. Santa Victoria Mz. D Lt. 12',
                'license_category' => 'A-IIIa',
                'contract_type' => $temporalType,
                'salary' => 2300.00,
                'is_permanent' => false,
            ],
            [
                'dni' => '41122334',
                'first_name' => 'Manuel Antonio',
                'last_name' => 'Carrasco Peña',
                'birth_date' => '1985-02-14',
                'phone' => '981112233',
                'email' => 'manuel.carrasco@rsu.gob.pe',
                'address' => 'Av. México 420, JLO',
                'license_category' => 'A-IIIc',
                'contract_type' => $permanenteType,
                'salary' => 2400.00,
                'is_permanent' => true,
            ],
            [
                'dni' => '42233445',
                'first_name' => 'Segundo Félix',
                'last_name' => 'Montenegro Dávila',
                'birth_date' => '1982-11-10',
                'phone' => '972223344',
                'email' => 'segundo.montenegro@rsu.gob.pe',
                'address' => 'Ca. San Carlos 310, JLO',
                'license_category' => 'A-IIIc',
                'contract_type' => $nombradoType,
                'salary' => 2450.00,
                'is_permanent' => true,
            ],
            // Conductores de retén (libres para reemplazos en Dashboard y Cambio Masivo)
            [
                'dni' => '43344556',
                'first_name' => 'Walter Rolando',
                'last_name' => 'Sandoval Huamán',
                'birth_date' => '1987-06-22',
                'phone' => '963334455',
                'email' => 'walter.sandoval@rsu.gob.pe',
                'address' => 'Av. Chiclayo 890, JLO',
                'license_category' => 'A-IIIb',
                'contract_type' => $permanenteType,
                'salary' => 2350.00,
                'is_permanent' => true,
            ],
            [
                'dni' => '44455667',
                'first_name' => 'Javier Edgardo',
                'last_name' => 'Bravo Alarcón',
                'birth_date' => '1989-03-19',
                'phone' => '954445566',
                'email' => 'javier.bravo@rsu.gob.pe',
                'address' => 'Urb. Urrunaga Mz. F Lt. 8',
                'license_category' => 'A-IIIc',
                'contract_type' => $permanenteType,
                'salary' => 2380.00,
                'is_permanent' => true,
            ],
            [
                'dni' => '45566778',
                'first_name' => 'Guillermo Enrique',
                'last_name' => 'Coronel Zamora',
                'birth_date' => '1984-12-05',
                'phone' => '945556677',
                'email' => 'guillermo.coronel@rsu.gob.pe',
                'address' => 'Av. El Dorado 512, JLO',
                'license_category' => 'A-IIIc',
                'contract_type' => $nombradoType,
                'salary' => 2500.00,
                'is_permanent' => true,
            ],
        ];

        $drivers = [];
        foreach ($driversData as $d) {
            $person = Personnel::updateOrCreate(
                ['dni' => $d['dni']],
                [
                    'personnel_type_id' => $driverType->id,
                    'first_name' => $d['first_name'],
                    'last_name' => $d['last_name'],
                    'birth_date' => $d['birth_date'],
                    'phone' => $d['phone'],
                    'email' => $d['email'],
                    'password' => '123456',
                    'address' => $d['address'],
                    'status' => Personnel::STATUS_ACTIVE,
                ]
            );

            DriverProfile::updateOrCreate(
                ['personnel_id' => $person->id],
                [
                    'license_number' => 'Q'.$d['dni'],
                    'license_category' => $d['license_category'],
                    'license_issue_date' => '2021-01-15',
                    'license_expiration_date' => '2028-01-15',
                ]
            );

            if ($d['contract_type']) {
                $this->ensureActiveContract(
                    $person,
                    $d['contract_type']->id,
                    $year,
                    $d['salary'],
                    $d['is_permanent']
                );
            }

            $drivers[$d['dni']] = $person;
        }

        // 3. Ayudantes titulares y de retén (todos con contrato vigente)
        $assistantsData = [
            ['dni' => '20394857', 'first_name' => 'Miguel', 'last_name' => 'Gómez', 'phone' => '987123456', 'email' => 'miguel.gomez@example.com'],
            ['dni' => '30495867', 'first_name' => 'Fernando', 'last_name' => 'Ramírez', 'phone' => '976543210', 'email' => 'fernando.ramirez@example.com'],
            ['dni' => '71258963', 'first_name' => 'Jorge Luis', 'last_name' => 'Huamán Castro', 'phone' => '954789123', 'email' => 'jorge.huaman@example.com'],
            ['dni' => '48963214', 'first_name' => 'Manuel Antonio', 'last_name' => 'Vargas Díaz', 'phone' => '941258963', 'email' => 'manuel.vargas@example.com'],
            ['dni' => '72341905', 'first_name' => 'Fernando Alonso', 'last_name' => 'Silva Paredes', 'phone' => '932145698', 'email' => 'fernando.silva@example.com'],
            ['dni' => '49015678', 'first_name' => 'Víctor Hugo', 'last_name' => 'Flores Campos', 'phone' => '943212305', 'email' => 'victor.flores@rsu.gob.pe'],
            ['dni' => '50126789', 'first_name' => 'César Augusto', 'last_name' => 'Paredes Rojas', 'phone' => '932112306', 'email' => 'cesar.paredes@rsu.gob.pe'],
            ['dni' => '51237890', 'first_name' => 'Rosa Ysabel', 'last_name' => 'Gutiérrez Morales', 'phone' => '921012307', 'email' => 'rosa.gutierrez@rsu.gob.pe'],
            ['dni' => '52348901', 'first_name' => 'Óscar David', 'last_name' => 'Aguilar Coronado', 'phone' => '910912308', 'email' => 'oscar.aguilar@rsu.gob.pe'],
            ['dni' => '71122334', 'first_name' => 'Santos Damián', 'last_name' => 'Bustamante Silva', 'phone' => '936667788', 'email' => 'santos.bustamante@rsu.gob.pe'],
            ['dni' => '72233445', 'first_name' => 'Pedro Pablo', 'last_name' => 'Castillo Mera', 'phone' => '927778899', 'email' => 'pedro.castillo@rsu.gob.pe'],
            ['dni' => '73344556', 'first_name' => 'Edwin Alexander', 'last_name' => 'Chonate Rivas', 'phone' => '918889900', 'email' => 'edwin.chonate@rsu.gob.pe'],
            // Ayudantes de retén adicionales libres para reemplazos
            ['dni' => '74455667', 'first_name' => 'Julio César', 'last_name' => 'Mio Farroñán', 'phone' => '991122334', 'email' => 'julio.mio@rsu.gob.pe'],
            ['dni' => '75566778', 'first_name' => 'Wilmer Alfonso', 'last_name' => 'Soplapuco Yovera', 'phone' => '982233445', 'email' => 'wilmer.soplapuco@rsu.gob.pe'],
            ['dni' => '76677889', 'first_name' => 'José Luis', 'last_name' => 'Chavesta Llontop', 'phone' => '973344556', 'email' => 'jose.chavesta@rsu.gob.pe'],
            ['dni' => '77788990', 'first_name' => 'Christian Omar', 'last_name' => 'Vásquez Santisteban', 'phone' => '964455667', 'email' => 'christian.vasquez@rsu.gob.pe'],
        ];

        $assistants = [];
        foreach ($assistantsData as $a) {
            $person = Personnel::updateOrCreate(
                ['dni' => $a['dni']],
                [
                    'personnel_type_id' => $assistantType->id,
                    'first_name' => $a['first_name'],
                    'last_name' => $a['last_name'],
                    'birth_date' => '1994-06-20',
                    'phone' => $a['phone'],
                    'email' => $a['email'],
                    'password' => '123456',
                    'address' => 'Calle Grau 520, Chiclayo',
                    'status' => Personnel::STATUS_ACTIVE,
                ]
            );

            if ($permanenteType) {
                $this->ensureActiveContract(
                    $person,
                    $permanenteType->id,
                    $year,
                    1550.00,
                    true
                );
            }

            $assistants[$a['dni']] = $person;
        }

        // Turnos
        $shiftManana = Shift::where('name', 'like', '%Mañana%')->first() ?? Shift::first();
        $shiftTarde = Shift::where('name', 'like', '%Tarde%')->first() ?? $shiftManana;
        $shiftNoche = Shift::where('name', 'like', '%Noche%')->first() ?? Shift::latest()->first();

        // Vehículos
        $veh1 = Vehicle::where('code', 'VEH-001')->first() ?? Vehicle::first();
        $veh2 = Vehicle::where('code', 'VEH-002')->first() ?? $veh1;
        $veh3 = Vehicle::where('code', 'VEH-003')->first() ?? $veh1;
        $veh4 = Vehicle::where('code', 'VEH-004')->first() ?? $veh2;
        $veh5 = Vehicle::where('code', 'VEH-005')->first() ?? $veh1;
        $veh6 = Vehicle::where('code', 'VEH-006')->first() ?? $veh3;

        // Zonas
        $zoneMoshoqueque = Zone::where('name', 'like', '%Moshoqueque%')->first() ?? Zone::first();
        $zoneUrrunaga = Zone::where('name', 'like', '%Urrunaga%')->first() ?? $zoneMoshoqueque;
        $zoneAtusparia = Zone::where('name', 'like', '%Atusparia%')->first() ?? $zoneMoshoqueque;
        $zoneVillaHermosa = Zone::where('name', 'like', '%Villa Hermosa%')->first() ?? $zoneUrrunaga;
        $zoneCascoCentral = Zone::where('name', 'like', '%Casco Urbano%')->first() ?? $zoneMoshoqueque;
        $zoneSantaVictoria = Zone::where('name', 'like', '%Santa Victoria%')->first() ?? $zoneUrrunaga;

        if (! $shiftManana || ! $veh1 || ! $zoneMoshoqueque) {
            return;
        }

        // GRUPO A — Turno Mañana · Zona Mercado Moshoqueque · VEH-001
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO A'],
            [
                'shift_id' => $shiftManana->id,
                'zone_id' => $zoneMoshoqueque->id,
                'vehicle_id' => $veh1->id,
                'driver_id' => $drivers['10293847']->id,
                'assistant1_id' => $assistants['20394857']->id,
                'assistant2_id' => $assistants['30495867']->id,
                'work_days' => ['lunes', 'miercoles', 'viernes', 'domingo'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO B — Turno Tarde · Zona Urrunaga Norte · VEH-002
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO B'],
            [
                'shift_id' => $shiftTarde->id,
                'zone_id' => $zoneUrrunaga->id,
                'vehicle_id' => $veh2->id,
                'driver_id' => $drivers['87654321']->id,
                'assistant1_id' => $assistants['71258963']->id,
                'assistant2_id' => $assistants['48963214']->id,
                'work_days' => ['martes', 'jueves', 'sabado'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO C — Turno Mañana · Zona Sur - Atusparia · VEH-003
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO C'],
            [
                'shift_id' => $shiftManana->id,
                'zone_id' => $zoneAtusparia->id,
                'vehicle_id' => $veh3->id,
                'driver_id' => $drivers['45892147']->id,
                'assistant1_id' => $assistants['72341905']->id,
                'assistant2_id' => $assistants['49015678']->id,
                'work_days' => ['lunes', 'miercoles', 'viernes', 'domingo'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO D — Turno Tarde · Zona Villa Hermosa · VEH-004
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO D'],
            [
                'shift_id' => $shiftTarde->id,
                'zone_id' => $zoneVillaHermosa->id,
                'vehicle_id' => $veh4->id,
                'driver_id' => $drivers['30458912']->id,
                'assistant1_id' => $assistants['50126789']->id,
                'assistant2_id' => $assistants['51237890']->id,
                'work_days' => ['lunes', 'martes', 'jueves', 'sabado'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO E — Turno Mañana · Zona Santa Victoria · VEH-005
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO E'],
            [
                'shift_id' => $shiftManana->id,
                'zone_id' => $zoneSantaVictoria->id,
                'vehicle_id' => $veh5->id,
                'driver_id' => $drivers['41122334']->id,
                'assistant1_id' => $assistants['71122334']->id,
                'assistant2_id' => $assistants['72233445']->id,
                'work_days' => ['martes', 'miercoles', 'viernes', 'sabado'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );

        // GRUPO F — Turno Noche · Zona Casco Urbano Central · VEH-006
        PersonnelGroup::updateOrCreate(
            ['name' => 'GRUPO F'],
            [
                'shift_id' => $shiftNoche->id,
                'zone_id' => $zoneCascoCentral->id,
                'vehicle_id' => $veh6->id,
                'driver_id' => $drivers['42233445']->id,
                'assistant1_id' => $assistants['52348901']->id,
                'assistant2_id' => $assistants['73344556']->id,
                'work_days' => ['lunes', 'miercoles', 'jueves', 'viernes', 'domingo'],
                'status' => PersonnelGroup::STATUS_ACTIVE,
            ]
        );
    }

    private function ensureActiveContract(
        Personnel $person,
        int $contractTypeId,
        int $year,
        float $salary,
        bool $isPermanent
    ): void {
        $hasActive = Contract::where('personnel_id', $person->id)
            ->where('status', Contract::STATUS_ACTIVE)
            ->exists();

        if ($hasActive) {
            return;
        }

        $startDate = Carbon::create($year - 1, 3, 1)->toDateString();
        $endDate = $isPermanent ? null : Carbon::create($year, 12, 31)->toDateString();

        Contract::create([
            'personnel_id' => $person->id,
            'contract_type_id' => $contractTypeId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'salary' => $salary,
            'trial_period' => 'Superado',
            'status' => Contract::STATUS_ACTIVE,
        ]);
    }
}
