<?php

namespace Database\Factories;

use App\Enums\BillCategory;
use App\Enums\SplitMode;
use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates a bare Bill with no Shares; add them with BillShare::factory() when a test needs them.
 *
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(2, true),
            'category' => fake()->randomElement(BillCategory::cases()),
            'amount' => fake()->numberBetween(100, 500_000),
            'bill_date' => fake()->dateTimeBetween('-1 month')->format('Y-m-d'),
            'notes' => null,
            'paid_by_member_id' => Member::factory(),
            'split_mode' => SplitMode::Default,
            'created_by_user_id' => User::factory(),
        ];
    }
}
