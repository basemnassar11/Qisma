<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('qisma:install creates the admin user with a linked member at 100%', function () {
    $this->artisan('qisma:install')
        ->expectsQuestion('Your name', 'Basem')
        ->expectsQuestion('Email address', 'basem@example.com')
        ->expectsQuestion('Password', 'secret-password')
        ->assertSuccessful();

    $user = User::where('email', 'basem@example.com')->sole();
    $member = Member::sole();

    expect($user->is_admin)->toBeTrue()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue()
        ->and($member->user_id)->toBe($user->id)
        ->and($member->name)->toBe('Basem')
        ->and($member->default_bps)->toBe(10000)
        ->and($member->is_active)->toBeTrue();
});

test('qisma:install refuses to run when an admin already exists', function () {
    User::factory()->admin()->create();

    $this->artisan('qisma:install')->assertFailed();

    expect(User::count())->toBe(1)
        ->and(Member::count())->toBe(0);
});
