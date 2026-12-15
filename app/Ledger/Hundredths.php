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

    /** Validation regex for a percentage: 0 to 100.00, up to 2 decimals. */
    public const PERCENT_RULE = '/^(?:100(?:\.0{1,2})?|\d{1,2}(?:\.\d{1,2})?)$/';

    /**
     * "١٢٠٫٥" -> "120.5": Arabic-Indic and Persian digits and the Arabic decimal separator to ASCII,
     * so an amount typed on an Arabic phone keyboard validates and parses like any other.
     */
    public static function normalize(string $typed): string
    {
        return strtr(trim($typed), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٫' => '.',
        ]);
    }

    /** "100.1" -> 10010. Accepts digits with an optional 1-2 digit fraction; no sign, exponent or separators. */
    public static function fromDecimal(string $amount): int
    {
        if (! preg_match('/^(\d{1,15})(?:\.(\d{1,2}))?$/', $amount, $parts)) {
            throw new InvalidArgumentException("Not a decimal amount with up to two decimals: {$amount}");
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** 10010 -> "100.10"; -150 -> "-1.50". With $group, thousands are separated: "1,234.50". */
    public static function toDecimal(int $hundredths, bool $group = false): string
    {
        $abs = abs($hundredths);
        $whole = intdiv($abs, 100);

        return ($hundredths < 0 ? '-' : '')
            .($group ? preg_replace('/\B(?=(\d{3})+$)/', ',', (string) $whole) : $whole)
            .'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
