<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { destroy, edit, index } from '@/routes/bills';

type Share = {
    member: { id: number; name: string };
    bps: number;
    amount: number;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'bills.title', href: index() }],
    },
});

const props = defineProps<{
    can: { update: boolean; delete: boolean };
    bill: {
        id: number;
        title: string;
        category: string;
        amount: number;
        bill_date: string;
        notes: string | null;
        receipt: { url: string; is_image: boolean } | null;
        split_mode: string;
        payer: { id: number; name: string };
        created_by: string | null;
        shares: Share[];
    };
}>();

const { t, money } = useI18n();

/** Basis points -> "50.00%". */
const percent = (bps: number) => `${(bps / 100).toFixed(2)}%`;

function remove() {
    if (window.confirm(t('bills.confirm_delete'))) {
        router.delete(destroy(props.bill.id));
    }
}
</script>

<template>
    <Head :title="bill.title" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div>
            <div class="flex items-start justify-between gap-4">
                <h2 class="text-xl font-semibold tracking-tight">
                    {{ bill.title }}
                </h2>
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        v-if="can.update"
                        as-child
                        variant="ghost"
                        size="icon-sm"
                    >
                        <Link
                            :href="edit(bill.id)"
                            :aria-label="t('bills.edit')"
                            data-test="edit-bill"
                        >
                            <Pencil />
                        </Link>
                    </Button>
                    <Button
                        v-if="can.delete"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('bills.delete')"
                        data-test="delete-bill"
                        @click="remove"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </div>
            <p class="mt-1 text-2xl font-semibold" dir="auto">
                {{ money(bill.amount) }}
            </p>
            <div
                class="mt-3 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
            >
                <Badge variant="secondary">{{
                    t(`bills.category.${bill.category}`)
                }}</Badge>
                <span dir="ltr">{{ bill.bill_date }}</span>
                <span>{{
                    t('bills.detail.paid_by', { name: bill.payer.name })
                }}</span>
                <span v-if="bill.created_by">{{
                    t('bills.detail.created_by', { name: bill.created_by })
                }}</span>
            </div>
            <p v-if="bill.notes" class="mt-3 text-sm whitespace-pre-line">
                {{ bill.notes }}
            </p>
        </div>

        <section v-if="bill.receipt">
            <h3 class="mb-2 text-base font-medium">
                {{ t('bills.field.receipt') }}
            </h3>
            <a
                :href="bill.receipt.url"
                target="_blank"
                rel="noopener"
                class="block"
                data-test="receipt-link"
            >
                <img
                    v-if="bill.receipt.is_image"
                    :src="bill.receipt.url"
                    :alt="t('bills.field.receipt')"
                    class="max-h-96 rounded-xl border"
                />
                <span v-else class="text-sm underline underline-offset-4">
                    {{ t('bills.receipt.open_pdf') }}
                </span>
            </a>
        </section>

        <section>
            <h3 class="mb-2 text-base font-medium">
                {{ t('bills.detail.shares') }}
                <span class="text-sm font-normal text-muted-foreground">
                    · {{ t(`bills.split.${bill.split_mode}`) }}
                </span>
            </h3>
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="share in bill.shares"
                    :key="share.member.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">
                            {{ share.member.name }}
                        </p>
                        <p class="text-sm text-muted-foreground" dir="ltr">
                            {{ percent(share.bps) }}
                        </p>
                    </div>
                    <span class="font-medium" dir="auto">{{
                        money(share.amount)
                    }}</span>
                </li>
            </ul>
        </section>

        <Link
            :href="index()"
            class="text-sm text-muted-foreground underline underline-offset-4"
        >
            {{ t('bills.detail.back') }}
        </Link>
    </div>
</template>
