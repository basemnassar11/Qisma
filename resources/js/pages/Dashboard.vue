<script setup lang="ts">
import TransferParties from '@/components/TransferParties.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { balanceStatus } from '@/lib/balanceStatus';
import { dashboard } from '@/routes';
import { create as createBill, show as showBill } from '@/routes/bills';
import { create as createSettlement } from '@/routes/settlements';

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
    category: string;
    amount: number;
    bill_date: string;
    payer: string;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.home', href: dashboard() }],
    },
});

const props = defineProps<{
    my_member_id: number | null;
    my_balance: number | null;
    members: MemberBalance[];
    transfers: Transfer[];
    recent_bills: RecentBill[];
}>();

const { t, money } = useI18n();

const isAdmin = computed(() => usePage().props.auth.user.is_admin === true);

const names = computed(
    () => new Map(props.members.map((member) => [member.id, member.name])),
);

const isMine = (transfer: Transfer) =>
    transfer.from === props.my_member_id || transfer.to === props.my_member_id;
// The viewer's own lines lead in the Balance Card; the plan below lists everyone else's.
const myTransfers = computed(() => props.transfers.filter(isMine));
const otherTransfers = computed(() =>
    props.transfers.filter((transfer) => !isMine(transfer)),
);

const myStatus = computed(() =>
    props.my_balance === null ? null : balanceStatus(props.my_balance),
);

const settlementHref = (transfer: Transfer) =>
    createSettlement({
        query: {
            from: transfer.from,
            to: transfer.to,
            amount: transfer.piasters,
        },
    });
</script>

<template>
    <Head :title="t('nav.home')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 pb-28">
        <section
            class="mb-2 rounded-xl border p-5"
            :class="myStatus?.surface"
            data-test="my-balance"
            :aria-label="t('dashboard.my_balance')"
        >
            <p
                class="text-sm"
                :class="myStatus?.muted ?? 'text-muted-foreground'"
            >
                {{ t('dashboard.my_balance') }}
            </p>
            <template v-if="props.my_balance !== null">
                <p
                    class="mt-1 text-[clamp(1.75rem,9vw,2.25rem)] font-semibold tracking-tight tabular-nums"
                    :class="myStatus?.text"
                >
                    <span dir="ltr">{{ money(props.my_balance) }}</span>
                </p>
                <Badge class="mt-2 border-transparent" :class="myStatus?.class">
                    {{ t(myStatus!.label) }}
                </Badge>
                <ul
                    v-if="myTransfers.length > 0"
                    class="-mx-5 mt-5 -mb-5 divide-y border-t"
                    :class="myStatus?.rule"
                >
                    <li
                        v-for="transfer in myTransfers"
                        :key="`${transfer.from}-${transfer.to}`"
                        class="flex items-center justify-between gap-3 px-5 py-3"
                        data-test="transfer"
                    >
                        <div class="min-w-0">
                            <p class="font-medium break-words">
                                {{
                                    transfer.from === my_member_id
                                        ? t('dashboard.you_pay', {
                                              name:
                                                  names.get(transfer.to) ?? '',
                                          })
                                        : t('dashboard.pays_you', {
                                              name:
                                                  names.get(transfer.from) ??
                                                  '',
                                          })
                                }}
                            </p>
                            <p
                                class="font-semibold tabular-nums"
                                :class="
                                    balanceStatus(
                                        transfer.from === my_member_id
                                            ? -transfer.piasters
                                            : transfer.piasters,
                                    ).text
                                "
                            >
                                <span dir="ltr">{{
                                    money(transfer.piasters)
                                }}</span>
                            </p>
                        </div>
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="shrink-0"
                        >
                            <Link :href="settlementHref(transfer)">
                                {{ t('dashboard.record_transfer') }}
                            </Link>
                        </Button>
                    </li>
                </ul>
            </template>
            <p v-else class="mt-1 text-sm text-muted-foreground">
                {{ t('dashboard.no_member') }}
            </p>
        </section>

        <section
            v-if="transfers.length === 0 || otherTransfers.length > 0"
            class="space-y-2"
        >
            <h2 class="font-semibold">
                {{
                    t(
                        myTransfers.length > 0
                            ? 'dashboard.plan_others'
                            : 'dashboard.plan',
                    )
                }}
            </h2>
            <p
                v-if="transfers.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t('dashboard.plan_empty') }}
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li
                    v-for="transfer in otherTransfers"
                    :key="`${transfer.from}-${transfer.to}`"
                    class="flex items-center justify-between gap-3 px-4 py-3"
                    data-test="transfer"
                >
                    <div class="min-w-0">
                        <p class="font-medium break-words">
                            <TransferParties
                                :from="names.get(transfer.from)"
                                :to="names.get(transfer.to)"
                            />
                        </p>
                        <p class="text-sm text-muted-foreground tabular-nums">
                            <span dir="ltr">{{
                                money(transfer.piasters)
                            }}</span>
                        </p>
                    </div>
                    <Button
                        v-if="isAdmin"
                        as-child
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                    >
                        <Link :href="settlementHref(transfer)">
                            {{ t('dashboard.record_transfer') }}
                        </Link>
                    </Button>
                </li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="font-semibold">{{ t('dashboard.members') }}</h2>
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
                            ({{ t('dashboard.inactive') }})
                        </span>
                    </span>
                    <span class="flex shrink-0 items-center gap-2">
                        <span
                            class="text-sm tabular-nums"
                            :class="balanceStatus(member.balance).text"
                            dir="ltr"
                        >
                            {{ money(member.balance) }}
                        </span>
                        <Badge
                            class="border-transparent"
                            :class="balanceStatus(member.balance).class"
                        >
                            {{ t(balanceStatus(member.balance).label) }}
                        </Badge>
                    </span>
                </li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="font-semibold">{{ t('dashboard.recent_bills') }}</h2>
            <p
                v-if="recent_bills.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t('dashboard.recent_empty') }}
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="bill in recent_bills" :key="bill.id">
                    <Link
                        :href="showBill(bill.id)"
                        class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-accent/50"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ bill.title }}</p>
                            <p class="text-sm text-muted-foreground">
                                <span dir="ltr">{{ bill.bill_date }}</span>
                                ·
                                {{
                                    t('dashboard.paid_by', { name: bill.payer })
                                }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 font-semibold tabular-nums"
                            dir="ltr"
                        >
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
