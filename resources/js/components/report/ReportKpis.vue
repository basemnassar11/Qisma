<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import type { Report } from '@/types/report';

defineProps<{ totals: Report['totals'] }>();

const { t, money } = useI18n();
</script>

<template>
    <!-- Container query so the fixed 800px PNG card is 3-up on any viewport. -->
    <div class="@container">
        <dl
            class="grid grid-cols-1 gap-3 @sm:grid-cols-3"
            data-test="report-kpis"
        >
            <div
                v-for="kpi in [
                    { key: 'bills', value: totals.bills },
                    { key: 'settled', value: totals.settled },
                    { key: 'unsettled', value: totals.unsettled },
                ]"
                :key="kpi.key"
                class="rounded-xl border p-4"
            >
                <dt class="text-sm text-muted-foreground">
                    {{ t(`reports.${kpi.key}`) }}
                </dt>
                <dd
                    class="mt-1 text-xl font-semibold"
                    :data-test="`kpi-${kpi.key}`"
                    dir="ltr"
                >
                    {{ money(kpi.value) }}
                </dd>
            </div>
        </dl>
    </div>
</template>
