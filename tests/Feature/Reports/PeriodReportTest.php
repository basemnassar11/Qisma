<?php

use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Ahmed (50%) and Basem (50%).
 *  Oct: Ahmed pays 300.00, split 150/150 (Basem's debt stays unpaid).
 *  Nov: Basem pays 100.00, split 50/50; Basem sends Ahmed 40.00.
 *  Dec: Ahmed pays 200.00, split 100/100; Basem sends Ahmed 10.00.
 */
function seedReportFixture(): void
{
    $ahmed = Member::factory()->bps(5000)->create(['name' => 'Ahmed']);
    $basem = Member::factory()->bps(5000)->create(['name' => 'Basem']);

    $bill = function (Member $payer, int $amount, string $date) use ($ahmed, $basem) {
        $bill = Bill::factory()->create(['paid_by_member_id' => $payer->id, 'amount' => $amount, 'bill_date' => $date]);
        foreach ([$ahmed, $basem] as $member) {
            BillShare::factory()->create(['bill_id' => $bill->id, 'member_id' => $member->id, 'amount' => intdiv($amount, 2)]);
        }
    };

    $bill($ahmed, 30000, '2026-10-10');
    $bill($basem, 10000, '2026-11-05');
    $bill($ahmed, 20000, '2026-12-02');
    Settlement::factory()->create(['from_member_id' => $basem->id, 'to_member_id' => $ahmed->id, 'amount' => 4000, 'settled_at' => '2026-11-20']);
    Settlement::factory()->create(['from_member_id' => $basem->id, 'to_member_id' => $ahmed->id, 'amount' => 1000, 'settled_at' => '2026-12-03']);
}

/** @param  string|array<string, string>  $period  a "Y-m" month or a query such as ['from' => …, 'to' => …] */
function reportPage(string|array $period): Closure
{
    $query = is_string($period) ? ['month' => $period] : $period;

    return fn () => test()->actingAs(User::factory()->create())->get(route('reports.show', $query));
}

test('guests are redirected to login', function () {
    $this->get(route('reports.show'))->assertRedirect(route('login'));
});

test('the report defaults to the current Period', function () {
    $this->actingAs(User::factory()->create())->get(route('reports.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Show')
            ->where('report.period.from', now()->startOfMonth()->toDateString()));
});

test('a malformed Period falls back to the current Period', function () {
    $this->actingAs(User::factory()->create())->get(route('reports.show', ['month' => 'nope']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('report.period.from', now()->startOfMonth()->toDateString()));
});

test('the KPI totals match the hand-computed values', function () {
    seedReportFixture();

    // Nov: Bills 100.00, Settled 40.00. Closing: Ahmed 300-150-50-40 = +60.00, Basem 100+40-150-50 = -60.00.
    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page
        ->where('report.totals', ['bills' => 10000, 'settled' => 4000, 'unsettled' => 6000]));
});

test('each Member row shows paid and Share in the Period and the closing Net Balance', function () {
    seedReportFixture();

    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page
        ->has('report.members', 2)
        ->where('report.members.0', ['id' => 1, 'name' => 'Ahmed', 'is_active' => true, 'default_bps' => 5000, 'paid' => 0, 'share' => 5000, 'balance' => 6000])
        ->where('report.members.1', ['id' => 2, 'name' => 'Basem', 'is_active' => true, 'default_bps' => 5000, 'paid' => 10000, 'share' => 5000, 'balance' => -6000]));
});

test('an unpaid debt from the previous month carries into the closing balance', function () {
    seedReportFixture();

    // Nov has no Bill paid by Ahmed, yet he closes +60.00 because of October's 300.00 Bill.
    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page
        ->where('report.members.0.paid', 0)
        ->where('report.members.0.balance', 6000));
});

test('activity in the following month does not change this Period', function () {
    seedReportFixture();

    // Oct closing: Ahmed +150.00, Basem -150.00, whatever happened in Nov and Dec.
    reportPage('2026-10')()->assertInertia(fn (Assert $page) => $page
        ->where('report.members.0.balance', 15000)
        ->where('report.members.1.balance', -15000)
        ->where('report.totals', ['bills' => 30000, 'settled' => 0, 'unsettled' => 15000])
        ->has('report.transfers', 1)
        ->where('report.transfers.0', ['from' => 2, 'to' => 1, 'piasters' => 15000]));
});

test('the Transfer Plan settles the closing balances', function () {
    seedReportFixture();

    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page
        ->where('report.transfers', [['from' => 2, 'to' => 1, 'piasters' => 6000]]));
});

test('itemized Bills and Settlements belong to the Period and skip deleted rows', function () {
    seedReportFixture();
    Bill::factory()->create(['title' => 'Gone', 'bill_date' => '2026-11-09', 'amount' => 999])->delete();
    Settlement::factory()->create(['settled_at' => '2026-11-21', 'amount' => 999])->delete();

    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page
        ->has('report.bills', 1)
        ->where('report.bills.0.amount', 10000)
        ->where('report.bills.0.payer', 'Basem')
        ->has('report.settlements', 1)
        ->where('report.settlements.0', fn ($line) => $line['amount'] === 4000
            && $line['from'] === 'Basem' && $line['to'] === 'Ahmed' && $line['settled_at'] === '2026-11-20'));
});

test('an empty Period shows zeros and an empty plan', function () {
    Member::factory()->bps(10000)->create(['name' => 'Ahmed']);

    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page
        ->where('report.totals', ['bills' => 0, 'settled' => 0, 'unsettled' => 0])
        ->where('report.members.0.paid', 0)
        ->where('report.members.0.share', 0)
        ->where('report.members.0.balance', 0)
        ->where('report.transfers', [])
        ->where('report.bills', [])
        ->where('report.settlements', []));
});

test('inactive Members show only when they have activity or a balance in the Period', function () {
    seedReportFixture();
    Member::factory()->inactive()->create(['name' => 'Quiet']);

    reportPage('2026-11')()->assertInertia(fn (Assert $page) => $page->has('report.members', 2));
});

test('a from–to report keeps activity inside the range and closes balances as of its last day', function () {
    seedReportFixture();

    // 5 Nov – 2 Dec: Bills 100.00 + 200.00, Settled 40.00 (the 3 Dec one is after `to`).
    // Closing on 2 Dec: Ahmed 300+200-150-50-100-40 = +160.00, Basem -160.00.
    reportPage(['from' => '2026-11-05', 'to' => '2026-12-02'])()->assertInertia(fn (Assert $page) => $page
        ->where('report.totals', ['bills' => 30000, 'settled' => 4000, 'unsettled' => 16000])
        ->has('report.bills', 2)
        ->has('report.settlements', 1)
        ->where('report.transfers', [['from' => 2, 'to' => 1, 'piasters' => 16000]]));
});

test('the report label and filename follow the kind of Period', function (array|string $period, string $locale, string $kind, string $label, string $filename) {
    $user = User::factory()->create(['locale' => $locale]);
    $query = is_string($period) ? ['month' => $period] : $period;

    $this->actingAs($user)->get(route('reports.show', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('report.period.kind', $kind)
            ->where('report.period.label', $label)
            ->where('report.period.filename', $filename));
})->with([
    'month' => ['2026-03', 'en', 'month', 'March 2026', 'qisma-2026-03'],
    'month as from–to' => [['from' => '2026-03-01', 'to' => '2026-03-31'], 'en', 'month', 'March 2026', 'qisma-2026-03'],
    'month (ar)' => ['2026-03', 'ar', 'month', 'مارس 2026', 'qisma-2026-03'],
    'year' => [['from' => '2026-01-01', 'to' => '2026-12-31'], 'en', 'year', '2026', 'qisma-2026'],
    'year (ar)' => [['from' => '2026-01-01', 'to' => '2026-12-31'], 'ar', 'year', '2026', 'qisma-2026'],
    'range' => [['from' => '2026-08-12', 'to' => '2026-08-20'], 'en', 'range', '12 Aug – 20 Aug 2026', 'qisma-2026-08-12_2026-08-20'],
    'range (ar)' => [['from' => '2026-08-12', 'to' => '2026-08-20'], 'ar', 'range', '12 أغسطس – 20 أغسطس 2026', 'qisma-2026-08-12_2026-08-20'],
    'range across years' => [['from' => '2025-12-28', 'to' => '2026-01-03'], 'en', 'range', '28 Dec 2025 – 3 Jan 2026', 'qisma-2025-12-28_2026-01-03'],
]);
