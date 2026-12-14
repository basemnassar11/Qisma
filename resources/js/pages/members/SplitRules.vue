<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { formatHundredths, parseHundredths } from '@/lib/hundredths';
import { FULL_BPS } from '@/lib/split';
import { index } from '@/routes/members';
import { edit, update } from '@/routes/split-rules';

type Member = {
    id: number;
    name: string;
    default_bps: number;
    is_active: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'members.title', href: index() },
            { title: 'splitRules.title', href: edit() },
        ],
    },
});

const props = defineProps<{ members: Member[] }>();

const { t, percent } = useI18n();

/** "50.25" -> 5025, or null when it is not a percentage (at most 100, two decimals; no floats involved). */
function toBps(text: string): number | null {
    const bps = parseHundredths(text);

    return bps !== null && bps <= FULL_BPS ? bps : null;
}

// Rows are edited as text; the form payload is derived from them on submit.
const rows = reactive(
    props.members.map((m) => ({
        id: m.id,
        name: m.name,
        text: formatHundredths(m.default_bps),
        is_active: m.is_active,
    })),
);

const form = useForm<{ members: Omit<Member, 'name'>[] }>({ members: [] });

const parsed = computed(() =>
    rows.map((row) => ({ row, bps: toBps(row.text) })),
);

/** Same rule as the server: active total is exactly FULL_BPS, inactive members carry 0. */
const total = computed(() =>
    parsed.value.reduce(
        (sum, { row, bps }) => (row.is_active ? sum + (bps ?? 0) : sum),
        0,
    ),
);
const allValid = computed(() =>
    parsed.value.every(
        ({ row, bps }) => bps !== null && (row.is_active || bps === 0),
    ),
);
const canSave = computed(() => allValid.value && total.value === FULL_BPS);
/** How far the active total is from 100.00%, in bps: positive is over, negative is short. */
const gap = computed(() => total.value - FULL_BPS);
const hasInactiveWithShare = computed(() =>
    parsed.value.some(({ row, bps }) => !row.is_active && bps !== 0),
);

function setActive(row: (typeof rows)[number], active: boolean) {
    row.is_active = active;

    if (!active) {
        row.text = '0.00'; // deactivating means redistributing: the percentage must go to someone else
    }
}

function save() {
    form.members = parsed.value.map(({ row, bps }) => ({
        id: row.id,
        default_bps: bps ?? 0,
        is_active: row.is_active,
    }));
    form.submit(update());
}
</script>

<template>
    <Head :title="t('splitRules.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">
                {{ t('splitRules.title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('splitRules.description') }}
            </p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="save">
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="(row, i) in rows"
                    :key="row.id"
                    class="flex flex-col gap-1 px-4 py-3"
                >
                    <div class="flex items-center justify-between gap-4">
                        <label class="flex min-w-0 items-center gap-3">
                            <Checkbox
                                :model-value="row.is_active"
                                :aria-label="t('splitRules.active')"
                                @update:model-value="
                                    setActive(row, $event === true)
                                "
                            />
                            <span class="truncate font-medium">{{
                                row.name
                            }}</span>
                        </label>
                        <div class="flex items-center gap-1">
                            <Input
                                v-model="row.text"
                                type="text"
                                inputmode="decimal"
                                dir="ltr"
                                class="w-24 text-end"
                                :disabled="!row.is_active"
                                :aria-invalid="parsed[i].bps === null"
                                :aria-label="row.name"
                            />
                            <span class="text-muted-foreground">%</span>
                        </div>
                    </div>
                    <InputError
                        :message="form.errors[`members.${i}.default_bps`]"
                    />
                </li>
            </ul>

            <p
                v-if="hasInactiveWithShare"
                class="text-sm text-muted-foreground"
            >
                {{ t('splitRules.hint.inactive') }}
            </p>
            <InputError :message="form.errors.members" />

            <div
                class="sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] -mx-4 flex items-center justify-between gap-4 border-t bg-background px-4 py-3 md:bottom-0 md:mx-0 md:px-0"
                data-test="split-total"
                :data-valid="canSave"
            >
                <div class="min-w-0">
                    <p class="text-sm text-muted-foreground">
                        {{ t('splitRules.total') }}
                    </p>
                    <p class="text-lg font-semibold tabular-nums">
                        <span dir="ltr">{{ percent(total) }}</span>
                        <span
                            v-if="gap !== 0"
                            class="ms-2 text-sm font-normal text-muted-foreground"
                        >
                            {{
                                t(
                                    gap > 0
                                        ? 'splitRules.over'
                                        : 'splitRules.under',
                                )
                            }}
                            <span dir="ltr">{{ percent(Math.abs(gap)) }}</span>
                        </span>
                    </p>
                </div>
                <Button
                    class="shrink-0"
                    :disabled="form.processing || !canSave"
                    data-test="save-split-rules-button"
                >
                    {{ t('splitRules.save') }}
                </Button>
            </div>
        </form>
    </div>
</template>
