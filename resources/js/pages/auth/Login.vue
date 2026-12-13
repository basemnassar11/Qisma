<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import AuthStatus from '@/components/AuthStatus.vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'auth.login.title',
        description: 'auth.login.description',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('auth.login.submit')" />

    <AuthStatus v-if="status" :message="status" />

    <div class="flex flex-col">
        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col"
        >
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="email">{{ t('auth.email') }}</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        dir="ltr"
                        required
                        v-focus
                        autocomplete="email"
                        placeholder="email@example.com"
                        :aria-invalid="!!errors.email"
                        aria-describedby="email-error"
                    />
                    <InputError id="email-error" :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">{{ t('auth.password') }}</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        :placeholder="t('auth.password')"
                        :aria-invalid="!!errors.password"
                        aria-describedby="password-error"
                    />
                    <InputError
                        id="password-error"
                        :message="errors.password"
                    />
                </div>
            </div>

            <!-- Both modify the password step; after the field in DOM so tab order runs email, password, remember, forgot, submit. -->
            <div class="mt-3 flex items-center justify-between gap-4">
                <Label for="remember" class="flex items-center gap-3 py-2">
                    <Checkbox id="remember" name="remember" />
                    <span>{{ t('auth.remember') }}</span>
                </Label>
                <TextLink
                    v-if="canResetPassword"
                    :href="request()"
                    class="py-2 text-sm"
                >
                    {{ t('auth.forgot') }}
                </TextLink>
            </div>

            <Button
                type="submit"
                class="mt-6 w-full"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ t('auth.login.submit') }}
            </Button>
        </Form>

        <PasskeyVerify placement="after" :separator="t('auth.or')" />
    </div>

    <p class="flex items-start gap-2 text-sm text-muted-foreground">
        <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        {{ t('auth.invite_only') }}
    </p>
</template>
