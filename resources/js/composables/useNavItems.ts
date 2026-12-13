import {
    BookOpen,
    EllipsisVertical,
    House,
    Receipt,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import { dashboard } from '@/routes';
import { index as indexBills } from '@/routes/bills';
import { index as indexSettlements } from '@/routes/settlements';
import { edit as editProfile } from '@/routes/profile';
import type { NavItem } from '@/types';

/** The shell's destinations: `main` fills the desktop sidebar; the mobile tab bar shows `main` + `more`. */
export function useNavItems() {
    const { t } = useI18n();
    const { isCurrentOrParentUrl } = useCurrentUrl();

    // ponytail: plain paths until the Bills/Settlements/Reports tickets add routes; swap in Wayfinder imports then.
    const main = computed<NavItem[]>(() => [
        { title: t('nav.home'), href: dashboard(), icon: House },
        { title: t('nav.bills'), href: indexBills(), icon: Receipt },
        { title: t('nav.settlements'), href: indexSettlements(), icon: Wallet },
        { title: t('nav.reports'), href: '/reports', icon: BookOpen },
    ]);

    const more = computed<NavItem>(() => ({
        title: t('nav.more'),
        href: editProfile(),
        icon: EllipsisVertical,
        isActive: isCurrentOrParentUrl('/settings'),
    }));

    return { main, more };
}
