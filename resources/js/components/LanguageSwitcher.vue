<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { update } from '@/routes/locale';

const { t, locale } = useI18n();
const locales = ['ar', 'en'] as const;

function choose(next: string) {
    if (next !== locale.value) {
        router.visit(update(), {
            data: { locale: next },
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <div
        role="group"
        :aria-label="t('language.label')"
        class="inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800"
    >
        <Button
            v-for="code in locales"
            :key="code"
            type="button"
            size="sm"
            :variant="locale === code ? 'secondary' : 'ghost'"
            :aria-pressed="locale === code"
            :lang="code"
            @click="choose(code)"
        >
            {{ t(`language.${code}`) }}
        </Button>
    </div>
</template>
