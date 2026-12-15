<?php

use App\Models\Member;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array{0: Member, 1: Member, 2: Member} */
function family(): array
{
    return [
        Member::factory()->bps(5000)->create(['name' => 'A']),
        Member::factory()->bps(3000)->create(['name' => 'B']),
        Member::factory()->bps(2000)->create(['name' => 'C']),
    ];
}

/** @param  array<int, array{0: Member, 1: int, 2?: bool}>  $rows */
function rules(array $rows): array
{
    return ['members' => array_map(fn (array $row) => [
        'id' => $row[0]->id,
        'default_bps' => $row[1],
        'is_active' => $row[2] ?? true,
    ], $rows)];
}

function snapshot(): array
{
    return Member::orderBy('id')->get(['id', 'default_bps', 'is_active'])->toArray();
}

test('guests are redirected to login', function () {
    $this->get(route('split-rules.edit'))->assertRedirect(route('login'));
    $this->put(route('split-rules.update'), [])->assertRedirect(route('login'));
});

test('admins see the split rules form with every member', function () {
    family();
    Member::factory()->inactive()->create(['name' => 'D']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('split-rules.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('members/SplitRules')
            ->has('members', 4)
            ->where('members.0.default_bps', 5000)
            ->where('members.3.is_active', false));
});

test('non-admins get 403 on the form and on save', function () {
    [$a, $b, $c] = family();
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('split-rules.edit'))->assertForbidden();
    $this->actingAs($user)
        ->put(route('split-rules.update'), rules([[$a, 4000], [$b, 4000], [$c, 2000]]))
        ->assertForbidden();

    expect($a->fresh()->default_bps)->toBe(5000);
});

test('a save totalling exactly 10000 is accepted and updates every member', function () {
    [$a, $b, $c] = family();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$a, 4000], [$b, 3500], [$c, 2500]]))
        ->assertRedirect(route('split-rules.edit'))
        ->assertSessionHasNoErrors();

    expect(Member::orderBy('id')->pluck('default_bps')->all())->toBe([4000, 3500, 2500]);
});

test('totals of 9999 and 10001 are rejected and nothing changes', function (int $a, int $b, int $c) {
    [$ma, $mb, $mc] = family();
    $before = snapshot();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$ma, $a], [$mb, $b], [$mc, $c]]))
        ->assertSessionHasErrors('members');

    expect(snapshot())->toBe($before);
})->with([
    'one under' => [4999, 3000, 2000],
    'one over' => [5001, 3000, 2000],
]);

test('only active members count towards the total', function () {
    [$a, $b, $c] = family();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$a, 6000], [$b, 4000], [$c, 0, false]]))
        ->assertSessionHasNoErrors();

    expect($c->fresh()->is_active)->toBeFalse()
        ->and($c->fresh()->default_bps)->toBe(0)
        ->and($a->fresh()->default_bps)->toBe(6000);
});

test('deactivating a member whose percentage is not redistributed is rejected', function () {
    [$a, $b, $c] = family();
    $before = snapshot();

    // C goes inactive but keeps 2000; active A+B already total 10000, so only the "still has a percentage" rule can catch it.
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$a, 6000], [$b, 4000], [$c, 2000, false]]))
        ->assertSessionHasErrors('members.2.default_bps');

    expect(snapshot())->toBe($before);
});

test('deactivating without redistributing also fails the total', function () {
    [$a, $b, $c] = family();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$a, 5000], [$b, 3000], [$c, 0, false]]))
        ->assertSessionHasErrors('members');

    expect($c->fresh()->is_active)->toBeTrue();
});

test('an inactive member can be reactivated with a percentage', function () {
    [$a, $b] = [Member::factory()->bps(10000)->create(), Member::factory()->inactive()->create()];

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$a, 7000], [$b, 3000]]))
        ->assertSessionHasNoErrors();

    expect($b->fresh()->is_active)->toBeTrue()->and($b->fresh()->default_bps)->toBe(3000);
});

test('the save must include every member exactly once, with sane values', function (callable $mutate) {
    [$a, $b, $c] = family();
    $payload = $mutate(rules([[$a, 5000], [$b, 3000], [$c, 2000]]), $a);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), $payload)
        ->assertSessionHasErrors();

    expect(Member::orderBy('id')->pluck('default_bps')->all())->toBe([5000, 3000, 2000]);
})->with([
    'missing member' => [fn (array $p) => ['members' => array_slice($p['members'], 0, 2)]],
    'duplicate member' => [fn (array $p, Member $a) => ['members' => [...array_slice($p['members'], 0, 2), ['id' => $a->id, 'default_bps' => 2000, 'is_active' => true]]]],
    'unknown member' => [fn (array $p) => ['members' => [...array_slice($p['members'], 0, 2), ['id' => 9999, 'default_bps' => 2000, 'is_active' => true]]]],
    'negative bps' => [function (array $p) {
        $p['members'][0]['default_bps'] = -1000;
        $p['members'][1]['default_bps'] = 9000;

        return $p;
    }],
    'fractional bps' => [function (array $p) {
        $p['members'][0]['default_bps'] = 5000.5;

        return $p;
    }],
    'empty payload' => [fn () => []],
]);

test('an inactive percentage and a wrong total are both reported at once', function () {
    [$a, $b, $c] = family();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('split-rules.update'), rules([[$a, 5000], [$b, 3000], [$c, 2000, false]]))
        ->assertSessionHasErrors(['members.2.default_bps', 'members']);
});
