<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeftRight, ArrowRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { balanceStatus } from '@/lib/balanceStatus';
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

const title = props.settlement ? 'settlements.edit' : 'settlements.new';

// One page for create and edit, so the last crumb is set here rather than in defineOptions.
setLayoutProps({
    breadcrumbs: [
        { title: 'nav.settlements', href: index() },
        { title, href: '#' },
    ],
});

const initial: Values = props.settlement ??
    props.prefill ?? {
        from: null,
        to: null,
        amount: null,
    };

const from = ref(initial.from ? String(initial.from) : '');
const to = ref(initial.to ? String(initial.to) : '');
const amount = ref(initial.amount ? formatHundredths(initial.amount) : '');

// The user's local date: toISOString() is UTC and reads as yesterday just after midnight in UTC+ zones.
const today = new Date().toLocaleDateString('en-CA');

const formProps = props.settlement
    ? SettlementController.update.form(props.settlement.id)
    : SettlementController.store.form();

const member = (id: string) => props.members.find((m) => String(m.id) === id);
const balanceOf = (id: string) => props.balances[Number(id)] ?? 0;

function swap() {
    [from.value, to.value] = [to.value, from.value];
}

/** What the payer still owes, capped by what the receiver is owed once one is picked; 0 hides the shortcut. */
const fullAmount = computed(() => {
    if (!member(from.value)) {
        return 0;
    }

    const owes = Math.max(0, -balanceOf(from.value));

    return member(to.value)
        ? Math.min(owes, Math.max(0, balanceOf(to.value)))
        : owes;
});

/**
 * Both parties' Net Balance before and after this Settlement: paying raises the payer's balance,
 * receiving lowers the receiver's. Null until both sides and a valid amount are in.
 */
const effect = computed(() => {
    const piasters = parseHundredths(amount.value);
    const payer = member(from.value);
    const receiver = member(to.value);

    if (!piasters || !payer || !receiver || payer.id === receiver.id) {
        return null;
    }

    const rows = [
        { member: payer, before: balanceOf(from.value), change: piasters },
        { member: receiver, before: balanceOf(to.value), change: -piasters },
    ].map((row) => ({ ...row, after: row.before + row.change }));

    // Warn (never block) when the payer ends up owed: they paid more than they owed.
    const overpaid = rows[0].after > 0;

    return { rows, overpaid, owed: Math.max(0, -rows[0].before) };
});

/** Caught here rather than after a round trip; the server rule (`different`) still guards. */
const sameMember = computed(() => from.value !== '' && from.value === to.value);

const overpayNote = computed(() => {
    if (!effect.value?.overpaid) {
        return '';
    }

    const owed = effect.value.owed;

    return t(
        owed > 0 ? 'settlements.overpay_warning' : 'settlements.overpay_none',
        { name: effect.value.rows[0].member.name, owed: money(owed) },
    );
});
</script>

<template>
    <Head :title="t(title)" />

    <div class="mx-auto w-full max-w-2xl px-4 py-6">
        <Heading :title="t(title)" />

        <Form
            v-bind="formProps"
            class="flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <div class="flex items-center justify-between gap-2">
                    <Label for="amount">{{
                        t('settlements.amount', { currency })
                    }}</Label>
                    <Button
                        v-if="fullAmount > 0"
                        type="button"
                        variant="link"
                        size="sm"
                        class="h-auto p-0"
                        data-test="full-amount"
                        @click="amount = formatHundredths(fullAmount)"
                    >
                        {{ t('settlements.full_amount') }}
                        <span dir="ltr" class="tabular-nums">{{
                            money(fullAmount)
                        }}</span>
                    </Button>
                </div>
                <Input
                    id="amount"
                    v-model="amount"
                    name="amount"
                    inputmode="decimal"
                    dir="ltr"
                    class="h-12 text-start text-2xl font-semibold tabular-nums md:text-2xl"
                    placeholder="0.00"
                    required
                    :autofocus="amount === ''"
                />
                <InputError :message="errors.amount" />
            </div>

            <div class="grid grid-cols-[1fr_auto_1fr] items-start gap-x-2">
                <div class="grid min-w-0 gap-2">
                    <Label for="from_member_id">{{
                        t('settlements.from')
                    }}</Label>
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
                            v-for="m in members"
                            :key="m.id"
                            :value="String(m.id)"
                        >
                            {{ m.name }}
                            <template v-if="!m.is_active">
                                ({{ t('settlements.inactive') }})
                            </template>
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.from_member_id" />
                </div>

                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="mt-[1.375rem]"
                    :aria-label="t('settlements.swap')"
                    data-test="swap-parties"
                    @click="swap"
                >
                    <ArrowLeftRight />
                </Button>

                <div class="grid min-w-0 gap-2">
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
                            v-for="m in members"
                            :key="m.id"
                            :value="String(m.id)"
                        >
                            {{ m.name }}
                            <template v-if="!m.is_active">
                                ({{ t('settlements.inactive') }})
                            </template>
                        </option>
                    </NativeSelect>
                    <InputError
                        :message="
                            sameMember
                                ? t('settlements.same_member')
                                : errors.to_member_id
                        "
                    />
                </div>
            </div>

            <section
                v-if="effect"
                class="divide-y rounded-xl border"
                :aria-label="t('settlements.effect')"
                data-test="balance-effect"
            >
                <h2
                    class="rounded-t-xl bg-muted/40 px-4 py-2 text-sm text-muted-foreground"
                >
                    {{ t('settlements.effect') }}
                </h2>
                <div
                    v-for="row in effect.rows"
                    :key="row.member.id"
                    class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 py-3"
                >
                    <bdi class="min-w-0 truncate font-medium">{{
                        row.member.name
                    }}</bdi>
                    <span
                        class="ms-auto flex min-w-0 flex-wrap items-center justify-end gap-x-2 gap-y-1 text-sm"
                    >
                        <span
                            class="tabular-nums"
                            :class="balanceStatus(row.before).text"
                            dir="ltr"
                            >{{ money(row.before) }}</span
                        >
                        <ArrowRight
                            class="size-4 text-muted-foreground rtl:-scale-x-100"
                            aria-hidden="true"
                        />
                        <span
                            class="font-semibold tabular-nums"
                            :class="balanceStatus(row.after).text"
                            dir="ltr"
                            >{{ money(row.after) }}</span
                        >
                        <Badge
                            class="border-transparent"
                            :class="balanceStatus(row.after).class"
                        >
                            {{ t(balanceStatus(row.after).label) }}
                        </Badge>
                    </span>
                </div>
                <p
                    v-if="overpayNote"
                    class="px-4 py-3 text-sm"
                    data-test="overpay-warning"
                >
                    {{ overpayNote }}
                </p>
            </section>

            <!-- Mounted always so the warning is announced when it appears, not on every keystroke of the preview. -->
            <p class="sr-only" aria-live="polite">{{ overpayNote }}</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="settled_at">{{ t('settlements.date') }}</Label>
                    <Input
                        id="settled_at"
                        name="settled_at"
                        type="date"
                        dir="ltr"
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
