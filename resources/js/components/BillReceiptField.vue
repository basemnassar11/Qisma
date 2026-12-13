<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';

export type Receipt = { url: string; is_image: boolean };

defineProps<{
    /** The receipt already attached to the Bill (edit only). */
    current?: Receipt | null;
    error?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <div class="grid gap-2">
        <Label for="receipt">{{ t('bills.field.receipt') }}</Label>
        <Input
            id="receipt"
            name="receipt"
            type="file"
            accept="image/jpeg,image/png,image/webp,application/pdf"
        />
        <p class="text-sm text-muted-foreground">
            {{ t('bills.receipt.hint') }}
        </p>
        <InputError :message="error" />

        <template v-if="current">
            <a
                :href="current.url"
                target="_blank"
                rel="noopener"
                class="text-sm underline underline-offset-4"
                data-test="current-receipt"
            >
                {{ t('bills.receipt.current') }}
            </a>
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="remove_receipt"
                    value="1"
                    class="size-4 accent-primary"
                    data-test="remove-receipt"
                />
                {{ t('bills.receipt.remove') }}
            </label>
        </template>
    </div>
</template>
