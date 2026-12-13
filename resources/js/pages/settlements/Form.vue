<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { formatHundredths, parseHundredths } from '@/lib/hundredths';
import { index } from '@/routes/settlements';
import SettlementController from '@/actions/App/Http/Controllers/SettlementController';

type Member = { id: number; name: string; is_active: boolean };
type Values = {
    from: number | null;
    to: number | null;
    amount: number | null;
    settled_at?: string;
    note?: string | null;
};

const props = defineProps<{
    members: Member[];
    /** Net Balance in piasters per member id (the edited Settlement left out). */
    balances: Record<number, number>;
    /** Query-string prefill: `from`, `to`, `amount` (piasters), e.g. from a Transfer Plan line. */
    prefill?: Values;
    settlement?: Values & { id: number };
}>();

const { t, money, currency } = useI18n();

const initial: Values = props.settlement ??
    props.prefill ?? {
        from: null,
        to: null,
        amount: null,
    };

const from = ref(initial.from ? String(initial.from) : '');
const to = ref(initial.to ? String(initial.to) : '');
const amount = ref(initial.amount ? formatHundredths(initial.amount) : '');

const today = new Date().toISOString().slice(0, 10);

const formProps = props.settlement
    ? SettlementController.update.form(props.settlement.id)
    : SettlementController.store.form();

/** Warn (never block) when the amount is more than the payer currently owes. */
const overpayment = computed(() => {
    const piasters = parseHundredths(amount.value);
    const payer = props.members.find(
        (member) => String(member.id) === from.value,
    );

    if (piasters === null || !payer) {
        return null;
    }

    const owed = Math.max(0, -(props.balances[payer.id] ?? 0));

    return piasters > owed ? { name: payer.name, owed } : null;
});
</script>

<template>
    <Head :title="settlement ? t('settlements.edit') : t('settlements.new')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <Heading
            :title="settlement ? t('settlements.edit') : t('settlements.new')"
        />

        <Form
            v-bind="formProps"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="from_member_id">{{ t('settlements.from') }}</Label>
                <NativeSelect
                    id="from_member_id"
                    v-model="from"
                    name="from_member_id"
                    required
                >
                    <option value="" disabled>
                        {{ t('settlements.select') }}
                    </option>
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="String(member.id)"
                    >
                        {{ member.name }}
                        <template v-if="!member.is_active">
                            ({{ t('settlements.inactive') }})
                        </template>
                    </option>
                </NativeSelect>
                <InputError :message="errors.from_member_id" />
            </div>

            <div class="grid gap-2">
                <Label for="to_member_id">{{ t('settlements.to') }}</Label>
                <NativeSelect
                    id="to_member_id"
                    v-model="to"
                    name="to_member_id"
                    required
                >
                    <option value="" disabled>
                        {{ t('settlements.select') }}
                    </option>
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="String(member.id)"
                    >
                        {{ member.name }}
                        <template v-if="!member.is_active">
                            ({{ t('settlements.inactive') }})
                        </template>
                    </option>
                </NativeSelect>
                <InputError :message="errors.to_member_id" />
            </div>

            <div class="grid gap-2">
                <Label for="amount">{{
                    t('settlements.amount', { currency })
                }}</Label>
                <Input
                    id="amount"
                    v-model="amount"
                    name="amount"
                    inputmode="decimal"
                    dir="ltr"
                    class="text-start"
                    placeholder="0.00"
                    required
                />
                <InputError :message="errors.amount" />
                <Alert v-if="overpayment" data-test="overpay-warning">
                    <AlertDescription>
                        {{
                            t('settlements.overpay_warning', {
                                name: overpayment.name,
                                owed: money(overpayment.owed),
                            })
                        }}
                    </AlertDescription>
                </Alert>
            </div>

            <div class="grid gap-2">
                <Label for="settled_at">{{ t('settlements.date') }}</Label>
                <Input
                    id="settled_at"
                    name="settled_at"
                    type="date"
                    :default-value="settlement?.settled_at ?? today"
                    required
                />
                <InputError :message="errors.settled_at" />
            </div>

            <div class="grid gap-2">
                <Label for="note">{{ t('settlements.note') }}</Label>
                <Input
                    id="note"
                    name="note"
                    :default-value="settlement?.note ?? ''"
                />
                <InputError :message="errors.note" />
            </div>

            <div class="flex gap-2">
                <Button :disabled="processing" data-test="save-settlement">
                    {{ t('settlements.save') }}
                </Button>
                <Button as-child variant="outline">
                    <Link :href="index()">{{ t('settlements.cancel') }}</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
