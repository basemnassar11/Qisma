<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillShare>
 */
class BillShareFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bill_id' => Bill::factory(),
            'member_id' => Member::factory(),
            'bps' => 5000,
            'amount' => 100,
        ];
    }
}
