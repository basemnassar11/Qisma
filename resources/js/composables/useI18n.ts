import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { formatHundredths } from '@/lib/hundredths';
import { formatPiasters } from '@/lib/money';

/** Translations, locale, money and percentage formatting for the active locale (shared by Inertia). */
export function useI18n() {
    const page = usePage();
    const locale = computed(() => page.props.locale);
    const dir = computed(() => page.props.dir);

    /** Look up a lang/*.json key; ":name" placeholders are replaced from `replacements`. */
    function t(
        key: string,
        replacements: Record<string, string | number> = {},
    ): string {
        return Object.entries(replacements).reduce(
            (line, [name, value]) => line.replaceAll(`:${name}`, String(value)),
            page.props.translations[key] ?? key,
        );
    }

    /** Integer piasters -> "1,234.50 ج.م" (ar) or "EGP 1,234.50" (en). */
    function money(piasters: number): string {
        const amount = formatPiasters(piasters);
        const currency = t('money.currency');

        return locale.value === 'ar'
            ? `${amount} ${currency}`
            : `${currency} ${amount}`;
    }

    /** Basis points -> "76.92%" (always two decimals, Latin digits). */
    function percent(bps: number): string {
        return `${formatHundredths(bps)}%`;
    }

    return { t, money, percent, locale, dir };
}
