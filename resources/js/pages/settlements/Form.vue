<script setup lang="ts">
import { Form, Head, Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { useI18n } from "@/composables/useI18n";
import { index } from "@/routes/settlements";
import SettlementController from "@/actions/App/Http/Controllers/SettlementController";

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

const { t, money } = useI18n();

const initial: Values = props.settlement ??
    props.prefill ?? {
        from: null,
        to: null,
        amount: null,
    };

/** Integer piasters -> "350.25" (the string the server parses). */
const toDecimal = (piasters: number) =>
    `${Math.floor(piasters / 100)}.${String(piasters % 100).padStart(2, "0")}`;

const from = ref(initial.from ? String(initial.from) : "");
const to = ref(initial.to ? String(initial.to) : "");
const amount = ref(initial.amount ? toDecimal(initial.amount) : "");

const today = new Date().toISOString().slice(0, 10);

const formProps = props.settlement
    ? SettlementController.update.form(props.settlement.id)
    : SettlementController.store.form();

/** Warn (never block) when the amount is more than the payer currently owes. */
const overpayment = computed(() => {
    const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(amount.value);
    const payer = props.members.find(
        (member) => String(member.id) === from.value,
    );

    if (!match || !payer) {
        return null;
    }

    const piasters =
        Number(match[1]) * 100 + Number((match[2] ?? "").padEnd(2, "0"));
    const owed = Math.max(0, -(props.balances[payer.id] ?? 0));

    return piasters > owed ? { name: payer.name, owed } : null;
});

const selectClass =
    "h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50";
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
                <Label for="from_member_id">{{ t("settlements.from") }}</Label>
                <select
                    id="from_member_id"
                    v-model="from"
                    name="from_member_id"
                    required
                    :class="selectClass"
                >
                    <option value="" disabled>
                        {{ t("settlements.select") }}
                    </option>
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="String(member.id)"
                    >
                        {{ member.name }}
                        <template v-if="!member.is_active">
                            ({{ t("settlements.inactive") }})
                        </template>
                    </option>
                </select>
                <InputError :message="errors.from_member_id" />
            </div>

            <div class="grid gap-2">
                <Label for="to_member_id">{{ t("settlements.to") }}</Label>
                <select
                    id="to_member_id"
                    v-model="to"
                    name="to_member_id"
                    required
                    :class="selectClass"
                >
                    <option value="" disabled>
                        {{ t("settlements.select") }}
                    </option>
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="String(member.id)"
                    >
                        {{ member.name }}
                        <template v-if="!member.is_active">
                            ({{ t("settlements.inactive") }})
                        </template>
                    </option>
                </select>
                <InputError :message="errors.to_member_id" />
            </div>

            <div class="grid gap-2">
                <Label for="amount">{{ t("settlements.amount") }}</Label>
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
                            t("settlements.overpay_warning", {
                                name: overpayment.name,
                                owed: money(overpayment.owed),
                            })
                        }}
                    </AlertDescription>
                </Alert>
            </div>

            <div class="grid gap-2">
                <Label for="settled_at">{{ t("settlements.date") }}</Label>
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
                <Label for="note">{{ t("settlements.note") }}</Label>
                <Input
                    id="note"
                    name="note"
                    :default-value="settlement?.note ?? ''"
                />
                <InputError :message="errors.note" />
            </div>

            <div class="flex gap-2">
                <Button :disabled="processing" data-test="save-settlement">
                    {{ t("settlements.save") }}
                </Button>
                <Button as-child variant="outline">
                    <Link :href="index()">{{ t("settlements.cancel") }}</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
