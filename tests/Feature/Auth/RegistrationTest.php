<?php

use App\Models\User;

test('the registration route is unavailable', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
});

test('email verification routes are unavailable', function () {
    $this->actingAs(User::factory()->create())
        ->get('/email/verify')
        ->assertNotFound();
});
