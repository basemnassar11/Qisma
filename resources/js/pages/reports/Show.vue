<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import ReportKpis from "@/components/report/ReportKpis.vue";
import ReportMembers from "@/components/report/ReportMembers.vue";
import ReportPlan from "@/components/report/ReportPlan.vue";
import ReportStatement from "@/components/report/ReportStatement.vue";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { useI18n } from "@/composables/useI18n";
import { show } from "@/routes/reports";
import type { Report } from "@/types/report";

defineOptions({
    layout: {
        breadcrumbs: [{ title: "nav.reports", href: show() }],
    },
});

defineProps<{ report: Report }>();

const { t } = useI18n();

function pick(month: string) {
    if (month) {
        router.get(show({ query: { month } }), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('nav.reports')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 pb-28">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">
                {{ t("reports.title") }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t("reports.description") }}
            </p>
        </div>

        <div class="grid max-w-xs gap-2">
            <Label for="month">{{ t("reports.period") }}</Label>
            <Input
                id="month"
                type="month"
                :model-value="report.month"
                @update:model-value="pick(String($event))"
            />
        </div>

        <ReportKpis :totals="report.totals" />

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t("reports.members") }}</h3>
            <ReportMembers :members="report.members" />
        </section>

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t("dashboard.plan") }}</h3>
            <ReportPlan
                :transfers="report.transfers"
                :members="report.members"
            />
        </section>

        <ReportStatement
            :bills="report.bills"
            :settlements="report.settlements"
        />
    </div>
</template>
