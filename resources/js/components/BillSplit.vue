<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { parseHundredths } from '@/lib/hundredths';
import { allocate, canJoinSubset, SPLIT_MODES, splitBps } from '@/lib/split';
import type { MemberSplitRule, SplitMode } from '@/lib/split';

export type SplitMember = MemberSplitRule & { name: string };

export type SplitValues = {
    split_mode: SplitMode;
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
/** memberId -> bps for a mode, or null while the choice isn't saveable. */
const bpsOrNull = (
    splitMode: SplitMode,
    participants: number[],
    customBps: Map<number, number>,
) => {
    const bps = splitBps(splitMode, props.members, participants, customBps);

    return bps instanceof Map ? bps : null;
};

// The Default mode's fixed set: everyone the Ledger would split between.
const defaultMembers = computed(() => {
    const eligible = bpsOrNull('default', [], new Map());

    return props.members.filter((m) => eligible?.has(m.id));
});
// A new Bill starts with everyone who has a default percentage ticked.
const selected = ref<number[]>(
    props.values.participants.length
        ? [...props.values.participants]
        : defaultMembers.value.map((m) => m.id),
);

const customBps = computed(
    () =>
        new Map(
            selected.value.map((id) => [
                id,
                parseHundredths(percentages.value[id] ?? '') ?? 0,
            ]),
        ),
);
const customTotal = computed(() =>
    [...customBps.value.values()].reduce((a, b) => a + b, 0),
);
const customValid = computed(
    () => bpsOrNull('custom', selected.value, customBps.value) !== null,
);

/** memberId -> bps for the current mode; null when the choice isn't saveable yet. */
const weights = computed(() =>
    bpsOrNull(mode.value, selected.value, customBps.value),
);

const preview = computed<Map<number, number>>(() => {
    const total = parseHundredths(props.amount);

    if (!total || !weights.value) {
        return new Map();
    }

    return allocate(
        total,
        new Map([...weights.value].sort((a, b) => a[0] - b[0])),
    );
});

// Per-item errors arrive keyed "percentages.12" / "participants.0"; show the first one under the list.
const itemError = computed(
    () =>
        Object.entries(props.errors).find(([key]) =>
            /^(percentages|participants)\./.test(key),
        )?.[1],
);

/** The rows the list shows: the Default mode's fixed set, or everyone pickable. */
const rows = computed(() =>
    mode.value === 'default' ? defaultMembers.value : pickable.value,
);
</script>

<template>
    <fieldset class="grid min-w-0 grid-cols-1 gap-3">
        <legend class="mb-2 text-sm font-medium">
            {{ t('bills.split.mode') }}
        </legend>

        <div
            class="grid w-full grid-cols-3 rounded-lg border p-1 sm:inline-grid sm:w-fit"
        >
            <label
                v-for="m in SPLIT_MODES"
                :key="m"
                class="relative rounded-md px-2 py-1.5 text-center text-sm whitespace-nowrap text-muted-foreground transition-colors has-checked:bg-primary has-checked:text-primary-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50 sm:px-4"
            >
                <input
                    v-model="mode"
                    type="radio"
                    name="split_mode"
                    :value="m"
                    class="sr-only"
                />
                {{ t(`bills.split.${m}`) }}
            </label>
        </div>
        <p class="text-sm text-muted-foreground">
            {{ t(`bills.split.${mode}_hint`) }}
        </p>

        <ul class="divide-y rounded-xl border">
            <li
                v-for="m in rows"
                :key="m.id"
                class="flex min-h-14 items-center gap-3 px-4 py-2"
                :class="{
                    'opacity-60': mode === 'subset' && !canJoinSubset(m),
                }"
                :data-test="preview.has(m.id) ? 'split-preview-row' : undefined"
            >
                <component
                    :is="mode === 'default' ? 'div' : 'label'"
                    class="flex min-w-0 flex-1 items-center gap-3"
                >
                    <input
                        v-if="mode !== 'default'"
                        v-model="selected"
                        type="checkbox"
                        name="participants[]"
                        :value="m.id"
                        :disabled="mode === 'subset' && !canJoinSubset(m)"
                        class="size-4 shrink-0 accent-primary"
                    />
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{
                            m.name
                        }}</span>
                        <span
                            v-if="mode !== 'custom'"
                            class="block text-sm text-muted-foreground tabular-nums"
                        >
                            <span dir="ltr">{{
                                percent(weights?.get(m.id) ?? m.default_bps)
                            }}</span>
                        </span>
                        <!-- Custom mode: the % input takes the end column, so the amount sits under the name. -->
                        <span
                            v-else-if="preview.has(m.id)"
                            class="block text-sm text-muted-foreground tabular-nums"
                        >
                            <span dir="ltr">{{
                                money(preview.get(m.id)!)
                            }}</span>
                        </span>
                    </span>
                </component>

                <div
                    v-if="mode === 'custom' && selected.includes(m.id)"
                    class="flex w-24 shrink-0 items-center gap-1"
                >
                    <Input
                        v-model="percentages[m.id]"
                        :name="`percentages[${m.id}]`"
                        type="text"
                        inputmode="decimal"
                        dir="ltr"
                        class="h-8 text-start tabular-nums"
                        placeholder="0.00"
                        :aria-label="m.name"
                        :aria-invalid="
                            errors[`percentages.${m.id}`] ? true : undefined
                        "
                    />
                    <span class="text-sm text-muted-foreground">%</span>
                </div>
                <span
                    v-else-if="mode !== 'custom'"
                    class="w-28 shrink-0 text-end font-medium tabular-nums"
                >
                    <span v-if="preview.has(m.id)" dir="ltr">{{
                        money(preview.get(m.id)!)
                    }}</span>
                </span>
            </li>
            <li
                v-if="mode === 'custom'"
                class="flex flex-wrap items-center justify-between gap-x-3 rounded-b-xl bg-muted/40 px-4 py-3 text-sm"
                :class="
                    customValid ? 'text-muted-foreground' : 'text-destructive'
                "
                aria-live="polite"
            >
                <span>
                    {{ t('bills.split.total') }}:
                    <span dir="ltr" class="font-medium tabular-nums">{{
                        percent(customTotal)
                    }}</span>
                </span>
                <span v-if="!customValid">{{
                    t('bills.split.must_total')
                }}</span>
            </li>
        </ul>

        <p
            v-if="mode !== 'default' && selected.length === 0"
            class="text-sm text-destructive"
        >
            {{ t('bills.split.pick') }}
        </p>

        <InputError :message="errors.split_mode" />
        <InputError :message="errors.participants" />
        <InputError :message="errors.percentages" />
        <InputError :message="itemError" />
    </fieldset>
</template>
