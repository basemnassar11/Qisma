<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useI18n } from '@/composables/useI18n';
import { monthLabel } from '@/lib/month';
import type { Report } from '@/types/report';
import ReportMembers from './ReportMembers.vue';
import ReportPlan from './ReportPlan.vue';

defineProps<{ report: Report }>();

const { t, dir, locale } = useI18n();
</script>

<template>
    <!-- Phone width (rendered at 3x), so WhatsApp shows it near true size; always light (`light` pins the theme tokens). -->
    <div
        class="light w-[440px] bg-background text-foreground"
        :dir="dir"
        data-test="report-card"
    >
        <!-- The book's cover: brand teal marks the report as Qisma's once it leaves the app (same band as the sign-in screens). -->
        <header
            class="flex items-end justify-between gap-3 bg-[#0f766e] px-5 pt-6 pb-5 text-white"
        >
            <div class="flex items-center gap-2">
                <AppLogoIcon class="size-7 fill-current" aria-hidden="true" />
                <span class="text-xl leading-none font-semibold">
                    {{ t('app.name') }}
                </span>
            </div>
            <div class="text-end">
                <p class="text-xs text-[#ccfbf1]">{{ t('reports.title') }}</p>
                <h2 class="text-xl font-semibold tracking-tight">
                    {{ monthLabel(report.month, locale) }}
                </h2>
            </div>
        </header>

        <div class="space-y-5 p-5">
            <section class="space-y-2">
                <h3 class="font-semibold">
                    {{ t('reports.closing_balances') }}
                </h3>
                <ReportMembers
                    :members="report.members"
                    :totals="report.totals"
                />
            </section>

            <section class="space-y-2">
                <h3 class="font-semibold">{{ t('dashboard.plan') }}</h3>
                <ReportPlan
                    :transfers="report.transfers"
                    :members="report.members"
                />
            </section>
        </div>
    </div>
</template>
