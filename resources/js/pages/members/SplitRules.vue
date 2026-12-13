<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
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

const { t } = useI18n();

const TOTAL_BPS = 10000;

/** Basis points -> "50.00". */
const toText = (bps: number) => (bps / 100).toFixed(2);

/** "50.25" -> 5025, or null when it is not a percentage with at most two decimals (no floats involved). */
function toBps(text: string): number | null {
    const match = /^(\d{1,3})(?:\.(\d{1,2}))?$/.exec(text.trim());

    if (!match) {
        return null;
    }

    const bps =
        Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'));

    return bps <= TOTAL_BPS ? bps : null;
}

// Rows are edited as text; the form payload is derived from them on submit.
const rows = reactive(
    props.members.map((m) => ({
        id: m.id,
        name: m.name,
        text: toText(m.default_bps),
        is_active: m.is_active,
    })),
);

const form = useForm<{ members: Omit<Member, 'name'>[] }>({ members: [] });

const parsed = computed(() =>
    rows.map((row) => ({ row, bps: toBps(row.text) })),
);

/** Same rule as the server: active total is exactly 10000, inactive members carry 0. */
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
const canSave = computed(() => allValid.value && total.value === TOTAL_BPS);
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
        <Heading
            :title="t('splitRules.title')"
            :description="t('splitRules.description')"
        />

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

            <div
                class="flex items-center justify-between rounded-xl border px-4 py-3 font-medium"
                :class="
                    canSave
                        ? 'text-green-600 dark:text-green-400'
                        : 'border-destructive text-destructive'
                "
                data-test="split-total"
                :data-valid="canSave"
            >
                <span>{{ t('splitRules.total') }}</span>
                <span dir="ltr">{{ toText(total) }}%</span>
            </div>

            <p v-if="!canSave" class="text-sm text-destructive">
                {{ t('splitRules.hint.invalid') }}
            </p>
            <p
                v-if="hasInactiveWithShare"
                class="text-sm text-muted-foreground"
            >
                {{ t('splitRules.hint.inactive') }}
            </p>
            <InputError :message="form.errors.members" />

            <div>
                <Button
                    :disabled="form.processing || !canSave"
                    data-test="save-split-rules-button"
                >
                    {{ t('splitRules.save') }}
                </Button>
            </div>
        </form>
    </div>
</template>
