<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, Ellipsis, FileText, Printer, Share2 } from '@lucide/vue';
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import PeriodPicker from '@/components/PeriodPicker.vue';
import ReportCard from '@/components/report/ReportCard.vue';
import ReportMembers from '@/components/report/ReportMembers.vue';
import ReportPlan from '@/components/report/ReportPlan.vue';
import ReportPrint from '@/components/report/ReportPrint.vue';
import ReportItems from '@/components/report/ReportItems.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useI18n } from '@/composables/useI18n';
import type { PeriodQuery } from '@/lib/period';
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
const filename = () => `${props.report.period.filename}.png`;

// Rendered ahead of the click: navigator.share needs a fresh user gesture, which a slow render would lose (iOS Safari).
let png: Promise<Blob> | null = null;

function prepare() {
    const node = card.value?.$el as HTMLElement | undefined;

    png = node ? renderReportPng(node) : null;
    png?.catch(() => undefined);
}

onMounted(prepare);
// Replace the promise at once, so a tap before the new card renders waits for this Period's image, never the last one.
watch(
    () => props.report,
    () => {
        png = new Promise((resolve) => requestAnimationFrame(resolve)).then(
            () => {
                prepare();

                return png!;
            },
        );
        png.catch(() => undefined);
    },
);

// One export at a time: a second navigator.share while the sheet is open rejects, which would fall through to a download.
const exporting = ref(false);

async function exportPng(share: boolean) {
    if (exporting.value) {
        return;
    }

    exporting.value = true;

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
        // A failed render is not final: render again so the next tap can succeed.
        prepare();
    } finally {
        exporting.value = false;
    }
}

const printReport = () => window.print();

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

function pick(query: PeriodQuery) {
    router.get(show({ query }), {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('nav.reports')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 pb-28">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-0.5">
                <h2 class="text-xl font-semibold tracking-tight">
                    {{ t('reports.title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('reports.description') }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-1 print:hidden">
                <Button
                    data-test="share-report"
                    :disabled="exporting"
                    @click="exportPng(true)"
                >
                    <Share2 />{{ t('reports.share_action') }}
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="t('reports.more_actions')"
                            data-test="report-actions"
                        >
                            <Ellipsis />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            :disabled="exporting"
                            @select="exportPng(false)"
                        >
                            <Download />{{ t('reports.download_png') }}
                        </DropdownMenuItem>
                        <DropdownMenuItem @select="copyText">
                            <FileText />{{ t('reports.copy_text') }}
                        </DropdownMenuItem>
                        <DropdownMenuItem @select="printReport">
                            <Printer />{{ t('reports.print') }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>

        <PeriodPicker
            :period="report.period"
            :label="t('reports.period')"
            @change="pick"
        />

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t('reports.closing_balances') }}</h3>
            <ReportMembers :members="report.members" :totals="report.totals" />
        </section>

        <section class="space-y-2">
            <h3 class="font-semibold">{{ t('dashboard.plan') }}</h3>
            <ReportPlan
                :transfers="report.transfers"
                :members="report.members"
            />
        </section>

        <ReportItems :bills="report.bills" :settlements="report.settlements" />
    </div>

    <!-- Off-screen, light-only: captured to PNG; the printable report is teleported to <body>. -->
    <div
        class="pointer-events-none fixed top-0 -z-50 -translate-x-[9999px]"
        aria-hidden="true"
    >
        <ReportCard ref="card" :report="report" />
    </div>
    <ReportPrint :report="report" />
</template>
