<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <g fill="currentColor">
            <path
                d="M 21.88 37.90 A 18.00 18.00 0 1 1 35.59 11.00 L 29.96 14.25 A 11.50 11.50 0 1 0 21.20 31.44 Z"
            />
            <path
                d="M 37.47 15.65 A 18.00 18.00 0 0 1 26.74 36.69 L 24.31 30.66 A 11.50 11.50 0 0 0 27.24 28.94 L 25.66 27.38 L 24.62 25.04 L 30.34 25.04 A 11.50 11.50 0 0 0 31.16 17.22 Z"
            />
        </g>
    </svg>
</template>
