<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'contract_type_id' => ContractType::factory(),
            'start_date' => today()->subMonths(3)->toDateString(),
            'end_date' => today()->addMonths(3)->toDateString(),
            'salary' => 1500,
            'trial_period' => null,
            'status' => Contract::STATUS_ACTIVE,
        ];
    }
}
