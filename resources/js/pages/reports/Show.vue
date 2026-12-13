<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, FileText, Printer, Share2 } from '@lucide/vue';
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import ReportCard from '@/components/report/ReportCard.vue';
import ReportKpis from '@/components/report/ReportKpis.vue';
import ReportMembers from '@/components/report/ReportMembers.vue';
import ReportPlan from '@/components/report/ReportPlan.vue';
import ReportPrint from '@/components/report/ReportPrint.vue';
import ReportStatement from '@/components/report/ReportStatement.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { buildReportText } from '@/lib/reportText';
import {
    downloadBlob,
    renderReportPng,
    shareOrDownload,
} from '@/lib/reportImage';
import { show } from '@/routes/reports';
import type { Report } from '@/types/report';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.reports', href: show() }],
    },
});

const props = defineProps<{ report: Report }>();

const { t, money } = useI18n();

const card = ref<InstanceType<typeof ReportCard> | null>(null);
const filename = () => `qisma-${props.report.month}.png`;

// Rendered ahead of the click: navigator.share needs a fresh user gesture, which a slow render would lose (iOS Safari).
let png: Promise<Blob> | null = null;

function prepare() {
    const node = card.value?.$el as HTMLElement | undefined;

    png = node ? renderReportPng(node) : null;
    png?.catch(() => undefined);
}

onMounted(prepare);
watch(
    () => props.report,
    () => requestAnimationFrame(prepare),
);

async function exportPng(share: boolean) {
    try {
        const blob = await png;

        if (!blob) {
            throw new Error('card not rendered');
        }

        if (share) {
            await shareOrDownload(blob, filename(), t('reports.card_title'));
        } else {
            downloadBlob(blob, filename());
        }
    } catch {
        toast.error(t('reports.png_failed'));
    }
}

const printStatement = () => window.print();

async function copyText() {
    try {
        await navigator.clipboard.writeText(
            buildReportText(props.report, t, money),
        );
        toast.success(t('reports.copied'));
    } catch {
        toast.error(t('reports.copy_failed'));
    }
}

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
                {{ t('reports.title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('reports.description') }}
            </p>
        </div>

        <div class="grid max-w-xs gap-2">
            <Label for="month">{{ t('reports.period') }}</Label>
            <Input
                id="month"
                type="month"
                :model-value="report.month"
                @update:model-value="pick(String($event))"
            />
        </div>

        <div class="flex flex-wrap gap-2 print:hidden">
            <Button variant="outline" @click="exportPng(false)">
                <Download /> {{ t('reports.download_png') }}
            </Button>
            <Button variant="outline" @click="exportPng(true)">
                <Share2 /> {{ t('reports.share_whatsapp') }}
            </Button>
            <Button variant="outline" @click="copyText">
                <FileText /> {{ t('reports.copy_text') }}
            </Button>
            <Button variant="outline" @click="printStatement">
                <Printer /> {{ t('reports.print') }}
            </Button>
        </div>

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

        <ReportStatement
            :bills="report.bills"
            :settlements="report.settlements"
        />
    </div>

    <!-- Off-screen, light-only: captured to PNG; the print statement is teleported to <body>. -->
    <div
        class="pointer-events-none fixed top-0 -z-50 -translate-x-[9999px]"
        aria-hidden="true"
    >
        <ReportCard ref="card" :report="report" />
    </div>
    <ReportPrint :report="report" />
</template>
