<?php

use App\Enums\Currency;
use App\Models\BillShare;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/** Every stored amount, keyed by table, so a test can prove nothing was converted. */
function storedAmounts(): array
{
    return collect(['bills', 'bill_shares', 'settlements'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->orderBy('id')->pluck('amount')->all()])
        ->all();
}

function seedAmounts(): void
{
    BillShare::factory()->count(2)->create();
    Settlement::factory()->create();
}

test('the ledger currency defaults to EGP and is shared with every page', function () {
    expect(Currency::ledger())->toBe(Currency::EGP);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('currency', 'EGP'));
});

test('the shared prop follows the stored ledger currency', function () {
    DB::table('settings')->update(['currency' => 'SAR']);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('currency', 'SAR'));
});

test('the settings migration leaves every stored amount untouched', function () {
    seedAmounts();
    $before = storedAmounts();

    Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_13_160000_create_settings_table.php']);
    Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_13_160000_create_settings_table.php']);

    expect(storedAmounts())->toBe($before)
        ->and(Currency::ledger())->toBe(Currency::EGP);
});

test('every currency has a label in Arabic and English', function (string $locale) {
    $labels = json_decode(file_get_contents(lang_path("{$locale}.json")), true);

    foreach (Currency::cases() as $currency) {
        expect($labels)->toHaveKey("currency.{$currency->value}");
    }
})->with(['ar', 'en']);
