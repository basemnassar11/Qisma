<script setup lang="ts">
import { ArrowRight } from '@lucide/vue';
import { useI18n } from '@/composables/useI18n';

/** "From pays To" for a Transfer or Settlement: the arrow follows the reading direction, names stay isolated. */
defineProps<{ from?: string; to?: string }>();

const { t } = useI18n();
</script>

<template>
    <bdi>{{ from }}</bdi>
    <ArrowRight
        class="mx-1 inline size-4 align-[-0.125em] rtl:-scale-x-100"
        aria-hidden="true"
    />
    <span class="sr-only">{{ t('dashboard.pays') }}</span>
    <bdi>{{ to }}</bdi>
</template>
