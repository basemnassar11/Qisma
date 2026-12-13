<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/bills';

type Share = {
    member: { id: number; name: string };
    bps: number;
    amount: number;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'bills.title', href: index() }],
    },
});

defineProps<{
    bill: {
        id: number;
        title: string;
        category: string;
        amount: number;
        bill_date: string;
        notes: string | null;
        split_mode: string;
        payer: { id: number; name: string };
        created_by: string | null;
        shares: Share[];
    };
}>();

const { t, money } = useI18n();

/** Basis points -> "50.00%". */
const percent = (bps: number) => `${(bps / 100).toFixed(2)}%`;
</script>

<template>
    <Head :title="bill.title" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">
                {{ bill.title }}
            </h2>
            <p class="mt-1 text-2xl font-semibold" dir="auto">
                {{ money(bill.amount) }}
            </p>
            <div
                class="mt-3 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
            >
                <Badge variant="secondary">{{
                    t(`bills.category.${bill.category}`)
                }}</Badge>
                <span dir="ltr">{{ bill.bill_date }}</span>
                <span>{{
                    t('bills.detail.paid_by', { name: bill.payer.name })
                }}</span>
                <span v-if="bill.created_by">{{
                    t('bills.detail.created_by', { name: bill.created_by })
                }}</span>
            </div>
            <p v-if="bill.notes" class="mt-3 text-sm whitespace-pre-line">
                {{ bill.notes }}
            </p>
        </div>

        <section>
            <h3 class="mb-2 text-base font-medium">
                {{ t('bills.detail.shares') }}
                <span class="text-sm font-normal text-muted-foreground">
                    · {{ t(`bills.split.${bill.split_mode}`) }}
                </span>
            </h3>
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="share in bill.shares"
                    :key="share.member.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">
                            {{ share.member.name }}
                        </p>
                        <p class="text-sm text-muted-foreground" dir="ltr">
                            {{ percent(share.bps) }}
                        </p>
                    </div>
                    <span class="font-medium" dir="auto">{{
                        money(share.amount)
                    }}</span>
                </li>
            </ul>
        </section>

        <Link
            :href="index()"
            class="text-sm text-muted-foreground underline underline-offset-4"
        >
            {{ t('bills.detail.back') }}
        </Link>
    </div>
</template>
