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

    /** A currency code's label in the active locale: "ج.م" (ar) or "EGP" (en). */
    function currencyLabel(code: string): string {
        return t(`currency.${code}`);
    }

    /** The Ledger Currency's label in the active locale. */
    const currency = computed(() => currencyLabel(page.props.currency));

    /** Integer hundredths -> "1,234.50 ج.م" (ar) or "EGP 1,234.50" (en), in the Ledger Currency. */
    function money(piasters: number): string {
        const amount = formatPiasters(piasters);

        return locale.value === 'ar'
            ? `${amount} ${currency.value}`
            : `${currency.value} ${amount}`;
    }

    /** Basis points -> "76.92%" (always two decimals, Latin digits). */
    function percent(bps: number): string {
        return `${formatHundredths(bps)}%`;
    }

    return { t, money, percent, currency, currencyLabel, locale, dir };
}
