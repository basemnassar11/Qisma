<?php

use App\Models\User;

test('users are non-admin with Arabic locale by default', function () {
    $user = User::factory()->create()->fresh();

    expect($user->is_admin)->toBeFalse()
        ->and($user->locale)->toBe('ar');
});

test('the factory can make admins and English-locale users', function () {
    $user = User::factory()->admin()->english()->create()->fresh();

    expect($user->is_admin)->toBeTrue()
        ->and($user->locale)->toBe('en');
});
