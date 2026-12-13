<?php

use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** An admin plus Members at 50/30/20, the admin linked to the first. */
function auditFamily(): array
{
    $admin = User::factory()->admin()->create();

    $members = [
        Member::factory()->for($admin)->bps(5000)->create(['name' => 'Basem']),
        Member::factory()->bps(3000)->create(['name' => 'Mahmoud']),
        Member::factory()->bps(2000)->create(['name' => 'Sara']),
    ];
    ActivityLog::query()->delete(); // setup is not under test

    return [$admin, ...$members];
}

function auditBill(int $payerId, array $overrides = []): array
{
    return [
        'title' => 'Electricity', 'category' => 'electricity', 'amount' => '100.01',
        'bill_date' => '2026-12-05', 'paid_by_member_id' => $payerId, 'notes' => null,
        ...$overrides,
    ];
}

test('creating a bill logs one row with its shares', function () {
    [$admin, $basem, $mahmoud, $sara] = auditFamily();

    $this->actingAs($admin)->post(route('bills.store'), auditBill($basem->id))->assertRedirect();

    $bill = Bill::sole();
    $log = ActivityLog::sole();

    expect($log->user_id)->toBe($admin->id)
        ->and($log->subject_type)->toBe('Bill')
        ->and($log->subject_id)->toBe($bill->id)
        ->and($log->action)->toBe('created')
        ->and($log->before)->toBeNull()
        ->and($log->after)->toMatchArray(['title' => 'Electricity', 'amount' => 10001, 'paid_by_member_id' => $basem->id])
        ->and($log->after['shares'])->toBe([
            ['member_id' => $basem->id, 'bps' => 5000, 'amount' => 5001],
            ['member_id' => $mahmoud->id, 'bps' => 3000, 'amount' => 3000],
            ['member_id' => $sara->id, 'bps' => 2000, 'amount' => 2000],
        ]);
});

test('updating a bill logs one row with before and after including shares', function () {
    [$admin, $basem] = auditFamily();
    $this->actingAs($admin)->post(route('bills.store'), auditBill($basem->id));
    ActivityLog::query()->delete();

    $this->put(route('bills.update', Bill::sole()), auditBill($basem->id, ['title' => 'Water', 'amount' => '200.00']))->assertRedirect();

    $log = ActivityLog::sole();

    expect($log->action)->toBe('updated')
        ->and($log->before)->toMatchArray(['title' => 'Electricity', 'amount' => 10001])
        ->and($log->after)->toMatchArray(['title' => 'Water', 'amount' => 20000])
        ->and(array_sum(array_column($log->before['shares'], 'amount')))->toBe(10001)
        ->and(array_sum(array_column($log->after['shares'], 'amount')))->toBe(20000);
});

test('deleting a bill logs one row with its last state', function () {
    [$admin, $basem] = auditFamily();
    $this->actingAs($admin)->post(route('bills.store'), auditBill($basem->id));
    ActivityLog::query()->delete();

    $this->delete(route('bills.destroy', Bill::sole()))->assertRedirect();

    $log = ActivityLog::sole();

    expect($log->action)->toBe('deleted')
        ->and($log->after)->toBeNull()
        ->and($log->before)->toMatchArray(['title' => 'Electricity', 'amount' => 10001])
        ->and($log->before['shares'])->toHaveCount(3);
});

test('settlement create, update and delete each log one row', function () {
    [$admin, $basem, $mahmoud] = auditFamily();
    $payload = ['from_member_id' => $mahmoud->id, 'to_member_id' => $basem->id, 'amount' => '350.25', 'settled_at' => '2026-12-05', 'note' => null];

    $this->actingAs($admin)->post(route('settlements.store'), $payload);
    $settlement = Settlement::sole();
    $created = ActivityLog::sole();
    expect($created)->action->toBe('created')->subject_type->toBe('Settlement')->subject_id->toBe($settlement->id)
        ->and($created->before)->toBeNull()
        ->and($created->after)->toMatchArray(['amount' => 35025, 'from_member_id' => $mahmoud->id, 'to_member_id' => $basem->id]);

    $this->put(route('settlements.update', $settlement), [...$payload, 'amount' => '100.00']);
    $updated = ActivityLog::where('action', 'updated')->sole();
    expect($updated->before)->toMatchArray(['amount' => 35025])
        ->and($updated->after)->toMatchArray(['amount' => 10000]);

    $this->delete(route('settlements.destroy', $settlement));
    $deleted = ActivityLog::where('action', 'deleted')->sole();
    expect($deleted->before)->toMatchArray(['amount' => 10000])->and($deleted->after)->toBeNull();
    expect(ActivityLog::count())->toBe(3);
});

test('adding a member logs one row', function () {
    [$admin] = auditFamily();
    ActivityLog::query()->delete();

    $this->actingAs($admin)->post(route('members.store'), ['name' => 'Layla'])->assertRedirect();

    $log = ActivityLog::sole();
    expect($log->subject_type)->toBe('Member')
        ->and($log->action)->toBe('created')
        ->and($log->after)->toMatchArray(['name' => 'Layla', 'default_bps' => 0, 'is_active' => true]);
});

test('saving split rules logs one row with every member before and after', function () {
    [$admin, $basem, $mahmoud, $sara] = auditFamily();

    $this->actingAs($admin)->put(route('split-rules.update'), ['members' => [
        ['id' => $basem->id, 'default_bps' => 4000, 'is_active' => true],
        ['id' => $mahmoud->id, 'default_bps' => 4000, 'is_active' => true],
        ['id' => $sara->id, 'default_bps' => 2000, 'is_active' => true],
    ]])->assertRedirect();

    $log = ActivityLog::sole();
    expect($log->subject_type)->toBe('SplitRules')
        ->and($log->subject_id)->toBeNull()
        ->and($log->action)->toBe('updated')
        ->and(array_column($log->before, 'default_bps', 'id'))->toBe([$basem->id => 5000, $mahmoud->id => 3000, $sara->id => 2000])
        ->and(array_column($log->after, 'default_bps', 'id'))->toBe([$basem->id => 4000, $mahmoud->id => 4000, $sara->id => 2000]);
});

test('log rows can never be changed or removed', function () {
    $log = ActivityLog::record('Member', 1, 'created', null, ['name' => 'X']);

    expect(fn () => $log->update(['action' => 'deleted']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

test('non-admins get 403 on the audit log and guests go to login', function () {
    $this->get(route('audit-log.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('audit-log.index'))->assertForbidden();
});

test('admins see the log newest first, paginated and filterable by subject type', function () {
    [$admin, $basem] = auditFamily();
    foreach (range(1, 30) as $i) {
        ActivityLog::record('Bill', $i, 'created', null, ['n' => $i]);
    }
    ActivityLog::record('Member', 9, 'created', null, ['n' => 'm']);
    $this->actingAs($admin);

    $this->get(route('audit-log.index'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/AuditLog')
        ->has('logs.data', 25)
        ->where('logs.total', 31)
        ->where('logs.data.0.subject_type', 'Member')
        ->where('logs.data.1.after.n', 30));

    $this->get(route('audit-log.index', ['subject' => 'Member']))->assertInertia(fn (Assert $page) => $page
        ->has('logs.data', 1)
        ->where('logs.data.0.subject_id', 9));
});

test('the log shows the acting user and an unknown subject type is rejected', function () {
    [$admin] = auditFamily();
    $this->actingAs($admin);
    ActivityLog::record('Bill', 1, 'created', null, ['n' => 1]);

    $this->get(route('audit-log.index'))->assertInertia(fn (Assert $page) => $page
        ->where('logs.data.0.user', $admin->name));

    $this->get(route('audit-log.index', ['subject' => 'Nope']))->assertSessionHasErrors('subject');
});
