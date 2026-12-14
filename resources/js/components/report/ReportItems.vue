<script setup lang="ts">
import TransferParties from '@/components/TransferParties.vue';
import { useI18n } from '@/composables/useI18n';
import type { Report } from '@/types/report';

defineProps<{
    bills: Report['bills'];
    settlements: Report['settlements'];
}>();

const { t, money } = useI18n();
</script>

<template>
    <div class="space-y-6" data-test="report-items">
        <section class="space-y-2">
            <h3 class="font-semibold">{{ t('reports.bills_list') }}</h3>
            <p v-if="bills.length === 0" class="text-sm text-muted-foreground">
                {{ t('bills.empty') }}
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li
                    v-for="bill in bills"
                    :key="bill.id"
                    class="flex items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="font-medium break-words">{{ bill.title }}</p>
                        <!-- Breaks only between parts, never inside a payer's name. -->
                        <p class="text-sm text-muted-foreground">
                            <span dir="ltr" class="whitespace-nowrap">{{
                                bill.bill_date
                            }}</span>
                            ·
                            <span class="whitespace-nowrap">{{
                                t(`bills.category.${bill.category}`)
                            }}</span>
                            ·
                            <span class="whitespace-nowrap">{{
                                t('dashboard.paid_by', { name: bill.payer })
                            }}</span>
                        </p>
                    </div>
                    <span class="shrink-0 font-semibold tabular-nums" dir="ltr">
                        {{ money(bill.amount) }}
                    </span>
                </li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t('reports.settlements') }}</h3>
            <p
                v-if="settlements.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t('settlements.empty') }}
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li
                    v-for="settlement in settlements"
                    :key="settlement.id"
                    class="flex items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="font-medium break-words">
                            <TransferParties
                                :from="settlement.from"
                                :to="settlement.to"
                            />
                        </p>
                        <p class="text-sm text-muted-foreground" dir="ltr">
                            {{ settlement.settled_at }}
                        </p>
                    </div>
                    <span class="shrink-0 font-semibold tabular-nums" dir="ltr">
                        {{ money(settlement.amount) }}
                    </span>
                </li>
            </ul>
        </section>
    </div>
</template>
