<script setup lang="ts">
import TransferParties from '@/components/TransferParties.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Pencil, Plus, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { create, destroy, edit, index } from '@/routes/settlements';

type Settlement = {
    id: number;
    from: string;
    to: string;
    amount: number;
    settled_at: string;
    note: string | null;
    mine: 'paid' | 'received' | null;
    can: { update: boolean; delete: boolean };
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.settlements', href: index() }],
    },
});

const props = defineProps<{
    month: string;
    my_member_id: number | null;
    totals: { all: number; paid: number | null; received: number | null };
    settlements: Settlement[];
}>();

const { t, money } = useI18n();

function goToMonth(month: string) {
    if (month) {
        router.get(index({ query: { month } }), {}, { preserveScroll: true });
    }
}

/** "2026-12" shifted by `by` months, e.g. -1 -> "2026-11". */
function shiftMonth(by: number): string {
    const [year, month] = props.month.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1 + by, 1))
        .toISOString()
        .slice(0, 7);
}

function remove(settlement: Settlement) {
    if (window.confirm(t('settlements.confirm_delete'))) {
        router.delete(destroy(settlement.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('settlements.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-0.5">
                <h1 class="text-xl font-semibold tracking-tight">
                    {{ t('settlements.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ t('settlements.description') }}
                </p>
            </div>
            <Button as-child class="shrink-0" data-test="add-settlement">
                <Link :href="create()">
                    <Plus />{{ t('settlements.add') }}
                </Link>
            </Button>
        </div>

        <div
            class="flex items-center gap-1 sm:self-start"
            role="group"
            :aria-label="t('settlements.month')"
        >
            <Button
                variant="ghost"
                size="icon"
                :aria-label="t('bills.month.prev')"
                data-test="month-prev"
                @click="goToMonth(shiftMonth(-1))"
            >
                <ChevronLeft class="rtl:-scale-x-100" />
            </Button>
            <Input
                id="month"
                type="month"
                class="flex-1 sm:w-40 sm:flex-none"
                dir="ltr"
                :aria-label="t('settlements.month')"
                :model-value="month"
                @update:model-value="goToMonth(String($event))"
            />
            <Button
                variant="ghost"
                size="icon"
                :aria-label="t('bills.month.next')"
                data-test="month-next"
                @click="goToMonth(shiftMonth(1))"
            >
                <ChevronRight class="rtl:-scale-x-100" />
            </Button>
        </div>

        <section
            class="divide-y rounded-xl border"
            :aria-label="t('settlements.title')"
        >
            <dl
                class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 rounded-t-xl bg-muted/40 px-4 py-4"
                data-test="month-totals"
            >
                <div>
                    <dt class="text-sm text-muted-foreground">
                        {{ t('settlements.totals.month') }}
                    </dt>
                    <dd
                        class="text-2xl font-semibold tracking-tight tabular-nums"
                    >
                        <span dir="ltr">{{ money(totals.all) }}</span>
                    </dd>
                </div>
                <div v-if="my_member_id !== null" class="flex gap-6 text-end">
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            {{ t('settlements.totals.paid') }}
                        </dt>
                        <dd class="text-lg font-semibold tabular-nums">
                            <span dir="ltr">{{ money(totals.paid ?? 0) }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            {{ t('settlements.totals.received') }}
                        </dt>
                        <dd class="text-lg font-semibold tabular-nums">
                            <span dir="ltr">{{
                                money(totals.received ?? 0)
                            }}</span>
                        </dd>
                    </div>
                </div>
            </dl>

            <div
                v-if="settlements.length === 0"
                class="flex flex-col items-start gap-3 px-4 py-6"
            >
                <p class="text-sm text-muted-foreground">
                    {{ t('settlements.empty') }}
                </p>
                <Button
                    variant="outline"
                    size="sm"
                    @click="goToMonth(shiftMonth(-1))"
                >
                    {{ t('bills.month.prev') }}
                </Button>
            </div>

            <ul v-else class="divide-y">
                <li
                    v-for="settlement in settlements"
                    :key="settlement.id"
                    class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 py-3"
                >
                    <div class="min-w-32 flex-1">
                        <p class="truncate font-medium">
                            <TransferParties
                                :from="
                                    settlement.mine === 'paid'
                                        ? t('settlements.you')
                                        : settlement.from
                                "
                                :to="
                                    settlement.mine === 'received'
                                        ? t('settlements.you')
                                        : settlement.to
                                "
                            />
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            <span dir="ltr">{{ settlement.settled_at }}</span>
                            <template v-if="settlement.note">
                                · {{ settlement.note }}
                            </template>
                        </p>
                    </div>
                    <div class="ms-auto flex shrink-0 items-center gap-1">
                        <span
                            class="me-2 font-semibold tabular-nums"
                            dir="ltr"
                            >{{ money(settlement.amount) }}</span
                        >
                        <Button
                            v-if="settlement.can.update"
                            as-child
                            variant="ghost"
                            size="icon-sm"
                        >
                            <Link
                                :href="edit(settlement.id)"
                                :aria-label="t('settlements.edit')"
                            >
                                <Pencil />
                            </Link>
                        </Button>
                        <Button
                            v-if="settlement.can.delete"
                            variant="ghost"
                            size="icon-sm"
                            class="hover:bg-destructive/10 hover:text-destructive-foreground focus-visible:text-destructive-foreground"
                            :aria-label="t('settlements.delete')"
                            @click="remove(settlement)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
