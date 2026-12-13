<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import BillForm from "@/components/BillForm.vue";
import BillReceiptField from "@/components/BillReceiptField.vue";
import type { Receipt } from "@/components/BillReceiptField.vue";
import type { SplitMember, SplitValues } from "@/components/BillSplit.vue";
import Heading from "@/components/Heading.vue";
import { useI18n } from "@/composables/useI18n";
import { index, update } from "@/routes/bills";

const props = defineProps<{
    bill: {
        id: number;
        title: string;
        category: string;
        amount: string;
        bill_date: string;
        paid_by_member_id: number;
        notes: string | null;
        receipt: Receipt | null;
    } & SplitValues;
    members: SplitMember[];
    categories: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "bills.title", href: index() },
            { title: "bills.form.edit", href: "#" },
        ],
    },
});

const { t } = useI18n();
</script>

<template>
    <Head :title="t('bills.form.edit')" />

    <div class="mx-auto w-full max-w-2xl px-4 py-6">
        <Heading
            :title="t('bills.form.edit')"
            :description="t('bills.form.edit_description')"
        />

        <BillForm
            :form="update.form(props.bill.id)"
            :members="members"
            :categories="categories"
            :submit-label="t('bills.form.update')"
            :values="{
                ...props.bill,
                notes: props.bill.notes ?? '',
            }"
        >
            <template #default="{ errors }">
                <BillReceiptField
                    :current="props.bill.receipt"
                    :error="errors.receipt"
                />
            </template>
        </BillForm>
    </div>
</template>
