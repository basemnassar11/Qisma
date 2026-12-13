/** Creditor (له) green, Debtor (مكسور عليه) red, Settled (خالص) gray. */
export function balanceStatus(balance: number) {
    if (balance > 0) {
        return {
            label: "dashboard.creditor",
            class: "bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300",
            text: "text-green-700 dark:text-green-400",
        };
    }

    if (balance < 0) {
        return {
            label: "dashboard.debtor",
            class: "bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300",
            text: "text-red-700 dark:text-red-400",
        };
    }

    return {
        label: "dashboard.settled",
        class: "bg-muted text-muted-foreground",
        text: "text-muted-foreground",
    };
}
