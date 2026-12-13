<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';

defineOptions({
    layout: {
        title: 'invitations.accept.title',
    },
});

defineProps<{
    name: string;
    /** The signed invitation URL, posted back to as-is. */
    action: string;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('invitations.accept.title')" />

    <p class="mb-6 text-center text-sm text-muted-foreground">
        {{ t('invitations.accept.description', { name }) }}
    </p>

    <Form
        :action="action"
        method="post"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-2">
            <Label for="name">{{ t('invitations.accept.name') }}</Label>
            <Input id="name" name="name" :default-value="name" required />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="email">{{ t('auth.email') }}</Label>
            <Input
                id="email"
                type="email"
                name="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="password">{{ t('auth.password') }}</Label>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="new-password"
                :placeholder="t('auth.password')"
            />
            <InputError :message="errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="password_confirmation">{{
                t('auth.password_confirmation')
            }}</Label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                required
                autocomplete="new-password"
                :placeholder="t('auth.password')"
            />
            <InputError :message="errors.password_confirmation" />
        </div>

        <Button
            type="submit"
            class="w-full"
            :disabled="processing"
            data-test="accept-invitation-button"
        >
            <Spinner v-if="processing" />
            {{ t('invitations.accept.submit') }}
        </Button>
    </Form>
</template>
