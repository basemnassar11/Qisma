<?php

use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use App\Queries\NetBalances;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

function settlementPayload(Member $from, Member $to, array $overrides = []): array
{
    return [
        'from_member_id' => $from->id,
        'to_member_id' => $to->id,
        'amount' => '350.25',
        'settled_at' => '2026-12-05',
        'note' => 'WhatsApp transfer',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->basem = Member::factory()->create(['name' => 'Basem']);
    $this->mahmoud = Member::factory()->create(['name' => 'Mahmoud']);
    $this->user = User::factory()->create();
});

test('guests are redirected to login', function () {
    $this->get(route('settlements.index'))->assertRedirect(route('login'));
    $this->post(route('settlements.store'), [])->assertRedirect(route('login'));
});

test('any signed-in user records a settlement stored in piasters', function () {
    $this->actingAs($this->user)
        ->post(route('settlements.store'), settlementPayload($this->mahmoud, $this->basem))
        ->assertRedirect(route('settlements.index', ['month' => '2026-12']));

    $settlement = Settlement::sole();

    expect($settlement->amount)->toBe(35025)
        ->and($settlement->from_member_id)->toBe($this->mahmoud->id)
        ->and($settlement->to_member_id)->toBe($this->basem->id)
        ->and($settlement->settled_at->toDateString())->toBe('2026-12-05')
        ->and($settlement->note)->toBe('WhatsApp transfer')
        ->and($settlement->created_by_user_id)->toBe($this->user->id);
});

test('amounts parse exactly; zero, negative, 3-decimal and junk are rejected', function (string $input, ?int $piasters) {
    $response = $this->actingAs($this->user)
        ->post(route('settlements.store'), settlementPayload($this->mahmoud, $this->basem, ['amount' => $input]));

    if ($piasters === null) {
        $response->assertSessionHasErrors('amount');
        expect(Settlement::count())->toBe(0);
    } else {
        $response->assertSessionHasNoErrors();
        expect(Settlement::sole()->amount)->toBe($piasters);
    }
})->with([
    ['0.01', 1],
    ['100.10', 10010],
    ['99999999.99', 9999999999],
    ['5', 500],
    ['0', null],
    ['0.00', null],
    ['-5', null],
    ['1.234', null],
    ['abc', null],
]);

test('paying yourself is rejected by validation and by the database', function () {
    $this->actingAs($this->user)
        ->post(route('settlements.store'), settlementPayload($this->basem, $this->basem))
        ->assertSessionHasErrors('to_member_id');

    expect(Settlement::count())->toBe(0);

    expect(fn () => Settlement::factory()->create([
        'from_member_id' => $this->basem->id,
        'to_member_id' => $this->basem->id,
    ]))->toThrow(QueryException::class);
});

test('the database rejects non-positive amounts', function () {
    expect(fn () => Settlement::factory()->create(['amount' => 0]))->toThrow(QueryException::class);
});

test('members must exist', function () {
    $this->actingAs($this->user)
        ->post(route('settlements.store'), settlementPayload($this->basem, $this->mahmoud, ['to_member_id' => 999]))
        ->assertSessionHasErrors('to_member_id');
});

test('an overpayment is saved and flagged with a warning', function () {
    // Mahmoud owes 100.00 (Basem already sent him that), then Mahmoud pays 150.00.
    Settlement::factory()->create(['from_member_id' => $this->basem->id, 'to_member_id' => $this->mahmoud->id, 'amount' => 10000]);

    $this->actingAs($this->user)
        ->post(route('settlements.store'), settlementPayload($this->mahmoud, $this->basem, ['amount' => '150.00']))
        ->assertRedirect();

    expect(Settlement::count())->toBe(2);

    $this->get(route('settlements.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page->hasFlash('toast.type', 'warning'));
});

test('an exact repayment is saved without a warning', function () {
    Settlement::factory()->create(['from_member_id' => $this->basem->id, 'to_member_id' => $this->mahmoud->id, 'amount' => 10000]);

    $this->actingAs($this->user)
        ->post(route('settlements.store'), settlementPayload($this->mahmoud, $this->basem, ['amount' => '100.00']));

    $this->get(route('settlements.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page->missingFlash('toast'));
});

test('the creator can update and delete; the settlement is soft deleted', function () {
    $settlement = Settlement::factory()->for($this->user, 'creator')->create(['amount' => 1000]);

    $this->actingAs($this->user)
        ->put(route('settlements.update', $settlement), settlementPayload($this->basem, $this->mahmoud, ['amount' => '12.50']))
        ->assertRedirect();

    expect($settlement->fresh()->amount)->toBe(1250);

    $this->delete(route('settlements.destroy', $settlement))->assertRedirect();

    expect(Settlement::count())->toBe(0)
        ->and(Settlement::withTrashed()->count())->toBe(1);
});

test('admins can update and delete anyone\'s settlement', function () {
    $settlement = Settlement::factory()->for($this->user, 'creator')->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('settlements.update', $settlement), settlementPayload($this->basem, $this->mahmoud))
        ->assertRedirect();
    $this->delete(route('settlements.destroy', $settlement))->assertRedirect();

    expect(Settlement::count())->toBe(0);
});

test('other users get 403 on edit, update and delete', function () {
    $settlement = Settlement::factory()->for($this->user, 'creator')->create(['amount' => 1000]);

    $this->actingAs(User::factory()->create());

    $this->get(route('settlements.edit', $settlement))->assertForbidden();
    $this->put(route('settlements.update', $settlement), settlementPayload($this->basem, $this->mahmoud))->assertForbidden();
    $this->delete(route('settlements.destroy', $settlement))->assertForbidden();

    expect($settlement->fresh()->amount)->toBe(1000)
        ->and(Settlement::count())->toBe(1);
});

test('soft-deleted settlements are left out of balances', function () {
    $keep = Settlement::factory()->create(['from_member_id' => $this->basem->id, 'to_member_id' => $this->mahmoud->id, 'amount' => 5000]);
    $gone = Settlement::factory()->create(['from_member_id' => $this->basem->id, 'to_member_id' => $this->mahmoud->id, 'amount' => 2000]);

    expect(NetBalances::all())->toBe([$this->basem->id => 7000, $this->mahmoud->id => -7000]);

    $gone->delete();

    expect(NetBalances::all())->toBe([$this->basem->id => 5000, $this->mahmoud->id => -5000]);
});

test('the Period filter lists only that Period, newest first', function () {
    Settlement::factory()->create(['settled_at' => '2026-11-30', 'note' => 'nov']);
    Settlement::factory()->create(['settled_at' => '2026-12-01', 'note' => 'dec-early']);
    Settlement::factory()->create(['settled_at' => '2026-12-31', 'note' => 'dec-late']);
    Settlement::factory()->create(['settled_at' => '2027-01-01', 'note' => 'jan']);

    $this->actingAs($this->user)
        ->get(route('settlements.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settlements/Index')
            ->where('period.from', '2026-12-01')
            ->where('period.to', '2026-12-31')
            ->has('settlements', 2)
            ->where('settlements.0.note', 'dec-late')
            ->where('settlements.1.note', 'dec-early'));
});

test('the list defaults to the current Period and ignores a malformed month', function () {
    $this->travelTo('2026-12-13');
    Settlement::factory()->create(['settled_at' => '2026-12-02']);
    Settlement::factory()->create(['settled_at' => '2026-10-02']);

    foreach ([[], ['month' => 'garbage'], ['from' => '2026-12-20', 'to' => '2026-10-01']] as $query) {
        $this->actingAs($this->user)
            ->get(route('settlements.index', $query))
            ->assertInertia(fn (Assert $page) => $page->where('period.from', '2026-12-01')->has('settlements', 1));
    }
});

test('a from–to Period lists Settlements on both end days and totals them', function () {
    Settlement::factory()->create(['settled_at' => '2026-08-11', 'amount' => 1]);
    Settlement::factory()->create(['settled_at' => '2026-08-12', 'amount' => 100]);
    Settlement::factory()->create(['settled_at' => '2026-08-20', 'amount' => 200]);
    Settlement::factory()->create(['settled_at' => '2026-08-21', 'amount' => 4]);

    $this->actingAs($this->user)
        ->get(route('settlements.index', ['from' => '2026-08-12', 'to' => '2026-08-20']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period.kind', 'range')
            ->has('settlements', 2)
            ->where('totals.all', 300));
});

test('list rows tell the viewer what they may do', function () {
    Settlement::factory()->for($this->user, 'creator')->create(['settled_at' => '2026-12-02']);
    Settlement::factory()->create(['settled_at' => '2026-12-03']);

    $this->actingAs($this->user)
        ->get(route('settlements.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('settlements.0.can.update', false)
            ->where('settlements.1.can.update', true)
            ->where('settlements.1.can.delete', true));
});

test('the create form accepts from, to and amount (piasters) as a prefill', function () {
    $this->actingAs($this->user)
        ->get(route('settlements.create', ['from' => $this->mahmoud->id, 'to' => $this->basem->id, 'amount' => 35025]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settlements/Form')
            ->where('prefill', ['from' => $this->mahmoud->id, 'to' => $this->basem->id, 'amount' => 35025])
            ->has('members', 2)
            ->has('balances'));
});

test('invalid prefill values are ignored, and from defaults to the user\'s own member', function () {
    Member::factory()->for($this->user)->create();
    $own = Member::firstWhere('user_id', $this->user->id);

    $this->actingAs($this->user)
        ->get(route('settlements.create', ['from' => 'x', 'to' => 999, 'amount' => -4]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('prefill', ['from' => $own->id, 'to' => null, 'amount' => null]));
});

test('net balances combine bills, shares and settlements, ignoring soft-deleted bills', function () {
    $bill = Bill::factory()->create(['paid_by_member_id' => $this->basem->id, 'amount' => 10000]);
    BillShare::factory()->create(['bill_id' => $bill->id, 'member_id' => $this->basem->id, 'amount' => 6000]);
    BillShare::factory()->create(['bill_id' => $bill->id, 'member_id' => $this->mahmoud->id, 'amount' => 4000]);
    Settlement::factory()->create(['from_member_id' => $this->mahmoud->id, 'to_member_id' => $this->basem->id, 'amount' => 1500]);

    expect(NetBalances::all())->toBe([$this->basem->id => 2500, $this->mahmoud->id => -2500]);

    $bill->delete();

    expect(NetBalances::all())->toBe([$this->basem->id => -1500, $this->mahmoud->id => 1500]);
});

test('the list totals the Period and marks the viewer\'s side of each row', function () {
    $this->basem->update(['user_id' => $this->user->id]);
    $sara = Member::factory()->create();
    Settlement::factory()->create(['from_member_id' => $this->basem->id, 'to_member_id' => $this->mahmoud->id, 'amount' => 30000, 'settled_at' => '2026-12-03']);
    Settlement::factory()->create(['from_member_id' => $this->mahmoud->id, 'to_member_id' => $this->basem->id, 'amount' => 5000, 'settled_at' => '2026-12-02']);
    Settlement::factory()->create(['from_member_id' => $sara->id, 'to_member_id' => $this->mahmoud->id, 'amount' => 10000, 'settled_at' => '2026-12-01']);
    Settlement::factory()->create(['from_member_id' => $this->basem->id, 'to_member_id' => $sara->id, 'amount' => 999, 'settled_at' => '2026-11-30']);

    $this->actingAs($this->user)
        ->get(route('settlements.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('my_member_id', $this->basem->id)
            ->where('totals', ['all' => 45000, 'paid' => 30000, 'received' => 5000])
            ->where('settlements.0.mine', 'paid')
            ->where('settlements.1.mine', 'received')
            ->where('settlements.2.mine', null));
});

test('a viewer without a member gets no personal totals', function () {
    Settlement::factory()->create(['amount' => 1000, 'settled_at' => '2026-12-03']);

    $this->actingAs($this->user)
        ->get(route('settlements.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('my_member_id', null)
            ->where('totals', ['all' => 1000, 'paid' => null, 'received' => null])
            ->where('settlements.0.mine', null));
});

test('updating rejects zero and three-decimal amounts, in any digits', function (string $amount) {
    $settlement = Settlement::factory()->for($this->user, 'creator')->create(['amount' => 1000]);

    $this->actingAs($this->user)
        ->put(route('settlements.update', $settlement), settlementPayload($this->basem, $this->mahmoud, ['amount' => $amount]))
        ->assertSessionHasErrors('amount');

    expect($settlement->fresh()->amount)->toBe(1000);
})->with(['0', '١٫٢٣٤', '1.234']);
