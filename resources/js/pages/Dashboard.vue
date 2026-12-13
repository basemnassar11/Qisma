<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { Plus } from "@lucide/vue";
import { computed } from "vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { useI18n } from "@/composables/useI18n";
import { dashboard } from "@/routes";
import { create as createBill, show as showBill } from "@/routes/bills";
import { create as createSettlement } from "@/routes/settlements";

type MemberBalance = {
    id: number;
    name: string;
    is_active: boolean;
    balance: number;
};
type Transfer = { from: number; to: number; piasters: number };
type RecentBill = {
    id: number;
    title: string;
    amount: number;
    bill_date: string;
    payer: string;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: "nav.home", href: dashboard() }],
    },
});

const props = defineProps<{
    my_balance: number | null;
    members: MemberBalance[];
    transfers: Transfer[];
    recent_bills: RecentBill[];
}>();

const { t, money } = useI18n();

const names = computed(
    () => new Map(props.members.map((member) => [member.id, member.name])),
);

/** Creditor (له) green, Debtor (مكسور عليه) red, Settled (خالص) gray. */
function status(balance: number) {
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
</script>

<template>
    <Head :title="t('nav.home')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 pb-28">
        <section
            class="rounded-xl border p-5"
            data-test="my-balance"
            :aria-label="t('dashboard.my_balance')"
        >
            <p class="text-sm text-muted-foreground">
                {{ t("dashboard.my_balance") }}
            </p>
            <template v-if="props.my_balance !== null">
                <p
                    class="mt-1 text-4xl font-bold tracking-tight"
                    :class="status(props.my_balance).text"
                    dir="ltr"
                >
                    {{ money(props.my_balance) }}
                </p>
                <Badge
                    class="mt-2 border-transparent"
                    :class="status(props.my_balance).class"
                >
                    {{ t(status(props.my_balance).label) }}
                </Badge>
            </template>
            <p v-else class="mt-1 text-sm text-muted-foreground">
                {{ t("dashboard.no_member") }}
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="font-semibold">{{ t("dashboard.members") }}</h2>
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="member in members"
                    :key="member.id"
                    class="flex items-center justify-between gap-3 px-4 py-3"
                >
                    <span class="min-w-0 truncate font-medium">
                        {{ member.name }}
                        <span
                            v-if="!member.is_active"
                            class="text-xs font-normal text-muted-foreground"
                        >
                            ({{ t("dashboard.inactive") }})
                        </span>
                    </span>
                    <span class="flex shrink-0 items-center gap-2">
                        <span
                            class="text-sm"
                            :class="status(member.balance).text"
                            dir="ltr"
                        >
                            {{ money(member.balance) }}
                        </span>
                        <Badge
                            class="border-transparent"
                            :class="status(member.balance).class"
                        >
                            {{ t(status(member.balance).label) }}
                        </Badge>
                    </span>
                </li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="font-semibold">{{ t("dashboard.plan") }}</h2>
            <p
                v-if="transfers.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t("dashboard.plan_empty") }}
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li
                    v-for="transfer in transfers"
                    :key="`${transfer.from}-${transfer.to}`"
                    class="flex items-center justify-between gap-3 px-4 py-3"
                    data-test="transfer"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">
                            {{ names.get(transfer.from) }} →
                            {{ names.get(transfer.to) }}
                        </p>
                        <p class="text-sm text-muted-foreground" dir="ltr">
                            {{ money(transfer.piasters) }}
                        </p>
                    </div>
                    <Button as-child variant="outline" size="sm">
                        <Link
                            :href="
                                createSettlement({
                                    query: {
                                        from: transfer.from,
                                        to: transfer.to,
                                        amount: transfer.piasters,
                                    },
                                })
                            "
                        >
                            {{ t("dashboard.record_transfer") }}
                        </Link>
                    </Button>
                </li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="font-semibold">{{ t("dashboard.recent_bills") }}</h2>
            <p
                v-if="recent_bills.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t("dashboard.recent_empty") }}
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="bill in recent_bills" :key="bill.id">
                    <Link
                        :href="showBill(bill.id)"
                        class="flex items-center justify-between gap-3 px-4 py-3"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ bill.title }}</p>
                            <p class="text-sm text-muted-foreground">
                                <span dir="ltr">{{ bill.bill_date }}</span>
                                ·
                                {{
                                    t("dashboard.paid_by", { name: bill.payer })
                                }}
                            </p>
                        </div>
                        <span class="shrink-0 font-semibold" dir="ltr">
                            {{ money(bill.amount) }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <Button
            as-child
            size="icon-lg"
            class="fixed end-4 bottom-20 z-10 size-14 rounded-full shadow-lg md:bottom-6"
        >
            <Link
                :href="createBill()"
                :aria-label="t('dashboard.add_bill')"
                data-test="add-bill-fab"
            >
                <Plus class="size-6" />
            </Link>
        </Button>
    </div>
</template>
