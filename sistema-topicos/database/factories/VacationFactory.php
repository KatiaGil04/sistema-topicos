<?php

namespace Database\Factories;

use App\Models\Personnel;
use App\Models\Vacation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vacation>
 */
class VacationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'days_requested' => 5,
            'start_date' => today()->addMonth()->toDateString(),
            'end_date' => today()->addMonth()->addDays(4)->toDateString(),
            'notes' => null,
            'status' => Vacation::STATUS_PENDING,
            'reviewed_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => Vacation::STATUS_APPROVED,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => Vacation::STATUS_REJECTED,
            'reviewed_at' => now(),
        ]);
    }
}
