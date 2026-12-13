<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';

// Neutral on purpose: green is reserved for balance status (Colour Means Money rule).
defineProps<{ message: string }>();
</script>

<template>
    <div
        role="status"
        class="flex items-start gap-3 rounded-lg border bg-muted/50 px-4 py-3 text-sm"
    >
        <CircleCheck class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <p>{{ message }}</p>
    </div>
</template>
