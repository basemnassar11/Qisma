<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { computed, ref } from 'vue';
import { Copy, Link2, Trash2, X } from '@lucide/vue';
import { toast } from 'vue-sonner';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import MemberAdminController from '@/actions/App/Http/Controllers/MemberAdminController';
import MemberController from '@/actions/App/Http/Controllers/MemberController';
import { memberInitial, useMemberAccess } from '@/components/MemberRow.vue';
import type { Member } from '@/components/MemberRow.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import { balanceStatus } from '@/lib/balanceStatus';
import { edit as editSplitRules } from '@/routes/split-rules';

const props = defineProps<{
    member: Member;
    can: { manageAccess: boolean; delete: boolean; updateSplitRules: boolean };
}>();

const open = defineModel<boolean>('open', { required: true });

const { t, percent, money, dir } = useI18n();
const status = computed(() => balanceStatus(props.member.balance));

// A bottom sheet on phones; from sm up it slides in from the inline start.
const wide = useMediaQuery('(min-width: 640px)');
const side = computed(() =>
    !wide.value ? 'bottom' : dir.value === 'rtl' ? 'right' : 'left',
);
const confirmingDelete = ref(false);
const { access, expires } = useMemberAccess();
const page = usePage();

// The sheet stays open across these visits, so the result shows where the keeper is looking.
// `busy` blocks a second tap until the first visit finishes: a double "Invite" would make
// two links and revoke the first one the keeper may already have copied.
const busy = ref(false);
const stay = {
    preserveState: true,
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};
const linkInput = ref<HTMLInputElement | null>(null);

/** The just-created link, flashed once by the server for this Member only. */
const link = computed(() => {
    const flashed = page.flash.invitation as
        | { member_id: number; url: string }
        | undefined;

    return flashed?.member_id === props.member.id ? flashed.url : null;
});

async function copy(url: string) {
    try {
        // navigator.clipboard is missing outside HTTPS, e.g. a self-hosted box on plain http.
        await navigator.clipboard.writeText(url);
        toast.success(t('invitations.copied'));
    } catch {
        linkInput.value?.select();
        toast.warning(t('invitations.copy_failed'));
    }
}

function invite() {
    router.post(InvitationController.store(props.member.id), {}, stay);
}

function revoke() {
    router.delete(InvitationController.destroy(props.member.id), stay);
}

function toggleAdmin() {
    router.put(
        MemberAdminController.update(props.member.id),
        { is_admin: !props.member.is_admin },
        stay,
    );
}

function remove() {
    confirmingDelete.value = false;
    router.delete(MemberController.destroy(props.member.id), stay);
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent
            :side="side"
            class="gap-0 overflow-y-auto"
            :class="
                side === 'bottom'
                    ? 'mx-auto max-h-[90dvh] w-full max-w-2xl rounded-t-xl pb-[env(safe-area-inset-bottom)]'
                    : 'w-full sm:max-w-md'
            "
            data-test="member-sheet"
        >
            <div
                v-if="side === 'bottom'"
                class="mx-auto mt-3 h-1 w-10 rounded-full bg-border"
                aria-hidden="true"
            />
            <SheetHeader
                class="flex-row items-center gap-3 p-4 pe-12 text-start"
                :class="side !== 'bottom' && 'pt-6'"
            >
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-lg font-medium text-muted-foreground"
                    aria-hidden="true"
                    >{{ memberInitial(member.name) }}</span
                >
                <div class="min-w-0">
                    <SheetTitle class="truncate text-lg font-semibold">{{
                        member.name
                    }}</SheetTitle>
                    <SheetDescription>
                        {{ t('members.percentage') }}:
                        <span dir="ltr" class="tabular-nums">{{
                            percent(member.default_bps)
                        }}</span>
                    </SheetDescription>
                </div>
            </SheetHeader>

            <div
                class="mx-4 mb-3 flex items-center justify-between gap-4 rounded-xl border px-4 py-3"
                :class="status.surface"
                data-test="member-balance"
            >
                <div class="min-w-0">
                    <p class="text-sm" :class="status.muted">
                        {{ t('members.balance') }}
                    </p>
                    <p
                        class="text-xl font-semibold tabular-nums"
                        :class="status.text"
                    >
                        <span dir="ltr">{{ money(member.balance) }}</span>
                    </p>
                </div>
                <Badge class="border-transparent" :class="status.class">{{
                    t(status.label)
                }}</Badge>
            </div>

            <ul class="mx-4 divide-y rounded-xl border">
                <li
                    v-if="can.manageAccess"
                    class="flex flex-col gap-3 px-4 py-3"
                    data-test="member-access"
                >
                    <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="font-medium">
                                {{ t('members.access') }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ access(member) }}
                            </p>
                        </div>
                        <Button
                            v-if="member.has_user"
                            variant="outline"
                            size="sm"
                            :disabled="busy"
                            data-test="toggle-admin"
                            @click="toggleAdmin"
                        >
                            {{
                                member.is_admin
                                    ? t('members.remove_admin')
                                    : t('members.make_admin')
                            }}
                        </Button>
                        <Button
                            v-else-if="!expires(member)"
                            variant="outline"
                            size="sm"
                            :disabled="busy"
                            data-test="invite-member"
                            @click="invite"
                        >
                            <Link2 />
                            {{ t('invitations.invite') }}
                        </Button>
                    </div>

                    <p
                        v-if="!member.has_user && expires(member) && !link"
                        class="text-sm text-muted-foreground"
                    >
                        {{ t('members.invite_once') }}
                    </p>
                    <div
                        v-if="!member.has_user && expires(member)"
                        class="flex flex-wrap gap-2"
                    >
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="busy"
                            data-test="regenerate-invitation"
                            @click="invite"
                        >
                            <Link2 />
                            {{ t('invitations.regenerate') }}
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            :disabled="busy"
                            data-test="revoke-invitation"
                            @click="revoke"
                        >
                            <X />
                            {{ t('invitations.revoke') }}
                        </Button>
                    </div>

                    <div
                        v-if="link"
                        class="grid gap-2 rounded-lg bg-muted/40 p-3"
                    >
                        <p class="text-sm font-medium">
                            {{ t('invitations.link_title') }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{
                                t('invitations.link_hint', {
                                    name: member.name,
                                })
                            }}
                        </p>
                        <div class="flex items-center gap-2">
                            <input
                                ref="linkInput"
                                :value="link"
                                readonly
                                dir="ltr"
                                :aria-label="t('invitations.link_title')"
                                class="h-8 min-w-0 flex-1 rounded-md border bg-background px-2 text-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                data-test="invitation-link"
                                @focus="
                                    ($event.target as HTMLInputElement).select()
                                "
                            />
                            <Button
                                size="sm"
                                data-test="copy-invitation"
                                @click="copy(link)"
                            >
                                <Copy />
                                {{ t('invitations.copy') }}
                            </Button>
                        </div>
                    </div>
                </li>

                <li
                    class="flex items-center justify-between gap-4 px-4 py-3"
                    data-test="member-split"
                >
                    <div class="min-w-0">
                        <p class="font-medium">{{ t('splitRules.title') }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{
                                member.is_active
                                    ? t('members.split_active')
                                    : t('members.split_inactive')
                            }}
                        </p>
                    </div>
                    <Button
                        v-if="can.updateSplitRules"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="editSplitRules()">{{
                            t('splitRules.edit')
                        }}</Link>
                    </Button>
                </li>
            </ul>

            <div v-if="can.delete" class="px-4 pt-2 pb-4">
                <Button
                    variant="ghost"
                    size="sm"
                    class="-ms-3 text-destructive hover:bg-destructive/10 hover:text-destructive"
                    :disabled="busy"
                    data-test="delete-member"
                    @click="confirmingDelete = true"
                >
                    <Trash2 />
                    {{ t('members.delete') }}
                </Button>
            </div>
            <div v-else class="h-4" />
        </SheetContent>
    </Sheet>

    <Dialog v-model:open="confirmingDelete">
        <DialogContent class="sm:max-w-md">
            <DialogHeader class="text-start">
                <DialogTitle class="break-words">{{
                    t('members.delete_title', { name: member.name })
                }}</DialogTitle>
                <DialogDescription>{{
                    t('members.confirm_delete')
                }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button variant="outline" @click="confirmingDelete = false">
                    {{ t('common.cancel') }}
                </Button>
                <Button
                    variant="destructive"
                    :disabled="busy"
                    data-test="confirm-delete-member"
                    @click="remove"
                >
                    {{ t('members.delete') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
