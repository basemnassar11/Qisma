import { router } from '@inertiajs/vue3';

/** Keep <html lang dir> in step with the locale after every successful visit (the server renders the first load). */
export function initializeLocale(): void {
    router.on('success', (event) => {
        const { locale, dir } = event.detail.page.props;

        document.documentElement.lang = locale;
        document.documentElement.dir = dir;
    });
}
