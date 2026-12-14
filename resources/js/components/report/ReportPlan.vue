<script setup lang="ts">
import TransferParties from '@/components/TransferParties.vue';
import { computed } from 'vue';
import { useI18n } from '@/composables/useI18n';
import type { Report } from '@/types/report';

const props = defineProps<{
    transfers: Report['transfers'];
    members: Report['members'];
}>();

const { t, money } = useI18n();

const names = computed(
    () => new Map(props.members.map((member) => [member.id, member.name])),
);
</script>

<template>
    <p v-if="transfers.length === 0" class="text-sm text-muted-foreground">
        {{ t('dashboard.plan_empty') }}
    </p>
    <ul v-else class="divide-y rounded-xl border" data-test="report-plan">
        <li
            v-for="transfer in transfers"
            :key="`${transfer.from}-${transfer.to}`"
            class="flex items-center justify-between gap-3 px-4 py-3"
        >
            <span class="min-w-0 font-medium break-words">
                <TransferParties
                    :from="names.get(transfer.from)"
                    :to="names.get(transfer.to)"
                />
            </span>
            <span class="shrink-0 font-semibold tabular-nums" dir="ltr">
                {{ money(transfer.piasters) }}
            </span>
        </li>
    </ul>
</template>
