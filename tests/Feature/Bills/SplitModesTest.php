<?php

use App\Enums\SplitMode;
use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use App\Queries\NetBalances;
use Inertia\Testing\AssertableInertia as Assert;

/** Basem 50%, Mahmoud 15%, Sara 35%; the signed-in User is Basem. */
function splitFamily(): array
{
    $user = User::factory()->create();
    $basem = Member::factory()->for($user)->bps(5000)->create(['name' => 'Basem']);
    $mahmoud = Member::factory()->bps(1500)->create(['name' => 'Mahmoud']);
    $sara = Member::factory()->bps(3500)->create(['name' => 'Sara']);

    return [$user, $basem, $mahmoud, $sara];
}

function splitPayload(int $payerId, array $overrides = []): array
{
    return [
        'title' => 'Plumber', 'category' => 'maintenance', 'amount' => '100.01',
        'bill_date' => '2026-12-05', 'paid_by_member_id' => $payerId, 'notes' => null,
        ...$overrides,
    ];
}

test('subset mode rescales the chosen defaults to 10000 and the shares sum to the total', function () {
    [$user, $basem, $mahmoud] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'subset', 'participants' => [$basem->id, $mahmoud->id],
    ]))->assertSessionHasNoErrors();

    $bill = Bill::sole();
    expect($bill->split_mode)->toBe(SplitMode::Subset)
        ->and($bill->shares->pluck('bps', 'member_id')->all())->toBe([$basem->id => 7692, $mahmoud->id => 2308])
        ->and($bill->shares->pluck('amount', 'member_id')->all())->toBe([$basem->id => 7693, $mahmoud->id => 2308])
        ->and($bill->shares->sum('amount'))->toBe(10001)
        ->and(Ledger::allocate(10001, $bill->shares->pluck('bps', 'member_id')->all()))
        ->toBe($bill->shares->pluck('amount', 'member_id')->all());
});

test('subset needs participants who exist and carry a default percentage', function (array $participants) {
    [$user, $basem] = splitFamily();
    $inactive = Member::factory()->inactive()->create();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'subset', 'participants' => array_map(fn ($p) => $p === 'inactive' ? $inactive->id : $p, $participants),
    ]))->assertSessionHasErrors();

    expect(Bill::count())->toBe(0);
})->with([[[]], [[999]], [['inactive']]]);

test('custom mode accepts percentages totalling exactly 100.00 and stores them', function () {
    [$user, $basem, $mahmoud, $sara] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id, $sara->id],
        'percentages' => [$basem->id => '33.33', $mahmoud->id => '33.33', $sara->id => '33.34'],
    ]))->assertSessionHasNoErrors();

    $bill = Bill::sole();
    expect($bill->split_mode)->toBe(SplitMode::Custom)
        ->and($bill->shares->pluck('bps', 'member_id')->all())
        ->toBe([$basem->id => 3333, $mahmoud->id => 3333, $sara->id => 3334])
        ->and($bill->shares->sum('amount'))->toBe(10001);
});

test('custom percentages typed with Arabic keyboard digits are accepted', function () {
    [$user, $basem, $mahmoud] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => '٦٢٫٥', $mahmoud->id => '٣٧٫٥'],
    ]))->assertSessionHasNoErrors();

    expect(Bill::sole()->shares->pluck('bps', 'member_id')->all())
        ->toBe([$basem->id => 6250, $mahmoud->id => 3750]);
});

test('a malformed custom percentage says how to write one, not the raw field name', function () {
    [$user, $basem, $mahmoud] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => 'half', $mahmoud->id => '50'],
    ]))->assertSessionHasErrors(["percentages.{$basem->id}" => __('bills.error.percentage')]);
});

test('a custom percentage above 100 is rejected on its own field', function (string $typed) {
    [$user, $basem, $mahmoud] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => $typed, $mahmoud->id => '50'],
    ]))->assertSessionHasErrors(["percentages.{$basem->id}" => __('bills.error.percentage')])
        ->assertSessionDoesntHaveErrors(['percentages', "percentages.{$mahmoud->id}"]);

    expect(Bill::count())->toBe(0);
})->with(['250', '100.01', '٢٥٠']);

test('editing: a custom percentage above 100 is rejected on its own field, in ASCII, Arabic or Persian digits', function (string $typed) {
    [$user, $basem, $mahmoud] = splitFamily();
    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id));
    $bill = Bill::sole();

    $this->actingAs($user)->put(route('bills.update', $bill), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => $typed, $mahmoud->id => '50'],
    ]))->assertSessionHasErrors(["percentages.{$basem->id}" => __('bills.error.percentage')])
        ->assertSessionDoesntHaveErrors(['percentages', "percentages.{$mahmoud->id}"]);

    expect($bill->fresh()->split_mode)->toBe(SplitMode::Default);
})->with(['250', '٢٥٠', '۲۵۰']);

test('editing: custom percentages typed with Persian digits are accepted', function () {
    [$user, $basem, $mahmoud] = splitFamily();
    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id));
    $bill = Bill::sole();

    $this->actingAs($user)->put(route('bills.update', $bill), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => '۶۲٫۵', $mahmoud->id => '۳۷.۵'],
    ]))->assertSessionHasNoErrors();

    expect($bill->fresh()->shares->pluck('bps', 'member_id')->all())
        ->toBe([$basem->id => 6250, $mahmoud->id => 3750]);
});

test('custom mode rejects any other total or a bad percentage', function (array $percentages) {
    [$user, $basem, $mahmoud] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'custom',
        'participants' => [$basem->id, $mahmoud->id],
        'percentages' => [$basem->id => $percentages[0], $mahmoud->id => $percentages[1]],
    ]))->assertSessionHasErrors();

    expect(Bill::count())->toBe(0);
})->with([[['50', '49.99']], [['50', '50.01']], [['100', '0']], [['60', 'abc']], [['-10', '110']], [['50.001', '49.999']]]);

test('custom mode needs a percentage for every participant', function () {
    [$user, $basem, $mahmoud] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'split_mode' => 'custom', 'participants' => [$basem->id, $mahmoud->id], 'percentages' => [$basem->id => '100'],
    ]))->assertSessionHasErrors();
});

test('a payer who is not a participant is accepted and credited', function () {
    [$user, $basem, $mahmoud, $sara] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, [
        'amount' => '100.00', 'split_mode' => 'subset', 'participants' => [$mahmoud->id, $sara->id],
    ]))->assertSessionHasNoErrors();

    expect(Bill::sole()->shares->pluck('member_id')->all())->not->toContain($basem->id)
        ->and(NetBalances::all()[$basem->id])->toBe(10000);
});

test('the unknown split mode is rejected', function () {
    [$user, $basem] = splitFamily();

    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, ['split_mode' => 'weird']))
        ->assertSessionHasErrors('split_mode');
});

test('editing round-trips the mode and participants and can switch modes', function (string $mode) {
    [$user, $basem, $mahmoud, $sara] = splitFamily();
    $extra = $mode === 'custom'
        ? ['participants' => [$mahmoud->id, $sara->id], 'percentages' => [$mahmoud->id => '25.50', $sara->id => '74.50']]
        : ['participants' => [$mahmoud->id, $sara->id]];
    $this->actingAs($user)->post(route('bills.store'), splitPayload($basem->id, ['split_mode' => $mode, ...$extra]));
    $bill = Bill::sole();

    $this->get(route('bills.edit', $bill))->assertInertia(fn (Assert $page) => $page
        ->where('bill.split_mode', $mode)
        ->where('bill.participants', [$mahmoud->id, $sara->id])
        ->where('bill.percentages', $mode === 'custom'
            ? [(string) $mahmoud->id => '25.50', (string) $sara->id => '74.50']
            : []));

    $this->put(route('bills.update', $bill), splitPayload($basem->id, ['split_mode' => 'subset', 'participants' => [$sara->id]]))
        ->assertSessionHasNoErrors();

    $bill->refresh();
    expect($bill->split_mode)->toBe(SplitMode::Subset)
        ->and($bill->shares->pluck('amount', 'member_id')->all())->toBe([$sara->id => 10001]);

    $this->put(route('bills.update', $bill), splitPayload($basem->id))->assertSessionHasNoErrors();
    expect($bill->fresh()->split_mode)->toBe(SplitMode::Default)->and($bill->shares()->count())->toBe(3);
})->with(['subset', 'custom']);

test('the forms receive each member default percentage for the live preview', function () {
    [$user] = splitFamily();

    $this->actingAs($user)->get(route('bills.create'))->assertInertia(fn (Assert $page) => $page
        ->where('members.0.default_bps', 5000));
});

test('posting the edit page values back unchanged leaves the shares identical in every split mode', function (string $mode) {
    [$user, $basem, $mahmoud, $sara] = splitFamily();
    $payload = splitPayload($basem->id, [
        'split_mode' => $mode,
        ...match ($mode) {
            'default' => [],
            'subset' => ['participants' => [$basem->id, $mahmoud->id]],
            'custom' => ['participants' => [$basem->id, $mahmoud->id, $sara->id], 'percentages' => [$basem->id => '33.33', $mahmoud->id => '33.33', $sara->id => '33.34']],
        },
    ]);
    $this->actingAs($user)->post(route('bills.store'), $payload)->assertSessionHasNoErrors();
    $bill = Bill::sole();
    $before = $bill->shares->map->only(['member_id', 'bps', 'amount'])->all();

    $values = [];
    $this->get(route('bills.edit', $bill))->assertInertia(function (Assert $page) use (&$values) {
        $values = $page->toArray()['props']['bill'];
    });

    $this->put(route('bills.update', $bill), [
        ...collect($values)->only(['title', 'category', 'amount', 'bill_date', 'paid_by_member_id', 'notes', 'split_mode', 'participants'])->all(),
        'percentages' => $values['percentages'],
    ])->assertSessionHasNoErrors();

    expect($bill->fresh()->shares->map->only(['member_id', 'bps', 'amount'])->all())->toBe($before);
})->with(['default', 'subset', 'custom']);
