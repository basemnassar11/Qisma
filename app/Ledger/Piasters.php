<?php

namespace App\Ledger;

use InvalidArgumentException;

/** Decimal strings <-> integer piasters, by string arithmetic only (never floats). */
final class Piasters
{
    /** "100.1" -> 10010. Accepts digits with an optional 1-2 digit fraction; no sign, exponent or separators. */
    public static function fromDecimal(string $amount): int
    {
        if (! preg_match('/^(\d{1,15})(?:\.(\d{1,2}))?$/', $amount, $parts)) {
            throw new InvalidArgumentException("Not a decimal amount with up to two decimals: {$amount}");
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** 10010 -> "100.10". */
    public static function toDecimal(int $piasters): string
    {
        return intdiv($piasters, 100).'.'.str_pad((string) ($piasters % 100), 2, '0', STR_PAD_LEFT);
    }
}
