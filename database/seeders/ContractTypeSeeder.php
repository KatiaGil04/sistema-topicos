<?php

namespace Database\Seeders;

use App\Models\ContractType;
use Illuminate\Database\Seeder;

class ContractTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $contractTypes = [
            [
                'name' => 'Permanente',
                'description' => 'Contrato de carácter permanente. Solo requiere fecha de inicio.',
                'has_end_date' => false,
                'status' => ContractType::STATUS_ACTIVE,
            ],
            [
                'name' => 'Nombrado',
                'description' => 'Personal nombrado con plaza orgánica. Solo requiere fecha de inicio.',
                'has_end_date' => false,
                'status' => ContractType::STATUS_ACTIVE,
            ],
            [
                'name' => 'Temporal',
                'description' => 'Contrato por periodo determinado. Requiere obligatoriamente fecha de inicio y finalización.',
                'has_end_date' => true,
                'status' => ContractType::STATUS_ACTIVE,
            ],
        ];

        foreach ($contractTypes as $type) {
            ContractType::updateOrCreate(
                ['name' => $type['name']], // Busca por nombre para evitar duplicados
                [
                    'description' => $type['description'],
                    'has_end_date' => $type['has_end_date'],
                    'status' => $type['status'],
                ]
            );
        }
    }
}
