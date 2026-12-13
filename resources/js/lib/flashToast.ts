import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { useI18n } from '@/composables/useI18n';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });
}

/**
 * Failures that never reach a page answer as a toast instead of Inertia's raw error modal:
 * offline (network error) and throttling (429).
 */
export function initializeRequestErrorToast(): void {
    const { t } = useI18n();

    router.on('networkError', (event) => {
        event.preventDefault();
        toast.error(t('errors.network'));
    });

    router.on('httpException', (event) => {
        const status = event.detail.response.status;

        // ponytail: no 419 branch; Laravel's Sec-Fetch-Site origin check means current browsers never get one.
        if (status === 429) {
            event.preventDefault();
            toast.warning(t('errors.throttled'));
        }
    });
}
