<?php

use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** Basem 50%, Mahmoud 30%, Sara 20%; the signed-in User is Basem. Returns the Bill saved through the app in $mode. */
function savedBill(string $mode): array
{
    $user = User::factory()->create();
    $basem = Member::factory()->for($user)->bps(5000)->create(['name' => 'Basem']);
    $mahmoud = Member::factory()->bps(3000)->create(['name' => 'Mahmoud']);
    $sara = Member::factory()->bps(2000)->create(['name' => 'Sara']);

    test()->actingAs($user)->post(route('bills.store'), frozenPayload($basem, [
        'split_mode' => $mode,
        ...($mode === 'subset' ? ['participants' => [$basem->id, $mahmoud->id]] : []),
    ]))->assertSessionHasNoErrors();

    return [Bill::sole(), $user, $basem, $mahmoud, $sara];
}

function frozenPayload(Member $payer, array $overrides = []): array
{
    return [
        'title' => 'Plumber', 'category' => 'maintenance', 'amount' => '100.01',
        'bill_date' => '2026-12-05', 'paid_by_member_id' => $payer->id, 'notes' => null,
        ...$overrides,
    ];
}

function shareRows(Bill $bill): array
{
    return $bill->fresh()->shares->map->only(['member_id', 'bps', 'amount'])->all();
}

/** The Split Rules change after the Bill was saved: Basem 20%, Mahmoud 30%, Sara 50%. */
function changeSplitRules(Member ...$members): void
{
    foreach ($members as $member) {
        $member->update(['default_bps' => ['Basem' => 2000, 'Mahmoud' => 3000, 'Sara' => 5000][$member->name]]);
    }
}

test('editing only the title keeps the shares after the Split Rules change', function (string $mode) {
    [$bill, $user, $basem, $mahmoud, $sara] = savedBill($mode);
    $before = shareRows($bill);
    changeSplitRules($basem, $mahmoud, $sara);

    $this->actingAs($user)->put(route('bills.update', $bill), frozenPayload($basem, [
        'title' => 'Renamed', 'split_mode' => $mode,
        ...($mode === 'subset' ? ['participants' => [$basem->id, $mahmoud->id]] : []),
    ]))->assertSessionHasNoErrors();

    expect($bill->fresh()->title)->toBe('Renamed')->and(shareRows($bill))->toBe($before);
})->with(['default', 'subset']);

test('editing the payer, date and notes keeps the shares after the Split Rules change', function () {
    [$bill, $user, $basem, $mahmoud, $sara] = savedBill('default');
    $before = shareRows($bill);
    changeSplitRules($basem, $mahmoud, $sara);

    $this->actingAs($user)->put(route('bills.update', $bill), frozenPayload($mahmoud, [
        'bill_date' => '2026-11-01', 'notes' => 'Corrected',
    ]))->assertSessionHasNoErrors();

    expect($bill->fresh()->paid_by_member_id)->toBe($mahmoud->id)->and(shareRows($bill))->toBe($before);
});

test('changing the amount of a Default Bill reallocates it with the frozen basis points', function () {
    [$bill, $user, $basem, $mahmoud, $sara] = savedBill('default');
    changeSplitRules($basem, $mahmoud, $sara);

    $this->actingAs($user)->put(route('bills.update', $bill), frozenPayload($basem, ['amount' => '333.33']))
        ->assertSessionHasNoErrors();

    expect(shareRows($bill))->toBe([
        ['member_id' => $basem->id, 'bps' => 5000, 'amount' => 16666],
        ['member_id' => $mahmoud->id, 'bps' => 3000, 'amount' => 10000],
        ['member_id' => $sara->id, 'bps' => 2000, 'amount' => 6667],
    ]);
});

test('changing the participants of a Subset Bill rescales it from the current Split Rules', function () {
    [$bill, $user, $basem, $mahmoud, $sara] = savedBill('subset');
    changeSplitRules($basem, $mahmoud, $sara);

    $this->actingAs($user)->put(route('bills.update', $bill), frozenPayload($basem, [
        'split_mode' => 'subset', 'participants' => [$basem->id, $sara->id],
    ]))->assertSessionHasNoErrors();

    expect($bill->fresh()->shares->pluck('bps', 'member_id')->all())->toBe([$basem->id => 2857, $sara->id => 7143]);
});

test('switching the Split Mode reads the current Split Rules', function () {
    [$bill, $user, $basem, $mahmoud, $sara] = savedBill('subset');
    changeSplitRules($basem, $mahmoud, $sara);

    $this->actingAs($user)->put(route('bills.update', $bill), frozenPayload($basem))->assertSessionHasNoErrors();

    expect($bill->fresh()->shares->pluck('bps', 'member_id')->all())
        ->toBe([$basem->id => 2000, $mahmoud->id => 3000, $sara->id => 5000]);
});

test('a Member made inactive since stays on the Default Bill with their old percentage', function () {
    [$bill, $user, $basem, $mahmoud, $sara] = savedBill('default');
    $before = shareRows($bill);
    $sara->update(['is_active' => false, 'default_bps' => 0]);
    $mahmoud->update(['default_bps' => 5000]);

    $this->actingAs($user)->get(route('bills.edit', $bill))->assertInertia(fn (Assert $page) => $page
        ->where('bill.frozen_bps', [(string) $basem->id => 5000, (string) $mahmoud->id => 3000, (string) $sara->id => 2000]));

    $this->put(route('bills.update', $bill), frozenPayload($basem, ['title' => 'Renamed']))->assertSessionHasNoErrors();

    expect(shareRows($bill))->toBe($before);
});

test('the edit page sends no frozen basis points for a Custom Bill', function () {
    [$user, $basem, $mahmoud] = [User::factory()->create(), ...Member::factory()->count(2)->bps(5000)->create()];
    $this->actingAs($user)->post(route('bills.store'), frozenPayload($basem, [
        'split_mode' => 'custom', 'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => '60', $mahmoud->id => '40'],
    ]));

    $this->get(route('bills.edit', Bill::sole()))->assertInertia(fn (Assert $page) => $page->where('bill.frozen_bps', []));
});
