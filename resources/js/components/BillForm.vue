<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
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
};

const props = defineProps<{
    /** Wayfinder form definition, e.g. `store.form()`; edit tickets pass their own. */
    form: RouteFormDefinition<'post' | 'put' | 'patch'>;
    values: BillFormValues;
    members: { id: number; name: string; is_active: boolean }[];
    categories: string[];
    submitLabel: string;
}>();

const { t } = useI18n();

// Local copy: the <select>s are controlled; text inputs use default-value so the browser owns them.
const category = ref(props.values.category);
const payer = ref(props.values.paid_by_member_id ?? '');
</script>

<template>
    <Form
        v-bind="form"
        class="flex flex-col gap-4"
        v-slot="{ errors, processing }"
    >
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

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="amount">{{ t('bills.field.amount') }}</Label>
                <Input
                    id="amount"
                    name="amount"
                    type="text"
                    inputmode="decimal"
                    dir="ltr"
                    class="text-start"
                    placeholder="0.00"
                    :default-value="values.amount"
                    required
                />
                <InputError :message="errors.amount" />
            </div>

            <div class="grid gap-2">
                <Label for="bill_date">{{ t('bills.field.date') }}</Label>
                <Input
                    id="bill_date"
                    name="bill_date"
                    type="date"
                    :default-value="values.bill_date"
                    required
                />
                <InputError :message="errors.bill_date" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="category">{{ t('bills.field.category') }}</Label>
                <NativeSelect id="category" name="category" v-model="category">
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
        </div>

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

        <!-- Extension point: Subset/Custom split pickers (#11) and the receipt upload (#12) slot in here. -->
        <slot :errors="errors" />

        <div>
            <Button :disabled="processing" data-test="save-bill-button">
                {{ submitLabel }}
            </Button>
        </div>
    </Form>
</template>
