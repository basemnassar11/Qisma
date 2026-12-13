<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Copy, Link2, ShieldCheck, ShieldOff, Trash2, X } from '@lucide/vue';
import { toast } from 'vue-sonner';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import MemberAdminController from '@/actions/App/Http/Controllers/MemberAdminController';
import MemberController from '@/actions/App/Http/Controllers/MemberController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';

export type Member = {
    id: number;
    name: string;
    default_bps: number;
    is_active: boolean;
    has_user: boolean;
    is_admin: boolean;
    invitation_expires_at: string | null;
};

const props = defineProps<{
    member: Member;
    can: { manageAccess: boolean; delete: boolean };
}>();

const { t, locale } = useI18n();
const page = usePage();

/** Basis points -> "50.00%". */
const percent = (bps: number) => `${(bps / 100).toFixed(2)}%`;

/** The just-created link, flashed once by the server for this Member only. */
const link = computed(() => {
    const flashed = page.flash.invitation as
        | { member_id: number; url: string }
        | undefined;

    return flashed?.member_id === props.member.id ? flashed.url : null;
});

const expires = computed(() =>
    props.member.invitation_expires_at
        ? new Date(props.member.invitation_expires_at).toLocaleDateString(
              `${locale.value}-u-nu-latn`,
          )
        : null,
);

async function copy(url: string) {
    await navigator.clipboard.writeText(url);
    toast.success(t('invitations.copied'));
}

function remove() {
    if (window.confirm(t('members.confirm_delete'))) {
        router.delete(MemberController.destroy(props.member.id));
    }
}
</script>

<template>
    <li class="flex flex-col gap-3 px-4 py-3">
        <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ member.name }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ t('members.percentage') }}:
                    <span dir="ltr">{{ percent(member.default_bps) }}</span>
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-1">
                <Badge v-if="member.is_admin">
                    {{ t('members.admin') }}
                </Badge>
                <Badge :variant="member.is_active ? 'default' : 'secondary'">
                    {{
                        member.is_active
                            ? t('members.status.active')
                            : t('members.status.inactive')
                    }}
                </Badge>
                <Button
                    v-if="can.manageAccess && member.has_user"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="
                        member.is_admin
                            ? t('members.remove_admin')
                            : t('members.make_admin')
                    "
                    data-test="toggle-admin"
                    @click="
                        router.put(MemberAdminController.update(member.id), {
                            is_admin: !member.is_admin,
                        })
                    "
                >
                    <ShieldOff v-if="member.is_admin" />
                    <ShieldCheck v-else />
                </Button>
                <Button
                    v-if="can.delete"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('members.delete')"
                    data-test="delete-member"
                    @click="remove"
                >
                    <Trash2 />
                </Button>
            </div>
        </div>

        <div
            v-if="can.manageAccess && !member.has_user"
            class="flex flex-wrap items-center gap-2 text-sm"
        >
            <template v-if="expires">
                <span class="text-muted-foreground">
                    {{ t('invitations.pending', { date: expires }) }}
                </span>
                <Button
                    variant="outline"
                    size="sm"
                    data-test="regenerate-invitation"
                    @click="router.post(InvitationController.store(member.id))"
                >
                    <Link2 />
                    {{ t('invitations.regenerate') }}
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    data-test="revoke-invitation"
                    @click="
                        router.delete(InvitationController.destroy(member.id))
                    "
                >
                    <X />
                    {{ t('invitations.revoke') }}
                </Button>
            </template>
            <Button
                v-else
                variant="outline"
                size="sm"
                data-test="invite-member"
                @click="router.post(InvitationController.store(member.id))"
            >
                <Link2 />
                {{ t('invitations.invite') }}
            </Button>
        </div>

        <div v-if="link" class="grid gap-2 rounded-lg border bg-muted/40 p-3">
            <p class="text-sm font-medium">
                {{ t('invitations.link_title') }}
            </p>
            <p class="text-sm text-muted-foreground">
                {{ t('invitations.link_hint', { name: member.name }) }}
            </p>
            <div class="flex items-center gap-2">
                <input
                    :value="link"
                    readonly
                    dir="ltr"
                    class="min-w-0 flex-1 rounded-md border bg-background px-2 py-1 text-xs"
                    data-test="invitation-link"
                    @focus="($event.target as HTMLInputElement).select()"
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
</template>
