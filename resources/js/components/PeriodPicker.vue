<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import type { Period, PeriodQuery } from '@/lib/period';
import { monthPeriod, shiftPeriod, yearPeriod } from '@/lib/period';

/** Month | Year | Custom picker for every Period page; emits only complete, ordered from–to queries. */
const props = defineProps<{ period: Period; label: string }>();
const emit = defineEmits<{ change: [query: PeriodQuery] }>();

const { t } = useI18n();

type Mode = 'month' | 'year' | 'custom';
const modes: Mode[] = ['month', 'year', 'custom'];

const mode = ref<Mode>('month');
const from = ref('');
const to = ref('');

watch(
    () => props.period,
    (period) => {
        mode.value = period.kind === 'range' ? 'custom' : period.kind;
        from.value = period.from;
        to.value = period.to;
    },
    { immediate: true },
);

/** Month and Year switch at once, around the Period's first day; Custom waits for its dates. */
function pick(next: Mode) {
    mode.value = next;

    if (next === 'month') {
        emit('change', monthPeriod(props.period.from.slice(0, 7)));
    } else if (next === 'year') {
        emit('change', yearPeriod(Number(props.period.from.slice(0, 4))));
    }
}

function step(by: number) {
    const query = shiftPeriod(props.period, by);

    if (query) {
        emit('change', query);
    }
}

/** Applied once both dates are set and in order; a cleared or half-typed date is an empty value. */
function setRange(side: 'from' | 'to', value: string) {
    (side === 'from' ? from : to).value = value;

    if (from.value && to.value && from.value <= to.value) {
        emit('change', { from: from.value, to: to.value });
    }
}

function pickMonth(month: string) {
    if (month) {
        emit('change', monthPeriod(month));
    }
}

function pickYear(year: string) {
    if (/^\d{4}$/.test(year)) {
        emit('change', yearPeriod(Number(year)));
    }
}
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-2"
        role="group"
        :aria-label="label"
    >
        <div class="flex rounded-md border p-0.5" data-test="period-mode">
            <Button
                v-for="m in modes"
                :key="m"
                size="sm"
                :variant="mode === m ? 'secondary' : 'ghost'"
                :aria-pressed="mode === m"
                class="h-7"
                :data-test="`period-mode-${m}`"
                @click="pick(m)"
            >
                {{ t(`period.${m}`) }}
            </Button>
        </div>

        <div v-if="mode === 'custom'" class="flex items-center gap-1" dir="ltr">
            <Input
                type="date"
                class="w-36"
                :aria-label="t('period.from')"
                :max="to || undefined"
                data-test="period-from"
                :model-value="from"
                @update:model-value="setRange('from', String($event))"
            />
            <span aria-hidden="true">–</span>
            <Input
                type="date"
                class="w-36"
                :aria-label="t('period.to')"
                :min="from || undefined"
                data-test="period-to"
                :model-value="to"
                @update:model-value="setRange('to', String($event))"
            />
        </div>

        <div v-else class="flex items-center gap-1">
            <Button
                variant="ghost"
                size="icon"
                :aria-label="
                    t(mode === 'year' ? 'period.prev_year' : 'bills.month.prev')
                "
                data-test="period-prev"
                @click="step(-1)"
            >
                <ChevronLeft class="rtl:-scale-x-100" />
            </Button>
            <Input
                v-if="mode === 'month'"
                type="month"
                class="w-40"
                dir="ltr"
                :aria-label="t('period.month')"
                :model-value="period.from.slice(0, 7)"
                @update:model-value="pickMonth(String($event))"
            />
            <Input
                v-else
                type="number"
                inputmode="numeric"
                min="1900"
                max="9999"
                class="w-24"
                dir="ltr"
                :aria-label="t('period.year')"
                :model-value="period.from.slice(0, 4)"
                @change="pickYear(($event.target as HTMLInputElement).value)"
            />
            <Button
                variant="ghost"
                size="icon"
                :aria-label="
                    t(mode === 'year' ? 'period.next_year' : 'bills.month.next')
                "
                data-test="period-next"
                @click="step(1)"
            >
                <ChevronRight class="rtl:-scale-x-100" />
            </Button>
        </div>
    </div>
</template>
