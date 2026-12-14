<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { shiftMonth } from '@/lib/month';

/** ‹ month › picker for every `?month=` page; emits only non-empty "Y-m" values. */
const props = defineProps<{ month: string; label: string }>();
const emit = defineEmits<{ change: [month: string] }>();

const { t } = useI18n();

function go(month: string) {
    if (month) {
        emit('change', month);
    }
}
</script>

<template>
    <div class="flex items-center gap-1" role="group" :aria-label="label">
        <Button
            variant="ghost"
            size="icon"
            :aria-label="t('bills.month.prev')"
            data-test="month-prev"
            @click="go(shiftMonth(props.month, -1))"
        >
            <ChevronLeft class="rtl:-scale-x-100" />
        </Button>
        <Input
            id="month"
            type="month"
            class="flex-1 sm:w-40 sm:flex-none"
            dir="ltr"
            :aria-label="label"
            :model-value="month"
            @update:model-value="go(String($event))"
        />
        <Button
            variant="ghost"
            size="icon"
            :aria-label="t('bills.month.next')"
            data-test="month-next"
            @click="go(shiftMonth(props.month, 1))"
        >
            <ChevronRight class="rtl:-scale-x-100" />
        </Button>
    </div>
</template>
