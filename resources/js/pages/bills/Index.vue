<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PeriodPicker from '@/components/PeriodPicker.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import type { Period, PeriodQuery } from '@/lib/period';
import { shiftPeriod } from '@/lib/period';
import { create, index, show } from '@/routes/bills';

type BillRow = {
    id: number;
    title: string;
    category: string;
    amount: number;
    bill_date: string;
    payer: string;
    my_share: number | null;
};

type PageLink = { url: string | null; label: string; active: boolean };

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'bills.title', href: index() }],
    },
});

const props = defineProps<{
    my_member_id: number | null;
    totals: { all: number; mine: number | null };
    bills: {
        data: BillRow[];
        prev_page_url: string | null;
        next_page_url: string | null;
        links: PageLink[];
    };
    period: Period;
    filters: { category: string | null };
    categories: string[];
}>();

const { t, money } = useI18n();

const previous = computed(() => shiftPeriod(props.period, -1));

/** Reload with the changed filter; clears paging by omitting `page`. */
function filter(changes: Partial<PeriodQuery & { category: string }>) {
    const next = {
        from: props.period.from,
        to: props.period.to,
        ...props.filters,
        ...changes,
    };

    router.get(
        index({
            query: {
                from: next.from,
                to: next.to,
                category: next.category || undefined,
            },
        }),
        {},
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head :title="t('bills.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-0.5">
                <h2 class="text-xl font-semibold tracking-tight">
                    {{ t('bills.title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('bills.description') }}
                </p>
            </div>
            <Button as-child class="shrink-0">
                <Link :href="create()" data-test="add-bill-link">
                    <Plus />{{ t('bills.add') }}
                </Link>
            </Button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <PeriodPicker
                :period="period"
                :label="t('bills.filter.month')"
                @change="filter($event)"
            />
            <NativeSelect
                id="category"
                class="w-full sm:ms-auto sm:w-auto"
                :aria-label="t('bills.filter.category')"
                :model-value="filters.category ?? ''"
                @update:model-value="filter({ category: String($event) })"
            >
                <option value="">{{ t('bills.filter.all') }}</option>
                <option v-for="c in categories" :key="c" :value="c">
                    {{ t(`bills.category.${c}`) }}
                </option>
            </NativeSelect>
        </div>

        <section
            class="divide-y rounded-xl border"
            :aria-label="t('bills.title')"
        >
            <dl
                class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 rounded-t-xl bg-muted/40 px-4 py-4"
                data-test="month-totals"
            >
                <div>
                    <dt class="text-sm text-muted-foreground">
                        {{
                            t(
                                filters.category
                                    ? 'bills.totals.category'
                                    : 'bills.totals.month',
                            )
                        }}
                    </dt>
                    <dd
                        class="text-2xl font-semibold tracking-tight tabular-nums"
                    >
                        <span dir="ltr">{{ money(totals.all) }}</span>
                    </dd>
                </div>
                <div v-if="totals.mine !== null" class="text-end">
                    <dt class="text-sm text-muted-foreground">
                        {{ t('bills.totals.mine') }}
                    </dt>
                    <dd class="text-lg font-semibold tabular-nums">
                        <span dir="ltr">{{ money(totals.mine) }}</span>
                    </dd>
                </div>
            </dl>

            <div
                v-if="bills.data.length === 0"
                class="flex flex-col items-start gap-3 px-4 py-6"
            >
                <p class="text-sm text-muted-foreground">
                    {{
                        t(
                            filters.category
                                ? 'bills.empty_category'
                                : 'bills.empty',
                        )
                    }}
                </p>
                <!-- A filtered Period may still have bills in other categories: offer those first; a custom range has no previous step. -->
                <Button
                    v-if="filters.category"
                    variant="outline"
                    size="sm"
                    data-test="clear-category"
                    @click="filter({ category: '' })"
                >
                    {{ t('bills.filter.all') }}
                </Button>
                <Button
                    v-else-if="previous"
                    variant="outline"
                    size="sm"
                    data-test="previous-period"
                    @click="filter(previous)"
                >
                    {{
                        t(
                            period.kind === 'year'
                                ? 'period.prev_year'
                                : 'bills.month.prev',
                        )
                    }}
                </Button>
            </div>

            <ul v-else class="divide-y">
                <li
                    v-for="bill in bills.data"
                    :key="bill.id"
                    class="last:*:rounded-b-xl"
                >
                    <Link
                        :href="show(bill.id)"
                        class="flex items-center justify-between gap-4 px-4 py-3 outline-none hover:bg-accent/50 focus-visible:bg-accent/50 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ bill.title }}</p>
                            <p
                                class="flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground"
                            >
                                <span dir="ltr">{{ bill.bill_date }}</span>
                                <span aria-hidden="true">·</span>
                                <span>{{ bill.payer }}</span>
                                <span aria-hidden="true">·</span>
                                <span>{{
                                    t(`bills.category.${bill.category}`)
                                }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end">
                            <span class="font-medium tabular-nums">
                                <span dir="ltr">{{ money(bill.amount) }}</span>
                            </span>
                            <span
                                v-if="bill.my_share !== null"
                                class="text-sm text-muted-foreground tabular-nums"
                                data-test="my-share"
                            >
                                {{ t('bills.my_share') }}
                                <span dir="ltr">{{
                                    money(bill.my_share)
                                }}</span>
                            </span>
                        </div>
                    </Link>
                </li>
            </ul>
        </section>

        <nav
            v-if="bills.prev_page_url || bills.next_page_url"
            class="flex justify-between"
        >
            <Button
                v-if="bills.prev_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="bills.prev_page_url" preserve-scroll>{{
                    t('bills.page.prev')
                }}</Link>
            </Button>
            <span v-else />
            <Button
                v-if="bills.next_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="bills.next_page_url" preserve-scroll>{{
                    t('bills.page.next')
                }}</Link>
            </Button>
        </nav>
    </div>
</template>
