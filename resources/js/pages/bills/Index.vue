<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { create, index, show } from '@/routes/bills';

type BillRow = {
    id: number;
    title: string;
    category: string;
    amount: number;
    bill_date: string;
    payer: string;
};

type PageLink = { url: string | null; label: string; active: boolean };

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'bills.title', href: index() }],
    },
});

const props = defineProps<{
    bills: {
        data: BillRow[];
        prev_page_url: string | null;
        next_page_url: string | null;
        links: PageLink[];
    };
    filters: { month: string; category: string | null };
    categories: string[];
}>();

const { t, money } = useI18n();

/** Reload with the changed filter; clears paging by omitting `page`. */
function filter(changes: Partial<{ month: string; category: string }>) {
    const next = { ...props.filters, ...changes };

    router.get(
        index({
            query: {
                month: next.month || undefined,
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

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="month">{{ t('bills.filter.month') }}</Label>
                <Input
                    id="month"
                    type="month"
                    :model-value="filters.month"
                    @update:model-value="filter({ month: String($event) })"
                />
            </div>
            <div class="grid gap-2">
                <Label for="category">{{ t('bills.filter.category') }}</Label>
                <NativeSelect
                    id="category"
                    :model-value="filters.category ?? ''"
                    @update:model-value="filter({ category: String($event) })"
                >
                    <option value="">{{ t('bills.filter.all') }}</option>
                    <option v-for="c in categories" :key="c" :value="c">
                        {{ t(`bills.category.${c}`) }}
                    </option>
                </NativeSelect>
            </div>
        </div>

        <p v-if="bills.data.length === 0" class="text-sm text-muted-foreground">
            {{ t('bills.empty') }}
        </p>

        <ul v-else class="divide-y rounded-xl border">
            <li v-for="bill in bills.data" :key="bill.id">
                <Link
                    :href="show(bill.id)"
                    class="flex items-center justify-between gap-4 px-4 py-3 hover:bg-accent/50"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ bill.title }}</p>
                        <p
                            class="flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground"
                        >
                            <span dir="ltr">{{ bill.bill_date }}</span>
                            <span>{{ bill.payer }}</span>
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <span class="font-medium" dir="auto">{{
                            money(bill.amount)
                        }}</span>
                        <Badge variant="secondary">{{
                            t(`bills.category.${bill.category}`)
                        }}</Badge>
                    </div>
                </Link>
            </li>
        </ul>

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
