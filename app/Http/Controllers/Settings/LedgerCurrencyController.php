<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LedgerCurrencyController extends Controller
{
    /** The current Ledger Currency arrives as the shared `currency` prop. */
    public function edit(): Response
    {
        Gate::authorize('updateLedgerCurrency');

        return Inertia::render('settings/LedgerCurrency', [
            'currencies' => array_column(Currency::cases(), 'value'),
        ]);
    }

    /** Relabels every amount (ADR 0004): only the settings row changes, never a stored amount. */
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('updateLedgerCurrency');

        $after = Currency::from($request->validate(['currency' => ['required', Rule::enum(Currency::class)]])['currency']);

        DB::transaction(function () use ($after): void {
            $before = Currency::ledger();

            if ($before !== $after) {
                $after->makeLedger();
                ActivityLog::record('LedgerCurrency', null, 'updated', ['currency' => $before->value], ['currency' => $after->value]);
            }
        });

        return to_route('ledger-currency.edit');
    }
}
