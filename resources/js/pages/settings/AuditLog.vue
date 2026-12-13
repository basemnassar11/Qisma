<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import Heading from "@/components/Heading.vue";
import NativeSelect from "@/components/NativeSelect.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Label } from "@/components/ui/label";
import { useI18n } from "@/composables/useI18n";
import { index } from "@/routes/audit-log";

type Row = {
    id: number;
    user: string | null;
    subject_type: string;
    subject_id: number | null;
    action: string;
    before: unknown;
    after: unknown;
    created_at: string;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: "audit.title", href: index() }],
    },
});

const props = defineProps<{
    logs: {
        data: Row[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { subject: string | null };
    subjects: string[];
}>();

const { t, locale } = useI18n();

const when = (iso: string) =>
    new Date(iso).toLocaleString(
        locale.value === "ar" ? "ar-EG-u-nu-latn" : "en-GB",
    );

const pretty = (value: unknown) => JSON.stringify(value, null, 2);

/** Reload with the chosen subject type; omitting `page` returns to the first page. */
function filter(subject: string) {
    router.get(
        index({ query: { subject: subject || undefined } }),
        {},
        { preserveState: true },
    );
}
</script>

<template>
    <Head :title="t('audit.title')" />

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="t('audit.title')"
            :description="t('audit.description')"
        />

        <div class="grid gap-2">
            <Label for="subject">{{ t("audit.filter") }}</Label>
            <NativeSelect
                id="subject"
                :model-value="props.filters.subject ?? ''"
                @update:model-value="filter(String($event))"
            >
                <option value="">{{ t("audit.all") }}</option>
                <option v-for="s in subjects" :key="s" :value="s">
                    {{ t(`audit.subject.${s}`) }}
                </option>
            </NativeSelect>
        </div>

        <p v-if="logs.data.length === 0" class="text-sm text-muted-foreground">
            {{ t("audit.empty") }}
        </p>

        <ul v-else class="divide-y rounded-xl border">
            <li v-for="log in logs.data" :key="log.id" class="px-4 py-3">
                <details>
                    <summary
                        class="flex cursor-pointer flex-wrap items-center gap-2"
                    >
                        <Badge variant="secondary">
                            {{ t(`audit.action.${log.action}`) }}
                        </Badge>
                        <span class="font-medium">
                            {{ t(`audit.subject.${log.subject_type}`) }}
                            <span v-if="log.subject_id" dir="ltr"
                                >#{{ log.subject_id }}</span
                            >
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ log.user ?? t("audit.system") }}
                        </span>
                        <span
                            class="ms-auto text-sm text-muted-foreground"
                            dir="ltr"
                        >
                            {{ when(log.created_at) }}
                        </span>
                    </summary>
                    <div class="mt-3 grid gap-3 text-xs" dir="ltr">
                        <div v-if="log.before !== null">
                            <p class="mb-1 font-medium">
                                {{ t("audit.before") }}
                            </p>
                            <pre
                                class="overflow-x-auto rounded-md bg-muted p-2"
                                >{{ pretty(log.before) }}</pre>
                        </div>
                        <div v-if="log.after !== null">
                            <p class="mb-1 font-medium">
                                {{ t("audit.after") }}
                            </p>
                            <pre
                                class="overflow-x-auto rounded-md bg-muted p-2"
                                >{{ pretty(log.after) }}</pre>
                        </div>
                    </div>
                </details>
            </li>
        </ul>

        <nav
            v-if="logs.prev_page_url || logs.next_page_url"
            class="flex justify-between"
        >
            <Button
                v-if="logs.prev_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="logs.prev_page_url" preserve-scroll>{{
                    t("bills.page.prev")
                }}</Link>
            </Button>
            <span v-else />
            <Button
                v-if="logs.next_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="logs.next_page_url" preserve-scroll>{{
                    t("bills.page.next")
                }}</Link>
            </Button>
        </nav>
    </div>
</template>
