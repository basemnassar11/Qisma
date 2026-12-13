<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import BillForm from "@/components/BillForm.vue";
import BillReceiptField from "@/components/BillReceiptField.vue";
import type { SplitMember } from "@/components/BillSplit.vue";
import Heading from "@/components/Heading.vue";
import { useI18n } from "@/composables/useI18n";
import { index, store } from "@/routes/bills";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "bills.title", href: index() },
            { title: "bills.form.create", href: "#" },
        ],
    },
});

const props = defineProps<{
    members: SplitMember[];
    categories: string[];
    payer_id: number | null;
    today: string;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('bills.form.create')" />

    <div class="mx-auto w-full max-w-2xl px-4 py-6">
        <Heading
            :title="t('bills.form.create')"
            :description="t('bills.form.description')"
        />

        <BillForm
            :form="store.form()"
            :members="members"
            :categories="categories"
            :submit-label="t('bills.form.submit')"
            :values="{
                title: '',
                category: categories[0],
                amount: '',
                bill_date: today,
                paid_by_member_id: props.payer_id,
                notes: '',
                split_mode: 'default',
                participants: [],
                percentages: {},
            }"
        >
            <template #default="{ errors }">
                <BillReceiptField :error="errors.receipt" />
            </template>
        </BillForm>
    </div>
</template>
