<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { update } from '@/routes/locale';

// 'cover': sits on the brand-teal auth band, so it uses the band's own teal ramp.
const { tone = 'default' } = defineProps<{ tone?: 'default' | 'cover' }>();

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
        class="inline-flex gap-1 rounded-lg p-1"
        :class="
            tone === 'cover'
                ? 'bg-[#115e59]'
                : 'bg-neutral-100 dark:bg-neutral-800'
        "
    >
        <Button
            v-for="code in locales"
            :key="code"
            type="button"
            size="sm"
            :variant="locale === code ? 'secondary' : 'ghost'"
            :aria-pressed="locale === code"
            :lang="code"
            :class="
                tone === 'cover'
                    ? locale === code
                        ? 'bg-white text-[#0f766e] hover:bg-white dark:bg-white dark:hover:bg-white'
                        : 'text-[#ccfbf1] hover:bg-[#0f766e] hover:text-white focus-visible:ring-[#ccfbf1]/60 dark:hover:bg-[#0f766e]'
                    : undefined
            "
            @click="choose(code)"
        >
            {{ t(`language.${code}`) }}
        </Button>
    </div>
</template>
