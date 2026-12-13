<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Settlement>
 */
class SettlementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_member_id' => Member::factory(),
            'to_member_id' => Member::factory(),
            'amount' => fake()->numberBetween(100, 100000),
            'settled_at' => now()->toDateString(),
            'note' => null,
            'created_by_user_id' => User::factory(),
        ];
    }
}
