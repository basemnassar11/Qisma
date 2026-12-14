/** "2026-12" shifted by `by` months, e.g. -1 -> "2026-11". */
export function shiftMonth(month: string, by: number): string {
    const [year, number] = month.split('-').map(Number);

    return new Date(Date.UTC(year, number - 1 + by, 1))
        .toISOString()
        .slice(0, 7);
}

/** "2026-12" -> "ديسمبر 2026" (ar) or "December 2026" (en), always Latin digits. */
export function monthLabel(month: string, locale: string): string {
    const [year, number] = month.split('-').map(Number);

    return new Intl.DateTimeFormat(`${locale}-u-nu-latn`, {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(Date.UTC(year, number - 1, 1));
}
