<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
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
    my_member_id: number | null;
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

const { t, money, percent } = useI18n();

// The viewer's own Share leads; the rest keep their saved order.
const shares = computed(() =>
    [...props.bill.shares].sort(
        (a, b) =>
            Number(b.member.id === props.my_member_id) -
            Number(a.member.id === props.my_member_id),
    ),
);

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
                <h2
                    class="min-w-0 text-xl font-semibold tracking-tight wrap-anywhere"
                >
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
                        class="text-destructive-foreground hover:bg-destructive/10 hover:text-destructive-foreground"
                        :aria-label="t('bills.delete')"
                        data-test="delete-bill"
                        @click="remove"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </div>
            <p
                class="mt-1 text-[clamp(1.75rem,9vw,2.25rem)] font-semibold tracking-tight tabular-nums"
            >
                <span dir="ltr">{{ money(bill.amount) }}</span>
            </p>
            <p
                class="mt-2 flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground"
            >
                <span>{{
                    t('bills.detail.paid_by', { name: bill.payer.name })
                }}</span>
                <span aria-hidden="true">·</span>
                <span dir="ltr">{{ bill.bill_date }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ t(`bills.category.${bill.category}`) }}</span>
            </p>
            <p
                v-if="bill.notes"
                class="mt-3 text-sm wrap-anywhere whitespace-pre-line"
            >
                {{ bill.notes }}
            </p>
        </div>

        <section class="space-y-2">
            <h3 class="font-semibold">
                {{ t('bills.detail.shares') }}
                <span class="text-sm font-normal text-muted-foreground">
                    · {{ t(`bills.split.${bill.split_mode}`) }}
                </span>
            </h3>
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="share in shares"
                    :key="share.member.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                    :data-test="
                        share.member.id === my_member_id
                            ? 'my-share'
                            : undefined
                    "
                >
                    <div class="min-w-0">
                        <p
                            class="flex items-center gap-2"
                            :class="
                                share.member.id === my_member_id
                                    ? 'font-semibold'
                                    : 'font-medium'
                            "
                        >
                            <span class="truncate">{{
                                share.member.name
                            }}</span>
                            <Badge
                                v-if="share.member.id === my_member_id"
                                variant="secondary"
                            >
                                {{ t('bills.detail.you') }}
                            </Badge>
                        </p>
                        <p class="text-sm text-muted-foreground tabular-nums">
                            <span dir="ltr">{{ percent(share.bps) }}</span>
                        </p>
                    </div>
                    <span
                        class="tabular-nums"
                        :class="
                            share.member.id === my_member_id
                                ? 'font-semibold'
                                : 'font-medium'
                        "
                    >
                        <span dir="ltr">{{ money(share.amount) }}</span>
                    </span>
                </li>
                <li
                    class="flex items-center justify-between gap-4 rounded-b-xl bg-muted/40 px-4 py-3 text-sm text-muted-foreground"
                >
                    <span>{{ t('bills.detail.total') }}</span>
                    <span class="tabular-nums">
                        <span dir="ltr">{{ money(bill.amount) }}</span>
                    </span>
                </li>
            </ul>
        </section>

        <section v-if="bill.receipt" class="space-y-2">
            <h3 class="font-semibold">
                {{ t('bills.field.receipt') }}
            </h3>
            <a
                :href="bill.receipt.url"
                target="_blank"
                rel="noopener"
                class="block w-fit"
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

        <footer
            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t pt-4 text-sm text-muted-foreground"
        >
            <Link :href="index()" class="underline underline-offset-4">
                {{ t('bills.detail.back') }}
            </Link>
            <p v-if="bill.created_by">
                {{ t('bills.detail.created_by', { name: bill.created_by }) }}
            </p>
        </footer>
    </div>
</template>
