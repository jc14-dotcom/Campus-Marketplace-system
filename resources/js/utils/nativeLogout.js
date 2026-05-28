import { router } from '@inertiajs/vue3';

const LOGOUT_MARKER_KEY = 'marketplace:logged-out';

const GUEST_PATH_PREFIXES = [
    '/login',
    '/register',
    '/forgot-password',
    '/reset-password',
];

const isGuestPath = (path) => GUEST_PATH_PREFIXES.some((prefix) => (
    path === prefix || path.startsWith(`${prefix}/`)
));

export const markLoggedOut = () => {
    try {
        sessionStorage.setItem(LOGOUT_MARKER_KEY, String(Date.now()));
    } catch {
        // Ignore storage failures and continue with logout.
    }
};

export const clearLoggedOutMark = () => {
    try {
        sessionStorage.removeItem(LOGOUT_MARKER_KEY);
    } catch {
        // Ignore storage failures and continue app flow.
    }
};

export const hasLoggedOutMark = () => {
    try {
        return Boolean(sessionStorage.getItem(LOGOUT_MARKER_KEY));
    } catch {
        return false;
    }
};

export const redirectToLoginIfLoggedOut = () => {
    if (!hasLoggedOutMark()) {
        return;
    }

    const currentPath = window.location.pathname || '/';
    if (isGuestPath(currentPath)) {
        return;
    }

    window.location.replace('/login');
};

export const submitNativeLogout = (logoutUrl) => {
    markLoggedOut();

    if (!logoutUrl) {
        window.location.replace('/login');
        return;
    }

    router.post(logoutUrl, {}, {
        preserveState: false,
        preserveScroll: false,
        replace: true,
        onFinish: () => {
            // If history or browser cache restores a protected page, force login.
            redirectToLoginIfLoggedOut();
        },
    });
};
