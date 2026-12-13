<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import MemberRow from '@/components/MemberRow.vue';
import type { Member } from '@/components/MemberRow.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import MemberController from '@/actions/App/Http/Controllers/MemberController';
import { index } from '@/routes/members';
import { edit as editSplitRules } from '@/routes/split-rules';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'members.title', href: index() }],
    },
});

defineProps<{
    members: Member[];
    can: {
        create: boolean;
        updateSplitRules: boolean;
        manageAccess: boolean;
        delete: boolean;
    };
}>();

const { t } = useI18n();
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
                <MemberRow
                    v-for="member in members"
                    :key="member.id"
                    :member="member"
                    :can="can"
                />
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
