<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('Arabic and RTL are the default', function () {
    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ar')
            ->where('dir', 'rtl')
            ->where('translations', fn ($t) => $t['nav.home'] === 'الرئيسية'))
        ->assertSee('lang="ar" dir="rtl"', false);
});

test('a guest cookie sets the locale', function () {
    $this->withUnencryptedCookie('locale', 'en')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
            ->where('dir', 'ltr')
            ->where('translations', fn ($t) => $t['nav.home'] === 'Home'))
        ->assertSee('lang="en" dir="ltr"', false);
});

test('an unsupported cookie falls back to Arabic', function () {
    $this->withUnencryptedCookie('locale', 'fr')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar'));
});

test('a signed-in user locale wins over the cookie', function () {
    $this->actingAs(User::factory()->english()->create())
        ->withUnencryptedCookie('locale', 'ar')
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en')->where('dir', 'ltr'));
});

test('switching the locale persists it on the user and in the cookie', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('dashboard'))
        ->assertCookie('locale', 'en', false);

    expect($user->fresh()->locale)->toBe('en');
});

test('a guest can switch the locale', function () {
    $this->patch(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect()
        ->assertCookie('locale', 'en', false);
});

test('only supported locales can be chosen', function () {
    $this->patch(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');
});

test('validation messages are Arabic when the locale is ar', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('profile.update'), ['name' => '', 'email' => ''])
        ->assertSessionHasErrors([
            'name' => 'حقل الاسم مطلوب.',
            'email' => 'حقل البريد الإلكتروني مطلوب.',
        ]);
});

test('validation messages are English when the locale is en', function () {
    $this->actingAs(User::factory()->english()->create())
        ->patch(route('profile.update'), ['name' => '', 'email' => ''])
        ->assertSessionHasErrors(['name' => 'The name field is required.']);
});

test('Arabic and English translation files define the same keys', function () {
    $ar = array_keys(json_decode(file_get_contents(lang_path('ar.json')), true));
    $en = array_keys(json_decode(file_get_contents(lang_path('en.json')), true));

    expect($ar)->toEqualCanonicalizing($en);
});
