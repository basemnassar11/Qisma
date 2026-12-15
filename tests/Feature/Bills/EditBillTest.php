<?php

use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use App\Queries\NetBalances;
use Inertia\Testing\AssertableInertia as Assert;

/** A 100.01 Bill created through the app by the first User, plus a second ordinary User and an admin. */
function billWithOwner(): array
{
    $owner = User::factory()->create();
    $basem = Member::factory()->for($owner)->bps(5000)->create(['name' => 'Basem']);
    $mahmoud = Member::factory()->bps(3000)->create(['name' => 'Mahmoud']);
    $sara = Member::factory()->bps(2000)->create(['name' => 'Sara']);

    test()->actingAs($owner)->post(route('bills.store'), [
        'title' => 'Electricity', 'category' => 'electricity', 'amount' => '100.01',
        'bill_date' => '2026-12-05', 'paid_by_member_id' => $basem->id, 'notes' => null,
    ])->assertRedirect();

    return [Bill::sole(), $owner, $basem, $mahmoud, $sara];
}

function editPayload(Bill $bill, array $overrides = []): array
{
    return [
        'title' => 'Water',
        'category' => 'water',
        'amount' => '250.00',
        'bill_date' => '2026-12-07',
        'paid_by_member_id' => $bill->paid_by_member_id,
        'notes' => 'Updated',
        ...$overrides,
    ];
}

test('the creator can update a bill', function () {
    [$bill, $owner] = billWithOwner();

    $this->actingAs($owner)->put(route('bills.update', $bill), editPayload($bill))
        ->assertRedirect(route('bills.show', $bill));

    expect($bill->fresh())
        ->title->toBe('Water')
        ->amount->toBe(25000)
        ->notes->toBe('Updated')
        ->created_by_user_id->toBe($owner->id);
});

test('an admin can update any bill', function () {
    [$bill] = billWithOwner();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('bills.update', $bill), editPayload($bill))
        ->assertRedirect();

    expect($bill->fresh()->title)->toBe('Water');
});

test('another user cannot edit or delete a bill', function () {
    [$bill] = billWithOwner();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('bills.edit', $bill))->assertForbidden();
    $this->actingAs($other)->put(route('bills.update', $bill), editPayload($bill))->assertForbidden();
    $this->actingAs($other)->delete(route('bills.destroy', $bill))->assertForbidden();

    expect($bill->fresh())->title->toBe('Electricity')->deleted_at->toBeNull();
});

test('guests are sent to login', function () {
    [$bill] = billWithOwner();
    auth()->logout();

    $this->get(route('bills.edit', $bill))->assertRedirect(route('login'));
    $this->put(route('bills.update', $bill), [])->assertRedirect(route('login'));
    $this->delete(route('bills.destroy', $bill))->assertRedirect(route('login'));
});

test('the edit page is prefilled and tells the form what the user may do', function () {
    [$bill, $owner] = billWithOwner();

    $this->actingAs($owner)->get(route('bills.edit', $bill))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bills/Edit')
            ->where('bill.id', $bill->id)
            ->where('bill.title', 'Electricity')
            ->where('bill.amount', '100.01')
            ->where('bill.bill_date', '2026-12-05')
            ->has('members', 3)
            ->has('categories', 6));
});

test('the show page reports whether the user can edit and delete', function () {
    [$bill, $owner] = billWithOwner();

    $this->actingAs($owner)->get(route('bills.show', $bill))
        ->assertInertia(fn (Assert $page) => $page->where('can.update', true)->where('can.delete', true));
    $this->actingAs(User::factory()->create())->get(route('bills.show', $bill))
        ->assertInertia(fn (Assert $page) => $page->where('can.update', false)->where('can.delete', false));
});

test('editing the amount recomputes shares that sum to the new total', function () {
    [$bill, $owner, $basem, $mahmoud, $sara] = billWithOwner();

    $this->actingAs($owner)->put(route('bills.update', $bill), editPayload($bill, ['amount' => '333.33']))
        ->assertSessionHasNoErrors();

    $shares = $bill->fresh()->shares;
    expect($shares)->toHaveCount(3)
        ->and($shares->sum('amount'))->toBe(33333)
        ->and($shares->pluck('member_id')->all())->toBe([$basem->id, $mahmoud->id, $sara->id])
        ->and(BillShare::where('bill_id', $bill->id)->count())->toBe(3);
});

test('editing keeps the original creator and validates like creating', function () {
    [$bill] = billWithOwner();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('bills.update', $bill), editPayload($bill, ['amount' => '0']))
        ->assertSessionHasErrors('amount');
    $this->actingAs($admin)->put(route('bills.update', $bill), editPayload($bill))->assertSessionHasNoErrors();

    expect($bill->fresh()->created_by_user_id)->not->toBe($admin->id);
});

test('the creator can delete a bill softly and an admin can too', function () {
    [$bill, $owner] = billWithOwner();

    $this->actingAs($owner)->delete(route('bills.destroy', $bill))->assertRedirect(route('bills.index'));
    expect(Bill::count())->toBe(0)->and(Bill::withTrashed()->count())->toBe(1);

    $second = Bill::factory()->create();
    $this->actingAs(User::factory()->admin()->create())->delete(route('bills.destroy', $second))->assertRedirect();
    expect(Bill::count())->toBe(0);
});

test('a soft-deleted bill is hidden from lists and its shares leave the balances', function () {
    [$bill, $owner, $basem, $mahmoud, $sara] = billWithOwner();
    expect(NetBalances::all())->toBe([$basem->id => 5000, $mahmoud->id => -3000, $sara->id => -2000]);

    $this->actingAs($owner)->delete(route('bills.destroy', $bill));

    $this->get(route('bills.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page->has('bills.data', 0));
    $this->get(route('bills.show', $bill))->assertNotFound();
    expect(NetBalances::all())->toBe([$basem->id => 0, $mahmoud->id => 0, $sara->id => 0]);
});

test('a member with history cannot be deleted, one without can', function (string $history) {
    $admin = User::factory()->admin()->create();
    $member = Member::factory()->create();
    $other = Member::factory()->create();

    match ($history) {
        'paid bill' => Bill::factory()->create(['paid_by_member_id' => $member->id]),
        'share' => BillShare::factory()->create(['member_id' => $member->id]),
        'settlement sent' => Settlement::factory()->create(['from_member_id' => $member->id, 'to_member_id' => $other->id]),
        'settlement received' => Settlement::factory()->create(['from_member_id' => $other->id, 'to_member_id' => $member->id]),
        'deleted bill' => Bill::factory()->create(['paid_by_member_id' => $member->id])->delete(),
    };

    $this->actingAs($admin)->delete(route('members.destroy', $member))->assertRedirect(route('members.index'));

    expect(Member::find($member->id))->not->toBeNull();
})->with(['paid bill', 'share', 'settlement sent', 'settlement received', 'deleted bill']);

test('a member with no history is deleted by an admin only', function () {
    $member = Member::factory()->create();

    $this->actingAs(User::factory()->create())->delete(route('members.destroy', $member))->assertForbidden();
    expect(Member::find($member->id))->not->toBeNull();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('members.destroy', $member))->assertRedirect(route('members.index'));
    expect(Member::find($member->id))->toBeNull();
});

test('editing with Arabic-Indic or Persian digits saves the same piasters as ASCII', function (string $amount, int $piasters) {
    [$bill, $owner] = billWithOwner();

    $this->actingAs($owner)->put(route('bills.update', $bill), editPayload($bill, ['amount' => $amount]))
        ->assertSessionHasNoErrors();

    expect($bill->fresh()->amount)->toBe($piasters);
})->with([
    'Arabic-Indic digits and decimal separator' => ['١٢٠٫٥٠', 12050],
    'Persian digits' => ['۱۲۰', 12000],
]);

test('editing rejects zero and three-decimal amounts', function (string $amount) {
    [$bill, $owner] = billWithOwner();

    $this->actingAs($owner)->put(route('bills.update', $bill), editPayload($bill, ['amount' => $amount]))
        ->assertSessionHasErrors('amount');

    expect($bill->fresh()->amount)->toBe(10001);
})->with(['0', '0.00', '١٫٢٣٤', '1.234']);
