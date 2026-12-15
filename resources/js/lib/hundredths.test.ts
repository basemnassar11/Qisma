import { expect, test } from 'vite-plus/test';
import { formatMoney } from './hundredths';

// Arabic: the number sits in an LTR isolate so it reads first, then the label ("100.00 د.أ").
test.each([
    [10000, '\u2066100.00\u2069 د.أ'],
    [-123450, '\u2066-1,234.50\u2069 د.أ'],
    [123456789, '\u20661,234,567.89\u2069 د.أ'],
    [0, '\u20660.00\u2069 د.أ'],
])('Arabic money %i', (piasters, expected) => {
    expect(formatMoney(piasters, 'د.أ', 'ar')).toBe(expected);
});

test.each([
    [10000, 'JOD 100.00'],
    [-123450, 'JOD -1,234.50'],
])('English money %i', (piasters, expected) => {
    expect(formatMoney(piasters, 'JOD', 'en')).toBe(expected);
});
