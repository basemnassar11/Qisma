/** "100.5" -> 10050; null when not a non-negative decimal with up to 2 decimals. Mirrors App\Ledger\Hundredths::fromDecimal. */
export function parseHundredths(value: string): number | null {
    const match = /^(\d{1,15})(?:\.(\d{1,2}))?$/.exec(value.trim());

    return match
        ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'))
        : null;
}

/** 12345 -> "123.45" (non-negative); the string form the server parses back. */
export function formatHundredths(hundredths: number): string {
    return `${Math.floor(hundredths / 100)}.${String(hundredths % 100).padStart(2, '0')}`;
}
