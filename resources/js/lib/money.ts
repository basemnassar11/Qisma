/** Format integer piasters as "1,234.50" with Latin digits (the sign, if any, leads). */
export function formatPiasters(piasters: number): string {
    const abs = Math.abs(Math.trunc(piasters));
    const whole = new Intl.NumberFormat('en-US').format(Math.floor(abs / 100));
    const fraction = String(abs % 100).padStart(2, '0');

    return `${piasters < 0 ? '-' : ''}${whole}.${fraction}`;
}
