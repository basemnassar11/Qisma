<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import { Toaster } from '@/components/ui/sonner';
import { useI18n } from '@/composables/useI18n';
import { home } from '@/routes';

const { t } = useI18n();

// ponytail: title/description are lang keys (t() returns unknown keys as-is) so defineOptions layouts can stay static.
defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-background">
        <!-- The book's cover: the one place brand teal fills a region (it continues the PWA theme-colour bar). -->
        <header class="relative bg-[#0f766e] text-white">
            <div class="absolute end-4 top-4">
                <LanguageSwitcher tone="cover" />
            </div>
            <Link
                :href="home()"
                class="mx-auto flex w-full max-w-sm flex-col items-center gap-2.5 px-6 pt-16 pb-7 outline-none focus-visible:ring-[3px] focus-visible:ring-[#ccfbf1]/70 md:gap-3 md:pt-16 md:pb-12"
            >
                <AppLogoIcon
                    class="size-10 fill-current md:size-12"
                    aria-hidden="true"
                />
                <span class="text-3xl leading-none font-semibold">
                    {{ t('app.name') }}
                </span>
                <span class="text-sm text-[#ccfbf1]">
                    {{ t('auth.cover.tagline') }}
                </span>
            </Link>
        </header>

        <main
            class="mx-auto flex w-full max-w-sm flex-col gap-8 px-6 pt-8 pb-12"
        >
            <div class="space-y-1.5">
                <h1 class="text-2xl font-semibold text-balance">
                    {{ t(title ?? '') }}
                </h1>
                <p
                    v-if="description"
                    class="text-sm text-pretty text-muted-foreground"
                >
                    {{ t(description) }}
                </p>
            </div>
            <slot />
        </main>
        <Toaster />
    </div>
</template>
