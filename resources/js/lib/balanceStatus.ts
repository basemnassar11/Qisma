/**
 * Creditor (له) green, Debtor (مكسور عليه) red, Settled (خالص) gray.
 * `class` is the badge, `text` the figure; `surface`, `rule` and `muted` wash a
 * whole region that is one Member's status (the Balance Card), with its dividers
 * and secondary text tinted from the same hue.
 */
export function balanceStatus(balance: number) {
    if (balance > 0) {
        return {
            label: 'dashboard.creditor',
            class: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
            text: 'text-green-700 dark:text-green-400',
            surface:
                'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/50',
            rule: 'border-green-200 divide-green-200 dark:border-green-900 dark:divide-green-900',
            muted: 'text-green-800 dark:text-green-300',
        };
    }

    if (balance < 0) {
        return {
            label: 'dashboard.debtor',
            class: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
            text: 'text-red-700 dark:text-red-400',
            surface:
                'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/50',
            rule: 'border-red-200 divide-red-200 dark:border-red-900 dark:divide-red-900',
            muted: 'text-red-800 dark:text-red-300',
        };
    }

    return {
        label: 'dashboard.settled',
        class: 'bg-muted text-muted-foreground',
        text: 'text-muted-foreground',
        surface: '',
        rule: '',
        muted: 'text-muted-foreground',
    };
}
