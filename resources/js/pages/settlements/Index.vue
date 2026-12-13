<script setup lang="ts">
import TransferParties from '@/components/TransferParties.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { create, destroy, edit, index } from '@/routes/settlements';

type Settlement = {
    id: number;
    from: string;
    to: string;
    amount: number;
    settled_at: string;
    note: string | null;
    can: { update: boolean; delete: boolean };
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.settlements', href: index() }],
    },
});

const props = defineProps<{ month: string; settlements: Settlement[] }>();

const { t, money } = useI18n();

function changeMonth(event: Event) {
    const month = (event.target as HTMLInputElement).value;

    if (month) {
        router.get(index({ query: { month } }), {}, { preserveScroll: true });
    }
}

function remove(settlement: Settlement) {
    if (window.confirm(t('settlements.confirm_delete'))) {
        router.delete(destroy(settlement.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('settlements.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-0.5">
                <h1 class="text-xl font-semibold tracking-tight">
                    {{ t('settlements.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ t('settlements.description') }}
                </p>
            </div>
            <Button as-child data-test="add-settlement">
                <Link :href="create()">
                    <Plus />{{ t('settlements.add') }}
                </Link>
            </Button>
        </div>

        <div class="grid max-w-48 gap-2">
            <Label for="month">{{ t('settlements.month') }}</Label>
            <Input
                id="month"
                type="month"
                :model-value="props.month"
                @change="changeMonth"
            />
        </div>

        <p
            v-if="settlements.length === 0"
            class="text-sm text-muted-foreground"
        >
            {{ t('settlements.empty') }}
        </p>

        <ul v-else class="divide-y rounded-xl border">
            <li
                v-for="settlement in settlements"
                :key="settlement.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
            >
                <div class="min-w-0">
                    <p class="truncate font-medium">
                        <TransferParties
                            :from="settlement.from"
                            :to="settlement.to"
                        />
                    </p>
                    <p class="text-sm text-muted-foreground">
                        <span dir="ltr">{{ settlement.settled_at }}</span>
                        <template v-if="settlement.note">
                            · {{ settlement.note }}
                        </template>
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <span class="me-2 font-semibold" dir="ltr">{{
                        money(settlement.amount)
                    }}</span>
                    <Button
                        v-if="settlement.can.update"
                        as-child
                        variant="ghost"
                        size="icon-sm"
                    >
                        <Link
                            :href="edit(settlement.id)"
                            :aria-label="t('settlements.edit')"
                        >
                            <Pencil />
                        </Link>
                    </Button>
                    <Button
                        v-if="settlement.can.delete"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('settlements.delete')"
                        @click="remove(settlement)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
