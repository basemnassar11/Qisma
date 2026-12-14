<?php

use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login', function () {
    $this->get(route('members.index'))->assertRedirect(route('login'));
    $this->post(route('members.store'), ['name' => 'X'])->assertRedirect(route('login'));
});

test('the members page lists every member with percentage and status', function () {
    Member::factory()->create(['name' => 'Basem', 'default_bps' => 6000]);
    Member::factory()->inactive()->create(['name' => 'Mahmoud', 'default_bps' => 0]);

    $this->actingAs(User::factory()->create())
        ->get(route('members.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('members/Index')
            ->has('members', 2)
            ->where('members.0.name', 'Basem')
            ->where('members.0.default_bps', 6000)
            ->where('members.0.is_active', true)
            ->where('members.1.name', 'Mahmoud')
            ->where('members.1.is_active', false)
            ->where('can.create', false));
});

test('each member carries their net balance for the status colour', function () {
    [$payer, $other] = Member::factory()->count(2)->create();
    Bill::factory()->sharedBy($payer, $other)->create(['paid_by_member_id' => $payer->id, 'amount' => 10000]);

    $this->actingAs(User::factory()->create())
        ->get(route('members.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('members.0.balance', 5000)
            ->where('members.1.balance', -5000));
});

test('admins are told they can add members', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('members.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can.create', true));
});

test('admins can add a member with 0 bps', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('members.store'), ['name' => 'Grandma'])
        ->assertRedirect(route('members.index'));

    $member = Member::sole();

    expect($member->name)->toBe('Grandma')
        ->and($member->default_bps)->toBe(0)
        ->and($member->is_active)->toBeTrue()
        ->and($member->user_id)->toBeNull();
});

test('adding a member requires a name', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('members.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(Member::count())->toBe(0);
});

test('non-admins cannot add members', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('members.store'), ['name' => 'Grandma'])
        ->assertForbidden();

    expect(Member::count())->toBe(0);
});

test('a user can be linked to only one member', function () {
    $user = User::factory()->create();
    Member::factory()->for($user)->create();

    Member::factory()->for($user)->create();
})->throws(UniqueConstraintViolationException::class);

test('members without a user can coexist', function () {
    Member::factory()->count(2)->create();

    expect(Member::count())->toBe(2);
});
