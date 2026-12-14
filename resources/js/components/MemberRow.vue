<script setup lang="ts">
import { computed } from 'vue';
import { ChevronRight } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import { balanceStatus } from '@/lib/balanceStatus';

export type Member = {
    id: number;
    name: string;
    default_bps: number;
    is_active: boolean;
    /** Net Balance in piasters: positive is Creditor, negative Debtor. */
    balance: number;
    has_user: boolean;
    is_admin: boolean;
    invitation_expires_at: string | null;
};

const props = defineProps<{
    member: Member;
    /** Rows open the Member's sheet only for someone who can act there. */
    interactive: boolean;
}>();

defineEmits<{ open: [] }>();

const { t, percent } = useI18n();
const { access } = useMemberAccess();

const initial = computed(() => memberInitial(props.member.name));
const status = computed(() => balanceStatus(props.member.balance));
</script>

<script lang="ts">
/**
 * The avatar letter: the first whole character (an emoji stays whole), skipping the
 * Arabic article "ال" so "الجدة فاطمة" shows ج, not ا.
 */
export function memberInitial(name: string): string {
    const trimmed = name.trim();
    const word = /^ال\S/.test(trimmed) ? trimmed.slice(2) : trimmed;
    const [first] = new Intl.Segmenter().segment(word);

    return first?.segment ?? '?';
}

/** One line saying who can sign in: admin, has an account, invited until a date, or no account. */
export function useMemberAccess() {
    const { t, locale } = useI18n();

    function expires(member: Member): string | null {
        return member.invitation_expires_at
            ? new Date(member.invitation_expires_at).toLocaleDateString(
                  `${locale.value}-u-nu-latn`,
              )
            : null;
    }

    function access(member: Member): string {
        if (member.is_admin) {
            return `${t('members.admin')} · ${t('members.has_user')}`;
        }

        if (member.has_user) {
            return t('members.has_user');
        }

        const date = expires(member);

        return date
            ? t('invitations.pending', { date })
            : t('members.no_login');
    }

    return { access, expires };
}
</script>

<template>
    <li>
        <component
            :is="interactive ? 'button' : 'div'"
            :type="interactive ? 'button' : undefined"
            class="flex w-full items-center gap-3 px-4 py-3 text-start outline-none"
            :class="[
                interactive &&
                    'transition-colors hover:bg-muted/40 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset',
                !member.is_active && 'text-muted-foreground',
            ]"
            data-test="member-row"
            @click="interactive && $emit('open')"
        >
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted font-medium text-muted-foreground"
                aria-hidden="true"
                >{{ initial }}</span
            >
            <span class="min-w-0 flex-1">
                <span class="block truncate font-medium">{{
                    member.name
                }}</span>
                <span class="block text-sm text-muted-foreground">
                    <template v-if="!member.is_active"
                        >{{ t('members.status.inactive') }} ·
                    </template>
                    {{ access(member) }}
                </span>
            </span>
            <!-- Figure over badge, as in Closing Balances: the name keeps the row's width. -->
            <span class="flex shrink-0 flex-col items-end gap-1">
                <span class="font-medium tabular-nums" dir="ltr">{{
                    percent(member.default_bps)
                }}</span>
                <Badge
                    class="border-transparent"
                    :class="status.class"
                    data-test="member-status"
                    >{{ t(status.label) }}</Badge
                >
            </span>
            <ChevronRight
                v-if="interactive"
                class="size-4 shrink-0 text-muted-foreground rtl:rotate-180"
                aria-hidden="true"
            />
        </component>
    </li>
</template>
