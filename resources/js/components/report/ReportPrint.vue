<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import type { Report } from '@/types/report';
import ReportKpis from './ReportKpis.vue';
import ReportStatement from './ReportStatement.vue';

defineProps<{ report: Report }>();

const { t } = useI18n();
</script>

<template>
    <!-- Teleported to <body>; app.css hides #app while this exists. Only visible when printing. -->
    <Teleport to="body">
        <div
            id="report-print"
            class="light hidden space-y-5 bg-white text-black print:block"
            data-test="report-print"
        >
            <header class="space-y-1 border-b pb-4">
                <h1 class="text-2xl font-bold">
                    {{ t('reports.card_title') }}
                </h1>
                <p>
                    {{ t('reports.period') }}:
                    <span dir="ltr">{{ report.month }}</span>
                </p>
            </header>

            <ReportKpis :totals="report.totals" />
            <ReportStatement
                :bills="report.bills"
                :settlements="report.settlements"
            />
        </div>
    </Teleport>
</template>
