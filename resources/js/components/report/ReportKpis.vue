<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import type { Report } from '@/types/report';

defineProps<{ totals: Report['totals'] }>();

const { t, money } = useI18n();
</script>

<template>
    <!-- Header strip of a bordered section: the parent owns border and radius. Figures never break; a figure too wide for the row moves to the next line. -->
    <dl
        class="flex flex-wrap justify-between gap-x-6 gap-y-3 bg-muted/40 px-4 py-3"
        data-test="report-kpis"
    >
        <div
            v-for="kpi in [
                { key: 'bills', value: totals.bills },
                { key: 'settled', value: totals.settled },
                { key: 'unsettled', value: totals.unsettled },
            ]"
            :key="kpi.key"
            class="whitespace-nowrap"
        >
            <dt class="text-xs text-muted-foreground">
                {{ t(`reports.${kpi.key}`) }}
            </dt>
            <dd
                class="mt-0.5 font-semibold tabular-nums"
                :data-test="`kpi-${kpi.key}`"
            >
                <span dir="ltr">{{ money(kpi.value) }}</span>
            </dd>
        </div>
    </dl>
</template>
