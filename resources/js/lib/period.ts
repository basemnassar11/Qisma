/** A Period as the server sends it (see GLOSSARY: Period); `label` and `filename` are server-derived. */
export type Period = {
    from: string;
    to: string;
    kind: 'month' | 'year' | 'range';
    label: string;
    filename: string;
};

/** The `?from=&to=` query of a Period ("Y-m-d", inclusive). */
export type PeriodQuery = { from: string; to: string };

/** "2026-02" -> { from: "2026-02-01", to: "2026-02-28" }. */
export function monthPeriod(month: string): PeriodQuery {
    const [year, number] = month.split('-').map(Number);
    const last = new Date(Date.UTC(year, number, 0)).toISOString().slice(0, 10);

    return { from: `${month}-01`, to: last };
}

/** 2026 -> { from: "2026-01-01", to: "2026-12-31" }. */
export function yearPeriod(year: number): PeriodQuery {
    return { from: `${year}-01-01`, to: `${year}-12-31` };
}

/** The month or year `by` steps away from this one; null for a custom range, which has no step. */
export function shiftPeriod(period: Period, by: number): PeriodQuery | null {
    const [year, month] = period.from.split('-').map(Number);

    switch (period.kind) {
        case 'month':
            return monthPeriod(
                new Date(Date.UTC(year, month - 1 + by, 1))
                    .toISOString()
                    .slice(0, 7),
            );
        case 'year':
            return yearPeriod(year + by);
        default:
            return null;
    }
}
