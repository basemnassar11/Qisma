<?php

use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use App\Queries\NetBalances;
use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

/** Basem (user) paid 300.00 split 100/200 with Mahmoud; Sara is inactive and paid 90.00 split 30/60. */
function seedLedger(): array
{
    $user = User::factory()->create();
    $basem = Member::factory()->bps(5000)->create(['name' => 'Basem', 'user_id' => $user->id]);
    $mahmoud = Member::factory()->bps(5000)->create(['name' => 'Mahmoud']);
    $sara = Member::factory()->inactive()->create(['name' => 'Sara']);

    $bill = function (Member $payer, int $amount, string $date, array $shares) {
        $bill = Bill::factory()->create(['paid_by_member_id' => $payer->id, 'amount' => $amount, 'bill_date' => $date]);
        foreach ($shares as $memberId => $piasters) {
            BillShare::factory()->create(['bill_id' => $bill->id, 'member_id' => $memberId, 'amount' => $piasters]);
        }
    };

    $bill($basem, 30000, '2026-09-10', [$basem->id => 10000, $mahmoud->id => 20000]);
    $bill($sara, 9000, '2026-11-05', [$sara->id => 3000, $mahmoud->id => 6000]);
    Settlement::factory()->create(['from_member_id' => $mahmoud->id, 'to_member_id' => $basem->id, 'amount' => 5000, 'settled_at' => '2026-10-01']);

    return [$user, $basem, $mahmoud, $sara];
}

test('the dashboard holds all-time balances across months, inactive members with a balance included', function () {
    [$user, $basem, $mahmoud, $sara] = seedLedger();
    // Basem: 30000 + 0 - 10000 - 5000 = 15000; Mahmoud: 5000 - 26000 = -21000; Sara: 9000 - 3000 = 6000.
    Member::factory()->inactive()->create(['name' => 'Nobody']); // zero balance: hidden

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('my_member_id', $basem->id)
            ->where('my_balance', 15000)
            ->has('members', 3)
            ->where('members.0', ['id' => $basem->id, 'name' => 'Basem', 'is_active' => true, 'balance' => 15000])
            ->where('members.1.balance', -21000)
            ->where('members.2', ['id' => $sara->id, 'name' => 'Sara', 'is_active' => false, 'balance' => 6000])
            ->where('members.2.id', $sara->id));
});

test('balances sum to zero and the Transfer Plan matches the Ledger and zeroes every balance', function () {
    [$user] = seedLedger();
    $balances = NetBalances::all();

    expect(array_sum($balances))->toBe(0);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(function (Assert $page) use ($balances) {
            $plan = Ledger::transferPlan($balances);
            $page->has('transfers', count($plan));
            foreach ($plan as $i => $line) {
                $page->where("transfers.$i.from", $line['from'])
                    ->where("transfers.$i.to", $line['to'])
                    ->where("transfers.$i.piasters", $line['piasters']);
            }

            $applied = $balances;
            foreach ($plan as $line) {
                $applied[$line['from']] += $line['piasters'];
                $applied[$line['to']] -= $line['piasters'];
            }
            expect(array_filter($applied))->toBeEmpty();
        });
});

test('soft-deleted bills and settlements are excluded', function () {
    [$user, $basem, $mahmoud] = seedLedger();
    Bill::query()->where('paid_by_member_id', $basem->id)->first()->delete();
    Settlement::query()->first()->delete();
    // Left: Sara's bill only: Sara +6000, Mahmoud -6000, Basem 0.

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('my_balance', 0)
            ->where('members.1.balance', -6000)
            ->has('recent_bills', 1));
});

test('the five most recent bills are listed newest first', function () {
    $user = User::factory()->create();
    foreach (range(1, 6) as $day) {
        $bill = Bill::factory()->create(['title' => "Bill $day", 'bill_date' => "2026-11-0$day", 'amount' => 100]);
        BillShare::factory()->create(['bill_id' => $bill->id, 'member_id' => $bill->paid_by_member_id, 'amount' => 100]);
    }

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent_bills', 5)
            ->where('recent_bills.0.title', 'Bill 6')
            ->where('recent_bills.0', Bill::firstWhere('title', 'Bill 6')->toRow())
            ->where('recent_bills.4.title', 'Bill 2'));
});

test('a user without a Member has no personal balance', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('my_balance', null));
});

test('the demo family has an owed keeper, an owing viewer, and Net Balances that sum to zero', function () {
    $this->seed(DemoSeeder::class);

    $this->actingAs(User::firstWhere('email', 'admin@example.test'))->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('my_balance', fn (int $balance) => $balance > 0));
    $this->actingAs(User::firstWhere('email', 'viewer@example.test'))->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('my_balance', fn (int $balance) => $balance < 0));
    expect(array_sum(NetBalances::all()))->toBe(0)
        ->and(Bill::max('bill_date'))->toBeLessThanOrEqual(today()->toDateString())
        ->and(Settlement::max('settled_at'))->toBeLessThanOrEqual(today()->toDateString());
});
