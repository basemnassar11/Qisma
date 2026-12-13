<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { edit, update } from '@/routes/ledger-currency';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'ledgerCurrency.title', href: edit() }],
    },
});

defineProps<{ currencies: string[] }>();

const { t, currencyLabel } = useI18n();
const page = usePage();
const form = useForm({ currency: page.props.currency });

/** "SAR" -> "ر.س (SAR)" in Arabic; just "SAR" in English, where the label is the code. */
function optionLabel(code: string): string {
    const label = currencyLabel(code);

    return label === code ? code : `${label} (${code})`;
}

function save() {
    if (
        form.currency !== page.props.currency &&
        !window.confirm(
            t('ledgerCurrency.confirm', {
                currency: optionLabel(form.currency),
            }),
        )
    ) {
        return;
    }

    form.submit(update());
}
</script>

<template>
    <Head :title="t('ledgerCurrency.title')" />

    <h1 class="sr-only">{{ t('ledgerCurrency.title') }}</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('ledgerCurrency.title')"
            :description="t('ledgerCurrency.description')"
        />

        <form class="space-y-6" @submit.prevent="save">
            <div class="grid gap-2">
                <Label for="currency">{{ t('ledgerCurrency.label') }}</Label>
                <NativeSelect
                    id="currency"
                    name="currency"
                    v-model="form.currency"
                >
                    <option v-for="c in currencies" :key="c" :value="c">
                        {{ optionLabel(c) }}
                    </option>
                </NativeSelect>
                <p class="text-sm text-muted-foreground">
                    {{ t('ledgerCurrency.hint') }}
                </p>
                <InputError :message="form.errors.currency" />
            </div>

            <Button :disabled="form.processing">{{ t('common.save') }}</Button>
        </form>
    </div>
</template>
