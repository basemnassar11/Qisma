<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Plus } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import MemberRow from '@/components/MemberRow.vue';
import type { Member } from '@/components/MemberRow.vue';
import MemberSheet from '@/components/MemberSheet.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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

const props = defineProps<{
    members: Member[];
    can: {
        create: boolean;
        updateSplitRules: boolean;
        manageAccess: boolean;
        delete: boolean;
    };
}>();

const { t, percent } = useI18n();

const total = computed(() =>
    props.members.reduce(
        (sum, m) => (m.is_active ? sum + m.default_bps : sum),
        0,
    ),
);

/** Only someone who can act in a Member's sheet gets rows that open one. */
const interactive = computed(
    () =>
        props.can.manageAccess ||
        props.can.delete ||
        props.can.updateSplitRules,
);

const sheetOpen = ref(false);
const selectedId = ref<number | null>(null);
// Kept after a delete so the sheet can animate closed with its content still in place.
const shown = ref<Member | null>(null);

watch(
    () => props.members.find((m) => m.id === selectedId.value),
    (member) => {
        if (member) {
            shown.value = member;
        } else {
            sheetOpen.value = false;
        }
    },
);

function openMember(member: Member) {
    selectedId.value = member.id;
    shown.value = member;
    sheetOpen.value = true;
}

const adding = ref(false);
</script>

<template>
    <Head :title="t('members.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6">
        <div class="space-y-0.5">
            <h2 class="text-xl font-semibold tracking-tight">
                {{ t('members.title') }}
            </h2>
            <p
                class="text-sm text-muted-foreground"
                data-test="members-summary"
            >
                {{ t('members.count', { count: members.length }) }} ·
                {{ t('splitRules.total') }}:
                <span dir="ltr" class="tabular-nums">{{ percent(total) }}</span>
            </p>
        </div>

        <div
            v-if="members.length === 0"
            class="flex flex-col items-start gap-3 rounded-xl border px-4 py-6"
        >
            <p class="text-sm text-muted-foreground">
                {{ t('members.empty') }}
            </p>
            <Button v-if="can.create" variant="outline" @click="adding = true">
                <Plus />{{ t('members.add.title') }}
            </Button>
        </div>

        <section v-else class="flex flex-col gap-3">
            <ul
                class="divide-y overflow-hidden rounded-xl border"
                :aria-label="t('members.title')"
            >
                <MemberRow
                    v-for="member in members"
                    :key="member.id"
                    :member="member"
                    :interactive="interactive"
                    @open="openMember(member)"
                />
            </ul>

            <div
                v-if="can.create || can.updateSplitRules"
                class="flex flex-wrap items-center gap-2"
            >
                <Button
                    v-if="can.create"
                    data-test="open-add-member"
                    @click="adding = true"
                >
                    <Plus />{{ t('members.add.title') }}
                </Button>
                <Button
                    v-if="can.updateSplitRules"
                    as-child
                    variant="outline"
                    data-test="edit-split-rules-link"
                >
                    <Link :href="editSplitRules()">{{
                        t('splitRules.edit')
                    }}</Link>
                </Button>
            </div>
        </section>

        <MemberSheet
            v-if="shown"
            v-model:open="sheetOpen"
            :member="shown"
            :can="can"
        />

        <Dialog v-if="can.create" v-model:open="adding">
            <DialogContent class="sm:max-w-md">
                <Form
                    v-bind="MemberController.store.form()"
                    class="flex flex-col gap-4"
                    reset-on-success
                    v-slot="{ errors, processing }"
                    @success="adding = false"
                >
                    <DialogHeader class="text-start">
                        <DialogTitle>{{ t('members.add.title') }}</DialogTitle>
                        <DialogDescription>
                            {{ t('members.add.description') }}
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="name">{{ t('members.add.name') }}</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            maxlength="255"
                            autocomplete="off"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <DialogFooter>
                        <Button
                            :disabled="processing"
                            data-test="add-member-button"
                        >
                            {{ t('members.add.submit') }}
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</template>
