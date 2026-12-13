<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import AuthStatus from '@/components/AuthStatus.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'auth.forgot.title',
        description: 'auth.forgot.description',
    },
});

defineProps<{
    status?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('auth.forgot.title')" />

    <AuthStatus v-if="status" :message="status" />

    <Form
        v-bind="email.form()"
        v-slot="{ errors, processing }"
        class="grid gap-8"
    >
        <div class="grid gap-2">
            <Label for="email">{{ t('auth.email') }}</Label>
            <Input
                id="email"
                type="email"
                name="email"
                dir="ltr"
                required
                autocomplete="email"
                v-focus
                placeholder="email@example.com"
                :aria-invalid="!!errors.email"
                aria-describedby="email-error"
            />
            <InputError id="email-error" :message="errors.email" />
        </div>

        <Button
            class="w-full"
            :disabled="processing"
            data-test="email-password-reset-link-button"
        >
            <Spinner v-if="processing" />
            {{ t('auth.forgot.submit') }}
        </Button>
    </Form>

    <p class="flex justify-center gap-1 text-sm text-muted-foreground">
        <span>{{ t('auth.forgot.back') }}</span>
        <TextLink :href="login()">{{ t('auth.login.submit') }}</TextLink>
    </p>
</template>
