<?php

use App\Enums\BillCategory;
use App\Enums\SplitMode;
use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

/** Three active Members at 50/30/20 and a signed-in User linked to the first. */
function familyWithUser(): array
{
    $user = User::factory()->create();
    $basem = Member::factory()->for($user)->bps(5000)->create(['name' => 'Basem']);
    $mahmoud = Member::factory()->bps(3000)->create(['name' => 'Mahmoud']);
    $sara = Member::factory()->bps(2000)->create(['name' => 'Sara']);

    return [$user, $basem, $mahmoud, $sara];
}

function billPayload(int $payerId, array $overrides = []): array
{
    return [
        'title' => 'Electricity',
        'category' => 'electricity',
        'amount' => '100.01',
        'bill_date' => '2026-12-05',
        'paid_by_member_id' => $payerId,
        'notes' => 'November reading',
        ...$overrides,
    ];
}

test('guests cannot see or add bills', function () {
    $this->get(route('bills.index'))->assertRedirect(route('login'));
    $this->get(route('bills.create'))->assertRedirect(route('login'));
    $this->post(route('bills.store'), [])->assertRedirect(route('login'));
});

test('the create page offers members, categories and the user\'s own member as payer', function () {
    [$user, $basem] = familyWithUser();
    Member::factory()->inactive()->create();

    $this->actingAs($user)->get(route('bills.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bills/Create')
            ->where('payer_id', $basem->id)
            ->has('members', 4)
            ->has('categories', 6)
            ->where('categories.0', 'electricity')
            ->where('today', now()->toDateString()));
});

test('creating a bill freezes shares that match allocate and sum to the amount', function () {
    [$user, $basem, $mahmoud, $sara] = familyWithUser();

    $this->actingAs($user)->post(route('bills.store'), billPayload($mahmoud->id))
        ->assertRedirect();

    $bill = Bill::with('shares')->sole();
    $expected = Ledger::allocate(10001, [$basem->id => 5000, $mahmoud->id => 3000, $sara->id => 2000]);

    expect($bill->amount)->toBe(10001)
        ->and($bill->title)->toBe('Electricity')
        ->and($bill->category)->toBe(BillCategory::Electricity)
        ->and($bill->split_mode)->toBe(SplitMode::Default)
        ->and($bill->bill_date->toDateString())->toBe('2026-12-05')
        ->and($bill->paid_by_member_id)->toBe($mahmoud->id)
        ->and($bill->created_by_user_id)->toBe($user->id)
        ->and($bill->notes)->toBe('November reading')
        ->and($bill->shares->pluck('amount', 'member_id')->all())->toEqual($expected)
        ->and($bill->shares->sum('amount'))->toBe(10001)
        ->and($bill->shares->pluck('bps', 'member_id')->all())
        ->toEqual([$basem->id => 5000, $mahmoud->id => 3000, $sara->id => 2000]);

    $this->get(route('bills.show', $bill))->assertOk();
});

test('inactive members and members without a split are left out of the default split', function () {
    [$user, $basem, $mahmoud, $sara] = familyWithUser();
    Member::factory()->inactive()->bps(1000)->create();
    $newcomer = Member::factory()->create();

    $this->actingAs($user)->post(route('bills.store'), billPayload($basem->id));

    expect(Bill::sole()->shares->pluck('member_id')->sort()->values()->all())
        ->toBe([$basem->id, $mahmoud->id, $sara->id])
        ->not->toContain($newcomer->id);
});

test('a payer outside the participants is allowed', function () {
    [$user] = familyWithUser();
    $outsider = Member::factory()->inactive()->create();

    $this->actingAs($user)->post(route('bills.store'), billPayload($outsider->id))->assertRedirect();

    expect(Bill::sole()->paid_by_member_id)->toBe($outsider->id);
});

test('changing a default percentage afterwards leaves existing shares unchanged', function () {
    [$user, $basem, $mahmoud] = familyWithUser();
    $this->actingAs($user)->post(route('bills.store'), billPayload($basem->id));

    $before = Bill::sole()->shares->pluck('amount', 'member_id')->all();
    $basem->update(['default_bps' => 9000]);
    $mahmoud->update(['default_bps' => 0, 'is_active' => false]);

    expect(Bill::sole()->shares->pluck('amount', 'member_id')->all())->toEqual($before);
});

test('amounts parse to exact piasters', function (string $amount, int $piasters) {
    [$user, $basem] = familyWithUser();

    $this->actingAs($user)->post(route('bills.store'), billPayload($basem->id, ['amount' => $amount]))
        ->assertSessionHasNoErrors();

    $bill = Bill::sole();
    expect($bill->amount)->toBe($piasters)
        ->and($bill->shares->sum('amount'))->toBe($piasters);
})->with([
    ['0.01', 1],
    ['100.10', 10010],
    ['100.1', 10010],
    ['100', 10000],
    ['99999999.99', 9999999999],
]);

test('amounts typed with Arabic keyboard digits parse like ASCII ones', function (string $amount, int $piasters) {
    [$user, $basem] = familyWithUser();

    $this->actingAs($user)->post(route('bills.store'), billPayload($basem->id, ['amount' => $amount]))
        ->assertSessionHasNoErrors();

    expect(Bill::sole()->amount)->toBe($piasters);
})->with([
    'Arabic-Indic digits and decimal separator' => ['١٢٠٫٥٠', 12050],
    'Arabic-Indic digits with a dot' => ['٣٥٠.٧٥', 35075],
    'Persian digits' => ['۱۲۰', 12000],
]);

test('zero, negative, 3-decimal and malformed amounts are rejected', function (string $amount) {
    [$user, $basem] = familyWithUser();

    $this->actingAs($user)->post(route('bills.store'), billPayload($basem->id, ['amount' => $amount]))
        ->assertSessionHasErrors('amount');

    expect(Bill::count())->toBe(0);
})->with(['0', '0.00', '-5', '-0.01', '1.234', '1e3', 'abc', '', '100000000.00', '1,5']);

test('required fields, category, payer and date are validated', function () {
    [$user, $basem] = familyWithUser();

    $this->actingAs($user)->post(route('bills.store'), billPayload($basem->id, [
        'title' => '', 'category' => 'rent', 'paid_by_member_id' => 999, 'bill_date' => 'tomorrow',
    ]))->assertSessionHasErrors(['title', 'category', 'paid_by_member_id', 'bill_date']);
});

test('a bill cannot be saved when no active member has a default percentage', function () {
    $user = User::factory()->create();
    $member = Member::factory()->for($user)->create();

    $this->actingAs($user)->post(route('bills.store'), billPayload($member->id))
        ->assertSessionHasErrors('amount');

    expect(Bill::count())->toBe(0);
});

test('the database rejects a non-positive amount', function () {
    $member = Member::factory()->create();

    expect(fn () => Bill::factory()->create(['amount' => 0, 'paid_by_member_id' => $member->id]))
        ->toThrow(QueryException::class);
});
