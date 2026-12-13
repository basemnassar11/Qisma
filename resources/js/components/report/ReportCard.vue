<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import type { Report } from '@/types/report';
import ReportKpis from './ReportKpis.vue';
import ReportMembers from './ReportMembers.vue';
import ReportPlan from './ReportPlan.vue';

defineProps<{ report: Report }>();

const { t, dir } = useI18n();
</script>

<template>
    <!-- Fixed 800px, always light (`light` pins the theme tokens); captured to PNG. -->
    <div
        class="light w-[800px] space-y-5 bg-background p-8 text-foreground"
        :dir="dir"
        data-test="report-card"
    >
        <header class="space-y-1 border-b pb-4">
            <h2 class="text-2xl font-semibold">
                {{ t('reports.card_title') }}
            </h2>
            <p class="text-muted-foreground">
                {{ t('reports.period') }}:
                <span dir="ltr">{{ report.month }}</span>
            </p>
        </header>

        <ReportKpis :totals="report.totals" />

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t('reports.members') }}</h3>
            <ReportMembers :members="report.members" />
        </section>

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t('dashboard.plan') }}</h3>
            <ReportPlan
                :transfers="report.transfers"
                :members="report.members"
            />
        </section>
    </div>
</template>
