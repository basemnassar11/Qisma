import { describe, expect, it } from 'vite-plus/test';
import type { Period } from './period';
import { monthPeriod, shiftPeriod } from './period';

const period = (from: string, to: string, kind: Period['kind']): Period => ({
    from,
    to,
    kind,
    label: '',
    filename: '',
});

describe('period', () => {
    it('ends a month on its last day, leap years included', () => {
        expect(monthPeriod('2028-02')).toEqual({
            from: '2028-02-01',
            to: '2028-02-29',
        });
    });

    it('steps a month across a year boundary', () => {
        expect(
            shiftPeriod(period('2026-12-01', '2026-12-31', 'month'), 1),
        ).toEqual({
            from: '2027-01-01',
            to: '2027-01-31',
        });
    });

    it('steps a year', () => {
        expect(
            shiftPeriod(period('2026-01-01', '2026-12-31', 'year'), -1),
        ).toEqual({
            from: '2025-01-01',
            to: '2025-12-31',
        });
    });

    it('has no step for a custom range', () => {
        expect(
            shiftPeriod(period('2026-08-12', '2026-08-20', 'range'), 1),
        ).toBeNull();
    });
});
