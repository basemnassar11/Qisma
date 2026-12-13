<?php

use App\Enums\Currency;
use App\Models\ActivityLog;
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
    Currency::SAR->makeLedger();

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

test('guests are redirected to login from the ledger currency page', function () {
    $this->get(route('ledger-currency.edit'))->assertRedirect(route('login'));
    $this->put(route('ledger-currency.update'), ['currency' => 'SAR'])->assertRedirect(route('login'));
});

test('admins see the ledger currency page with the current currency and every option', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('ledger-currency.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/LedgerCurrency')
            ->where('currency', 'EGP')
            ->where('currencies', array_column(Currency::cases(), 'value')));
});

test('non-admins get 403 on the page and on save', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('ledger-currency.edit'))->assertForbidden();
    $this->actingAs($user)->put(route('ledger-currency.update'), ['currency' => 'SAR'])->assertForbidden();

    expect(Currency::ledger())->toBe(Currency::EGP);
});

test('an admin can switch to every listed currency', function (Currency $currency) {
    if ($currency === Currency::EGP) {
        Currency::GBP->makeLedger(); // start elsewhere, so EGP is a real change too
    }

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('ledger-currency.update'), ['currency' => $currency->value])
        ->assertSessionHasNoErrors();

    expect(Currency::ledger())->toBe($currency);
})->with(Currency::cases());

test('an admin changes the ledger currency, relabelling without converting, and the change is logged once', function () {
    seedAmounts();
    $before = storedAmounts();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('ledger-currency.update'), ['currency' => 'JOD'])
        ->assertRedirect(route('ledger-currency.edit'))
        ->assertSessionHasNoErrors();

    expect(Currency::ledger())->toBe(Currency::JOD)
        ->and(storedAmounts())->toBe($before);

    $log = ActivityLog::where('subject_type', 'LedgerCurrency')->sole();
    expect($log->subject_id)->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->action)->toBe('updated')
        ->and($log->before)->toBe(['currency' => 'EGP'])
        ->and($log->after)->toBe(['currency' => 'JOD']);

    $this->get(route('ledger-currency.edit'))->assertInertia(fn (Assert $page) => $page->where('currency', 'JOD'));
    $this->get(route('audit-log.index', ['subject' => 'LedgerCurrency']))
        ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));
});

test('saving the same currency logs nothing', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('ledger-currency.update'), ['currency' => 'EGP'])
        ->assertSessionHasNoErrors();

    expect(ActivityLog::where('subject_type', 'LedgerCurrency')->exists())->toBeFalse();
});

test('an unlisted or missing currency code is rejected', function (mixed $code) {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('ledger-currency.update'), ['currency' => $code])
        ->assertSessionHasErrors('currency');

    expect(Currency::ledger())->toBe(Currency::EGP);
})->with(['KWD' => 'KWD', 'lowercase' => 'sar', 'empty' => '', 'null' => null]);
