<?php

namespace App\Enums;

use Illuminate\Support\Facades\DB;

/** The supported Ledger Currencies. All are handled with two decimals (ADR 0004), so JOD goes in 0.01 steps. */
enum Currency: string
{
    case EGP = 'EGP';
    case SAR = 'SAR';
    case AED = 'AED';
    case QAR = 'QAR';
    case JOD = 'JOD';
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';

    /** The family's Ledger Currency, from the one-row settings table. */
    public static function ledger(): self
    {
        return self::from(DB::table('settings')->value('currency'));
    }

    /** Make this the Ledger Currency. Relabels every amount; never converts one (ADR 0004). */
    public function makeLedger(): void
    {
        DB::table('settings')->update(['currency' => $this->value, 'updated_at' => now()]);
    }
}
