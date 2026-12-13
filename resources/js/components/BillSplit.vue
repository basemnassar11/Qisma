<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { parseHundredths } from '@/lib/hundredths';
import { allocate, FULL_BPS } from '@/lib/split';

export type SplitMember = {
    id: number;
    name: string;
    is_active: boolean;
    default_bps: number;
};

export type SplitValues = {
    split_mode: string;
    participants: number[];
    percentages: Record<string, string>;
};

const props = defineProps<{
    members: SplitMember[];
    /** The amount field's current text, so the preview follows it live. */
    amount: string;
    values: SplitValues;
    errors: Record<string, string>;
}>();

const { t, money, percent } = useI18n();

const modes = ['default', 'subset', 'custom'] as const;
const mode = ref(props.values.split_mode);
const percentages = ref<Record<string, string>>({
    ...props.values.percentages,
});

// Members that can take part: active ones, plus any already on this Bill (an edit keeps them visible).
const pickable = computed(() =>
    props.members.filter(
        (m) => m.is_active || props.values.participants.includes(m.id),
    ),
);
const defaults = computed(() =>
    props.members.filter((m) => m.is_active && m.default_bps > 0),
);
// A new Bill starts with everyone who has a default percentage ticked.
const selected = ref<number[]>(
    props.values.participants.length
        ? [...props.values.participants]
        : defaults.value.map((m) => m.id),
);

const customBps = computed(() =>
    selected.value.map(
        (id) => parseHundredths(percentages.value[id] ?? '') ?? 0,
    ),
);
const customTotal = computed(() => customBps.value.reduce((a, b) => a + b, 0));
const customValid = computed(
    () => customTotal.value === FULL_BPS && customBps.value.every((b) => b > 0),
);

/** memberId -> weight for the current mode; null when the choice isn't saveable yet. */
const weights = computed<Map<number, number> | null>(() => {
    const map = new Map<number, number>();
    if (mode.value === 'default') {
        defaults.value.forEach((m) => map.set(m.id, m.default_bps));
    } else if (mode.value === 'subset') {
        const chosen = new Map(
            [...selected.value]
                .sort((a, b) => a - b)
                .map((id) => [
                    id,
                    props.members.find((m) => m.id === id)?.default_bps ?? 0,
                ]),
        );
        const sum = [...chosen.values()].reduce((a, b) => a + b, 0);

        if (sum > 0 && [...chosen.values()].every((w) => w > 0)) {
            // Rescale to FULL_BPS first, exactly like SaveBill, so preview == saved Shares.
            allocate(FULL_BPS, chosen).forEach((bps, id) => map.set(id, bps));
        }
    } else if (customValid.value) {
        selected.value.forEach((id, i) => map.set(id, customBps.value[i]));
    }

    const sum = [...map.values()].reduce((a, b) => a + b, 0);

    return sum > 0 && [...map.values()].every((w) => w > 0) ? map : null;
});

const preview = computed(() => {
    const total = parseHundredths(props.amount);

    if (!total || !weights.value) {
        return [];
    }

    const shares = allocate(
        total,
        new Map([...weights.value].sort((a, b) => a[0] - b[0])),
    );

    return [...shares].map(([id, piasters]) => ({
        id,
        name: props.members.find((m) => m.id === id)?.name ?? '',
        piasters,
    }));
});
</script>

<template>
    <fieldset class="grid gap-3">
        <legend class="mb-1 text-sm font-medium">
            {{ t('bills.split.mode') }}
        </legend>

        <div class="flex flex-wrap gap-4">
            <label
                v-for="m in modes"
                :key="m"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="mode"
                    type="radio"
                    name="split_mode"
                    :value="m"
                    class="size-4 accent-primary"
                />
                {{ t(`bills.split.${m}`) }}
            </label>
        </div>
        <p class="text-sm text-muted-foreground">
            {{ t(`bills.split.${mode}_hint`) }}
        </p>

        <ul v-if="mode !== 'default'" class="grid gap-2">
            <li
                v-for="m in pickable"
                :key="m.id"
                class="flex items-center gap-3"
            >
                <label class="flex flex-1 items-center gap-2 text-sm">
                    <input
                        v-model="selected"
                        type="checkbox"
                        name="participants[]"
                        :value="m.id"
                        :disabled="mode === 'subset' && m.default_bps <= 0"
                        class="size-4 accent-primary"
                    />
                    {{ m.name }}
                    <span
                        v-if="mode === 'subset'"
                        dir="ltr"
                        class="text-muted-foreground"
                    >
                        {{ percent(m.default_bps) }}
                    </span>
                </label>
                <div
                    v-if="mode === 'custom' && selected.includes(m.id)"
                    class="flex w-28 items-center gap-1"
                >
                    <Input
                        v-model="percentages[m.id]"
                        :name="`percentages[${m.id}]`"
                        type="text"
                        inputmode="decimal"
                        dir="ltr"
                        class="text-start"
                        placeholder="0.00"
                        :aria-label="m.name"
                    />
                    <span>%</span>
                </div>
            </li>
        </ul>

        <p
            v-if="mode === 'custom'"
            class="text-sm font-medium"
            :class="customValid ? 'text-green-600' : 'text-destructive'"
        >
            {{ t('bills.split.total') }}:
            <span dir="ltr">{{ percent(customTotal) }}</span>
            <template v-if="!customValid">
                · {{ t('bills.split.must_total') }}
            </template>
        </p>
        <p
            v-if="mode !== 'default' && selected.length === 0"
            class="text-sm text-destructive"
        >
            {{ t('bills.split.pick') }}
        </p>

        <InputError :message="errors.split_mode" />
        <InputError :message="errors.participants" />
        <InputError :message="errors.percentages" />

        <div v-if="preview.length" class="rounded-md border p-3">
            <p class="mb-2 text-sm font-medium">
                {{ t('bills.split.preview') }}
            </p>
            <ul class="grid gap-1 text-sm">
                <li
                    v-for="row in preview"
                    :key="row.id"
                    class="flex justify-between"
                    data-test="split-preview-row"
                >
                    <span>{{ row.name }}</span>
                    <span dir="ltr">{{ money(row.piasters) }}</span>
                </li>
            </ul>
        </div>
    </fieldset>
</template>
