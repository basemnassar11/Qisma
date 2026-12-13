<script setup lang="ts">
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import { KeyRound } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
    // 'after': passkey is the secondary path, so the divider sits above the button.
    placement?: 'before' | 'after';
};

const props = defineProps<Props>();
const { t } = useI18n();

const { verify, isLoading, errorInstance, isSupported } = usePasskeyVerify({
    ...(props.routes
        ? {
              routes: {
                  options: props.routes.options.url,
                  submit: props.routes.submit.url,
              },
          }
        : {}),
    onSuccess: (response) => {
        router.visit(response.redirect ?? '/dashboard');
    },
});

// The library's messages are English-only. Cancelling the prompt is the person's own choice, so it shows nothing.
const error = computed(() => {
    const name = errorInstance.value?.name;

    if (!name || name === 'UserCancelledError') {
        return null;
    }

    return t(
        name === 'NotSupportedError'
            ? 'passkeys.unsupported'
            : 'auth.passkey.failed',
    );
});
</script>

<template>
    <div v-if="isSupported" class="flex flex-col">
        <div class="grid gap-2">
            <Button
                type="button"
                variant="outline"
                class="w-full"
                @click="verify"
                :disabled="isLoading"
            >
                <Spinner v-if="isLoading" />
                <KeyRound v-else class="size-4" />
                {{
                    isLoading
                        ? (props.loadingLabel ?? t('auth.passkey.loading'))
                        : (props.label ?? t('auth.passkey.label'))
                }}
            </Button>

            <div v-if="error" class="text-center">
                <InputError :message="error" />
            </div>
        </div>

        <!-- Decorative: hidden so a screen reader doesn't hear "or" after the button it follows in DOM order. -->
        <div
            aria-hidden="true"
            class="relative my-6"
            :class="{ 'order-first': placement === 'after' }"
        >
            <div class="absolute inset-0 flex items-center">
                <Separator class="w-full" />
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-background px-2 text-muted-foreground">
                    {{ props.separator ?? t('auth.passkey.separator') }}
                </span>
            </div>
        </div>
    </div>
</template>
