<?php

use App\Models\Bill;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use Inertia\Support\SessionKey;

/** Admin generates an Invitation link for the Member; returns the raw signed URL flashed once. */
function inviteLinkFor(Member $member, ?User $admin = null): string
{
    test()->actingAs($admin ?? User::factory()->admin()->create())
        ->post(route('members.invitation.store', $member))
        ->assertRedirect(route('members.index'));

    $url = session(SessionKey::FLASH_DATA.'.invitation.url');
    auth()->logout();
    test()->flushSession();

    return $url;
}

$signup = fn (array $overrides = []) => [
    'name' => 'Mahmoud',
    'email' => 'Mahmoud@Example.com',
    'password' => 'secret-pass-123',
    'password_confirmation' => 'secret-pass-123',
    ...$overrides,
];

test('accepting a valid invitation creates a user linked to the member and signs them in', function () use ($signup) {
    $member = Member::factory()->bps(2500)->create(['name' => 'Mahmoud']);
    $url = inviteLinkFor($member);

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('invitations/Accept')->where('name', 'Mahmoud'));

    $this->post($url, $signup())->assertRedirect(route('dashboard'));

    $user = User::where('email', 'mahmoud@example.com')->sole();
    expect($user->is_admin)->toBeFalse()
        ->and($member->fresh()->user_id)->toBe($user->id)
        ->and(Invitation::whereNotNull('accepted_at')->count())->toBe(1);
    $this->assertAuthenticatedAs($user);
});

test('the invitation can be used only once', function () use ($signup) {
    $member = Member::factory()->create();
    $url = inviteLinkFor($member);

    $this->post($url, $signup())->assertRedirect(route('dashboard'));
    auth()->logout();
    $this->flushSession();

    $this->get($url)->assertNotFound();
    $this->post($url, $signup(['email' => 'other@example.com']))->assertNotFound();

    expect(User::count())->toBe(2); // the admin and the one invited user
});

test('an expired invitation is rejected', function () use ($signup) {
    $url = inviteLinkFor(Member::factory()->create());

    $this->travel(8)->days();

    $this->get($url)->assertForbidden();
    $this->post($url, $signup())->assertForbidden();
    expect(User::count())->toBe(1);
});

test('an invitation is valid for 7 days', function () use ($signup) {
    $url = inviteLinkFor(Member::factory()->create());

    $this->travel(6)->days();

    $this->post($url, $signup())->assertRedirect(route('dashboard'));
});

test('a revoked invitation is rejected', function () use ($signup) {
    $member = Member::factory()->create();
    $url = inviteLinkFor($member);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('members.invitation.destroy', $member))
        ->assertRedirect(route('members.index'));
    auth()->logout();
    $this->flushSession();

    expect(Invitation::count())->toBe(0);
    $this->get($url)->assertNotFound();
    $this->post($url, $signup())->assertNotFound();
});

test('regenerating replaces the old invitation', function () use ($signup) {
    $member = Member::factory()->create();
    $admin = User::factory()->admin()->create();
    $old = inviteLinkFor($member, $admin);
    $new = inviteLinkFor($member, $admin);

    expect(Invitation::count())->toBe(1);
    $this->get($old)->assertNotFound();
    $this->post($new, $signup())->assertRedirect(route('dashboard'));
});

test('a tampered link is rejected', function () {
    $url = inviteLinkFor(Member::factory()->create());

    $this->get($url.'x')->assertForbidden();
});

test('raw tokens are never stored', function () {
    $url = inviteLinkFor(Member::factory()->create());
    $token = basename(parse_url($url, PHP_URL_PATH));

    $invitation = Invitation::sole();
    expect($invitation->token_hash)->not->toBe($token)
        ->and(collect($invitation->getAttributes())->contains($token))->toBeFalse()
        ->and($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->expires_at->isFuture())->toBeTrue();
});

test('the signup form validates email uniqueness and password confirmation', function () use ($signup) {
    User::factory()->create(['email' => 'taken@example.com']);
    $url = inviteLinkFor(Member::factory()->create());

    $this->from($url)->post($url, $signup(['email' => 'taken@example.com', 'password_confirmation' => 'nope']))
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
    expect(Invitation::whereNull('accepted_at')->count())->toBe(1);
});

test('an invitation cannot be created for a member who already has a user', function () {
    $member = Member::factory()->for(User::factory())->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('members.invitation.store', $member))
        ->assertInertiaFlash('toast.type', 'warning');

    expect(Invitation::count())->toBe(0);
});

test('only admins can manage invitations', function () {
    $member = Member::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('members.invitation.store', $member))->assertForbidden();
    $this->actingAs($user)->delete(route('members.invitation.destroy', $member))->assertForbidden();

    expect(Invitation::count())->toBe(0);
});

test('guests cannot manage invitations', function () {
    $member = Member::factory()->create();

    $this->post(route('members.invitation.store', $member))->assertRedirect(route('login'));
});

test('the members page shows who has a user, who is admin and pending invitations', function () {
    $admin = User::factory()->admin()->create();
    Member::factory()->for($admin)->create(['name' => 'Basem']);
    $invited = Member::factory()->create(['name' => 'Mahmoud']);
    inviteLinkFor($invited, $admin);

    $this->actingAs($admin)->get(route('members.index'))
        ->assertInertia(fn ($page) => $page
            ->where('members.0.has_user', true)
            ->where('members.0.is_admin', true)
            ->where('members.1.has_user', false)
            ->whereNot('members.1.invitation_expires_at', null)
            ->where('can.manageAccess', true));
});

test('admins can grant and revoke admin rights', function () {
    $admin = User::factory()->admin()->create();
    $member = Member::factory()->for($user = User::factory()->create())->create();

    $this->actingAs($admin)->put(route('members.admin.update', $member), ['is_admin' => true])
        ->assertRedirect(route('members.index'));
    expect($user->fresh()->is_admin)->toBeTrue();

    $this->actingAs($admin)->put(route('members.admin.update', $member), ['is_admin' => false]);
    expect($user->fresh()->is_admin)->toBeFalse();
});

test('the last admin cannot be revoked', function () {
    $admin = User::factory()->admin()->create();
    $member = Member::factory()->for($admin)->create();

    $this->actingAs($admin)->put(route('members.admin.update', $member), ['is_admin' => false])
        ->assertInertiaFlash('toast.type', 'warning');

    expect($admin->fresh()->is_admin)->toBeTrue();
});

test('an admin can step down when another admin exists', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();
    $member = Member::factory()->for($admin)->create();

    $this->actingAs($admin)->put(route('members.admin.update', $member), ['is_admin' => false]);

    expect($admin->fresh()->is_admin)->toBeFalse();
});

test('only admins can change admin rights', function () {
    $member = Member::factory()->for($user = User::factory()->create())->create();

    $this->actingAs($user)->put(route('members.admin.update', $member), ['is_admin' => true])->assertForbidden();

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('admin rights need a member with a user', function () {
    $member = Member::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('members.admin.update', $member), ['is_admin' => true])
        ->assertUnprocessable();
});

test('deleting an account unlinks the member and keeps the ledger', function () {
    $user = User::factory()->create();
    $member = Member::factory()->for($user)->create();
    $bill = Bill::factory()->create(['paid_by_member_id' => $member->id, 'created_by_user_id' => $user->id]);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'));

    expect(User::count())->toBe(0)
        ->and($member->fresh())->not->toBeNull()
        ->and($member->fresh()->user_id)->toBeNull()
        ->and($bill->fresh()->paid_by_member_id)->toBe($member->id)
        ->and($bill->fresh()->created_by_user_id)->toBeNull();
});
