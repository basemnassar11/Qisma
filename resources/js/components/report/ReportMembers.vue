<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import { balanceStatus } from '@/lib/balanceStatus';
import type { Report } from '@/types/report';
import ReportKpis from './ReportKpis.vue';

defineProps<{ members: Report['members']; totals: Report['totals'] }>();

const { t, money, percent } = useI18n();
</script>

<template>
    <!-- Closing balances: the month totals head one Ruled List, one row per Member. -->
    <section
        class="divide-y overflow-hidden rounded-xl border"
        :aria-label="t('reports.closing_balances')"
    >
        <ReportKpis :totals="totals" />
        <ul class="divide-y" data-test="report-members">
            <li
                v-for="member in members"
                :key="member.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
            >
                <div class="min-w-0">
                    <p
                        class="font-medium break-words"
                        :class="{ 'text-muted-foreground': !member.is_active }"
                    >
                        {{ member.name }}
                    </p>
                    <!-- Each label stays on one line with its figure. -->
                    <p
                        class="flex flex-wrap gap-x-2 text-xs text-muted-foreground tabular-nums"
                    >
                        <span
                            v-for="item in [
                                { key: 'paid', value: money(member.paid) },
                                { key: 'share', value: money(member.share) },
                                {
                                    key: 'default_share',
                                    value: percent(member.default_bps),
                                },
                            ]"
                            :key="item.key"
                            class="whitespace-nowrap"
                        >
                            {{ t(`reports.${item.key}`) }}
                            <!-- money() isolates itself; only the percentage needs the LTR wrapper. -->
                            <span
                                :dir="
                                    item.key === 'default_share'
                                        ? 'ltr'
                                        : undefined
                                "
                                >{{ item.value }}</span
                            >
                        </span>
                    </p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <span
                        class="text-lg font-semibold whitespace-nowrap tabular-nums"
                        :class="balanceStatus(member.balance).text"
                    >
                        {{ money(member.balance) }}
                    </span>
                    <Badge
                        class="border-transparent"
                        :class="balanceStatus(member.balance).class"
                    >
                        {{ t(balanceStatus(member.balance).label) }}
                    </Badge>
                </div>
            </li>
        </ul>
    </section>
</template>
