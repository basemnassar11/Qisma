/** "١٢٠٫٥" -> "120.5": Arabic-Indic/Persian digits and the Arabic decimal separator to ASCII. Mirrors App\Ledger\Hundredths::normalize. */
export function normalizeDigits(value: string): string {
    return value
        .trim()
        .replace(/[\u0660-\u0669]/g, (d) => String(d.charCodeAt(0) - 0x0660))
        .replace(/[\u06f0-\u06f9]/g, (d) => String(d.charCodeAt(0) - 0x06f0))
        .replace(/\u066b/g, '.');
}

/** "100.5" -> 10050; null when not a non-negative decimal with up to 2 decimals. Mirrors App\Ledger\Hundredths::fromDecimal. */
export function parseHundredths(value: string): number | null {
    const match = /^(\d{1,15})(?:\.(\d{1,2}))?$/.exec(normalizeDigits(value));

    return match
        ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'))
        : null;
}

/** 12345 -> "123.45", -150 -> "-1.50"; `group` adds thousands separators ("1,234.50"). Mirrors App\Ledger\Hundredths::toDecimal. */
export function formatHundredths(
    hundredths: number,
    { group = false }: { group?: boolean } = {},
): string {
    const abs = Math.abs(Math.trunc(hundredths));
    const whole = Math.floor(abs / 100);

    return `${hundredths < 0 ? '-' : ''}${group ? whole.toLocaleString('en-US') : whole}.${String(abs % 100).padStart(2, '0')}`;
}
