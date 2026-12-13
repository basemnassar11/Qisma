<?php

use App\Models\User;

test('guests visiting the root are sent to login', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('signed-in users visiting the root are sent to the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('dashboard'));
});
