<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import { useNavItems } from '@/composables/useNavItems';

const { t } = useI18n();
const { main, more } = useNavItems();
const { isCurrentOrParentUrl } = useCurrentUrl();

const tabs = computed(() =>
    [...main.value, more.value].map((item) => ({
        ...item,
        active: item.isActive ?? isCurrentOrParentUrl(item.href),
    })),
);
</script>

<template>
    <nav
        :aria-label="t('nav.main')"
        class="fixed inset-x-0 bottom-0 z-20 border-t bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
    >
        <ul class="grid grid-cols-5">
            <li v-for="tab in tabs" :key="tab.title">
                <Link
                    :href="tab.href"
                    :aria-current="tab.active ? 'page' : undefined"
                    :class="[
                        'flex flex-col items-center gap-1 px-1 py-2 text-xs',
                        tab.active
                            ? 'font-medium text-foreground'
                            : 'text-muted-foreground',
                    ]"
                >
                    <component :is="tab.icon" class="size-5" />
                    <span class="truncate">{{ tab.title }}</span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
