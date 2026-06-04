import '../css/app.css';
import './bootstrap';
import './echo';
import 'flowbite';
import { clearLoggedOutMark, redirectToLoginIfLoggedOut } from '@/utils/nativeLogout';

import { createInertiaApp, router as inertiaRouter } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const allowedBrandThemes = ['logo', 'green'];

const normalizeBrandTheme = (theme) => (
    allowedBrandThemes.includes(theme) ? theme : 'logo'
);

const setBrandTheme = (theme, persist = true) => {
    const normalizedTheme = normalizeBrandTheme(theme);
    document.documentElement.setAttribute('data-brand-theme', normalizedTheme);

    if (persist) {
        localStorage.setItem('brand-theme', normalizedTheme);
    }

    return normalizedTheme;
};

const initializeBrandTheme = () => {
    const savedTheme = localStorage.getItem('brand-theme');

    // Default to the Campus Cart logo palette while keeping classic green available.
    return setBrandTheme(savedTheme ?? 'logo', true);
};

const getInitialPageProps = () => {
    const appRoot = document.getElementById('app');
    const rawPage = appRoot?.dataset?.page;

    if (!rawPage) {
        return {};
    }

    try {
        return JSON.parse(rawPage)?.props ?? {};
    } catch {
        return {};
    }
};

const initializeLogoutBackGuard = () => {
    const enforceLoggedOutRedirect = () => {
        redirectToLoginIfLoggedOut();
    };

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            enforceLoggedOutRedirect();
        }
    });

    window.addEventListener('popstate', enforceLoggedOutRedirect);

    const initialProps = getInitialPageProps();
    if (initialProps?.auth?.user) {
        clearLoggedOutMark();
    }

    inertiaRouter.on('success', (event) => {
        if (event.detail.page?.props?.auth?.user) {
            clearLoggedOutMark();
        }
    });

    enforceLoggedOutRedirect();
};

initializeBrandTheme();
initializeLogoutBackGuard();

window.__marketplaceTheme = {
    options: allowedBrandThemes,
    getBrandTheme: () => normalizeBrandTheme(
        localStorage.getItem('brand-theme')
        || document.documentElement.getAttribute('data-brand-theme')
        || 'logo',
    ),
    setBrandTheme,
};

const registerServiceWorker = () => {
    if (!('serviceWorker' in navigator) || import.meta.env.DEV) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Quietly fail in presentation mode if browser blocks SW registration.
        });
    });
};

registerServiceWorker();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
