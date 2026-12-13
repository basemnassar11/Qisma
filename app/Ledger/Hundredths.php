<?php

namespace App\Ledger;

use InvalidArgumentException;

/**
 * Decimal strings <-> integers in hundredths, by string arithmetic only (never floats).
 * Covers both money (piasters, "100.10" <-> 10010) and percentages (basis points, "33.33" <-> 3333).
 */
final class Hundredths
{
    /** Validation regex for a positive money amount: up to 8 integer digits, up to 2 decimals, not zero. */
    public const AMOUNT_RULE = '/^(?!0+(\.0+)?$)\d{1,8}(\.\d{1,2})?$/';

    /** "100.1" -> 10010. Accepts digits with an optional 1-2 digit fraction; no sign, exponent or separators. */
    public static function fromDecimal(string $amount): int
    {
        if (! preg_match('/^(\d{1,15})(?:\.(\d{1,2}))?$/', $amount, $parts)) {
            throw new InvalidArgumentException("Not a decimal amount with up to two decimals: {$amount}");
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** 10010 -> "100.10". */
    public static function toDecimal(int $hundredths): string
    {
        return intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }
}
