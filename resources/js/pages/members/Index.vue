<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import MemberController from '@/actions/App/Http/Controllers/MemberController';
import { index } from '@/routes/members';
import { edit as editSplitRules } from '@/routes/split-rules';

type Member = {
    id: number;
    name: string;
    default_bps: number;
    is_active: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'members.title', href: index() }],
    },
});

defineProps<{
    members: Member[];
    can: { create: boolean; updateSplitRules: boolean };
}>();

const { t } = useI18n();

/** Basis points -> "50.00%". */
const percent = (bps: number) => `${(bps / 100).toFixed(2)}%`;
</script>

<template>
    <Head :title="t('members.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-8 px-4 py-6">
        <div>
            <Heading
                :title="t('members.title')"
                :description="t('members.description')"
            />

            <p
                v-if="members.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t('members.empty') }}
            </p>

            <ul v-else class="divide-y rounded-xl border">
                <li
                    v-for="member in members"
                    :key="member.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ member.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ t('members.percentage') }}:
                            <span dir="ltr">{{
                                percent(member.default_bps)
                            }}</span>
                        </p>
                    </div>
                    <Badge
                        :variant="member.is_active ? 'default' : 'secondary'"
                    >
                        {{
                            member.is_active
                                ? t('members.status.active')
                                : t('members.status.inactive')
                        }}
                    </Badge>
                </li>
            </ul>
        </div>

        <div v-if="can.updateSplitRules">
            <Button
                as-child
                variant="outline"
                data-test="edit-split-rules-link"
            >
                <Link :href="editSplitRules()">{{ t('splitRules.edit') }}</Link>
            </Button>
        </div>

        <div v-if="can.create">
            <Heading
                variant="small"
                :title="t('members.add.title')"
                :description="t('members.add.description')"
            />

            <Form
                v-bind="MemberController.store.form()"
                class="mt-4 flex flex-col gap-4"
                reset-on-success
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name">{{ t('members.add.name') }}</Label>
                    <Input id="name" name="name" required />
                    <InputError :message="errors.name" />
                </div>

                <div>
                    <Button
                        :disabled="processing"
                        data-test="add-member-button"
                    >
                        {{ t('members.add.submit') }}
                    </Button>
                </div>
            </Form>
        </div>
    </div>
</template>
