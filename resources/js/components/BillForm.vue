<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import BillSplit from '@/components/BillSplit.vue';
import type { SplitMember, SplitValues } from '@/components/BillSplit.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import type { RouteFormDefinition } from '@/wayfinder';

export type BillFormValues = {
    title: string;
    category: string;
    /** Decimal string such as "100.50"; the server parses it to piasters. */
    amount: string;
    bill_date: string;
    paid_by_member_id: number | null;
    notes: string;
} & SplitValues;

const props = defineProps<{
    /** Wayfinder form definition, e.g. `store.form()`; edit tickets pass their own. */
    form: RouteFormDefinition<'post' | 'put' | 'patch'>;
    values: BillFormValues;
    members: SplitMember[];
    categories: string[];
    submitLabel: string;
}>();

const { t, currency } = useI18n();

// Local copy: the <select>s are controlled; text inputs use default-value so the browser owns them.
const category = ref(props.values.category);
const payer = ref(props.values.paid_by_member_id ?? '');
// Controlled so the split preview follows what is typed.
const amount = ref(props.values.amount);
</script>

<template>
    <Form
        v-bind="form"
        class="flex flex-col gap-6"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-2">
            <Label for="amount">{{
                t('bills.field.amount', { currency })
            }}</Label>
            <Input
                id="amount"
                name="amount"
                type="text"
                inputmode="decimal"
                dir="ltr"
                class="h-12 text-start text-2xl font-semibold tabular-nums md:text-2xl"
                placeholder="0.00"
                v-model="amount"
                required
                :autofocus="values.amount === ''"
            />
            <InputError :message="errors.amount" />
        </div>

        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="title">{{ t('bills.field.title') }}</Label>
                <Input
                    id="title"
                    name="title"
                    :default-value="values.title"
                    required
                    maxlength="255"
                />
                <InputError :message="errors.title" />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="paid_by_member_id">{{
                        t('bills.field.payer')
                    }}</Label>
                    <NativeSelect
                        id="paid_by_member_id"
                        name="paid_by_member_id"
                        v-model="payer"
                        required
                    >
                        <option v-for="m in members" :key="m.id" :value="m.id">
                            {{ m.name }}
                            {{
                                m.is_active
                                    ? ''
                                    : `(${t('members.status.inactive')})`
                            }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.paid_by_member_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="bill_date">{{ t('bills.field.date') }}</Label>
                    <Input
                        id="bill_date"
                        name="bill_date"
                        type="date"
                        dir="ltr"
                        :default-value="values.bill_date"
                        required
                    />
                    <InputError :message="errors.bill_date" />
                </div>

                <div class="grid gap-2">
                    <Label for="category">{{
                        t('bills.field.category')
                    }}</Label>
                    <NativeSelect
                        id="category"
                        name="category"
                        v-model="category"
                    >
                        <option
                            v-for="value in categories"
                            :key="value"
                            :value="value"
                        >
                            {{ t(`bills.category.${value}`) }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.category" />
                </div>
            </div>
        </div>

        <BillSplit
            :members="members"
            :amount="amount"
            :values="values"
            :errors="errors"
        />

        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="notes">{{ t('bills.field.notes') }}</Label>
                <Input
                    id="notes"
                    name="notes"
                    :default-value="values.notes"
                    maxlength="2000"
                />
                <InputError :message="errors.notes" />
            </div>

            <!-- Extension point: the receipt upload (#12) slots in here. -->
            <slot :errors="errors" />
        </div>

        <div>
            <Button
                size="lg"
                class="w-full sm:w-auto"
                :disabled="processing"
                data-test="save-bill-button"
            >
                {{ submitLabel }}
            </Button>
        </div>
    </Form>
</template>
