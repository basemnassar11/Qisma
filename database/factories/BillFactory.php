<?php

namespace Database\Factories;

use App\Enums\BillCategory;
use App\Enums\SplitMode;
use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates a bare Bill with no Shares. Chain sharedBy() for Shares that sum to the Bill total;
 * hand-made BillShare rows that do not sum make transferPlan() (the Dashboard) throw.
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

    /**
     * Equal Shares among the given Members, built with Ledger::allocate() so they always sum to the Bill total.
     */
    public function sharedBy(Member ...$members): static
    {
        return $this->afterCreating(function (Bill $bill) use ($members) {
            $ids = array_map(fn (Member $member) => $member->id, $members);
            $bps = Ledger::allocate(Ledger::FULL_BPS, array_fill_keys($ids, 1));
            foreach (Ledger::allocate($bill->amount, $bps) as $memberId => $amount) {
                BillShare::factory()->create(['bill_id' => $bill->id, 'member_id' => $memberId, 'bps' => $bps[$memberId], 'amount' => $amount]);
            }
        });
    }
}
