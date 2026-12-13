<script setup lang="ts">
import { cn } from '@/lib/utils';

// ponytail: a styled native <select> (best mobile UX, free RTL); reach for ui/select only if rich options are needed.
const model = defineModel<string | number | null>();
</script>

<template>
    <select
        v-model="model"
        :class="
            cn(
                'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none md:text-sm dark:bg-input/30',
                'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                'aria-invalid:border-destructive aria-invalid:ring-destructive/20',
            )
        "
    >
        <slot />
    </select>
</template>
