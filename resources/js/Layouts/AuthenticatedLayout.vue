<script setup>
import Navbar from '@/Components/Layout/Navbar.vue';
import MobileBottomNav from '@/Components/Layout/MobileBottomNav.vue';
import ToastNotifications from '@/Components/UI/ToastNotifications.vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

defineProps({
    showPageHeader: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();

const normalizePathFromUrl = (urlValue) => {
    const rawUrl = String(urlValue || '').trim();
    if (rawUrl === '') {
        return '/';
    }

    try {
        const base = typeof window !== 'undefined' ? window.location.origin : 'http://localhost';
        return new URL(rawUrl, base).pathname || '/';
    } catch {
        return rawUrl.split('?')[0] || '/';
    }
};

const currentPath = computed(() => normalizePathFromUrl(page.url));

const navItems = computed(() => [
    {
        label: 'Home',
        href: route('marketplace.index'),
        activePath: '/marketplace',
        activeSort: null,
        only: ['products', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    },
    {
        label: 'My Listings',
        href: route('products.mine'),
        activePath: '/my-listings',
    },
    {
        label: 'Sellers',
        href: route('sellers.index'),
        activePath: '/sellers',
    },
    {
        label: 'Deals',
        href: route('marketplace.index'),
        activePath: '/marketplace',
        activeSort: 'deals',
        data: { sort: 'deals' },
        only: ['products', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    },
    {
        label: 'Sell',
        href: route('products.create'),
        activePath: '/products/create',
    },
]);

const savedCount = computed(() => Number(page.props.savedCount ?? 0));
const unreadMessagesCount = ref(Number(page.props.unreadMessagesCount ?? 0));
const unreadNotificationsCount = ref(Number(page.props.unreadNotificationsCount ?? 0));
const pageComponent = computed(() => String(page.component || ''));
const isMarketplaceLikeSkeleton = computed(() => (
    pageComponent.value === 'Marketplace'
    || pageComponent.value === 'SavedItems'
    || pageComponent.value === 'MyListings'
));

const isPageLoading = ref(false);
let loadingTimer = null;

const notify = (type, message, timeout = 3600) => {
    window.dispatchEvent(new CustomEvent('app:toast', {
        detail: {
            type,
            message,
            timeout,
        },
    }));
};

const isPartialReloadVisit = (event) => {
    const onlyProps = event?.detail?.visit?.only;
    return Array.isArray(onlyProps) && onlyProps.length > 0;
};

const isMutationVisit = (event) => {
    const method = String(event?.detail?.visit?.method || 'get').toLowerCase();
    return method !== 'get';
};

const isSamePathVisit = (event) => {
    const visitUrl = event?.detail?.visit?.url;
    if (!visitUrl) {
        return false;
    }

    return normalizePathFromUrl(visitUrl) === currentPath.value;
};

const beginLoading = (event) => {
    if (isPartialReloadVisit(event) || isMutationVisit(event) || isSamePathVisit(event)) {
        return;
    }

    clearTimeout(loadingTimer);
    loadingTimer = setTimeout(() => {
        isPageLoading.value = true;
    }, 120);
};

const endLoading = () => {
    clearTimeout(loadingTimer);
    isPageLoading.value = false;
};

const onVisitError = () => {
    endLoading();
    notify('error', 'Something went wrong while loading the page. Please try again.', 5000);
};

const onVisitInvalid = () => {
    endLoading();
    notify('error', 'Some fields are invalid. Please review your input and try again.', 4500);
};

const removeStart = router.on('start', beginLoading);
const removeFinish = router.on('finish', endLoading);
const removeError = router.on('error', onVisitError);
const removeInvalid = router.on('invalid', onVisitInvalid);

const publishUnreadCount = (count) => {
    const normalizedCount = Number(count ?? 0);
    window.__appUnreadMessagesCount = normalizedCount;
    window.dispatchEvent(new CustomEvent('app:unread-messages-updated', {
        detail: {
            count: normalizedCount,
        },
    }));
};

const handleUnreadCountEvent = (event) => {
    unreadMessagesCount.value = Number(event?.detail?.count ?? 0);
};

watch(() => page.props.unreadMessagesCount, (nextValue) => {
    const next = Number(nextValue ?? 0);
    unreadMessagesCount.value = next;
    publishUnreadCount(next);
});

watch(() => page.props.unreadNotificationsCount, (nextValue) => {
    unreadNotificationsCount.value = Number(nextValue ?? 0);
});

const publishOnlineUsers = (users) => {
    const userIds = Array.isArray(users)
        ? users.map((user) => Number(user?.id || 0)).filter((id) => id > 0)
        : [];

    window.__appOnlineUserIds = userIds;
    window.dispatchEvent(new CustomEvent('app:presence-online-users', {
        detail: { userIds },
    }));
};

onMounted(() => {
    window.addEventListener('app:unread-messages-updated', handleUnreadCountEvent);

    if (typeof window.__appUnreadMessagesCount === 'number') {
        unreadMessagesCount.value = Number(window.__appUnreadMessagesCount);
    } else {
        publishUnreadCount(unreadMessagesCount.value);
    }

    if (!window.Echo) {
        return;
    }

    if (!window.__appPresenceSubscribed) {
        window.__appPresenceSubscribed = true;

        window.Echo.join('online')
            .here((users) => {
                publishOnlineUsers(users);
            })
            .joining((user) => {
                const current = Array.isArray(window.__appOnlineUserIds) ? window.__appOnlineUserIds : [];
                const next = new Set(current);
                const userId = Number(user?.id || 0);
                if (userId > 0) {
                    next.add(userId);
                }
                publishOnlineUsers(Array.from(next).map((id) => ({ id })));
            })
            .leaving((user) => {
                const current = Array.isArray(window.__appOnlineUserIds) ? window.__appOnlineUserIds : [];
                const leavingId = Number(user?.id || 0);
                publishOnlineUsers(current.filter((id) => Number(id) !== leavingId).map((id) => ({ id })));
            });
    } else if (Array.isArray(window.__appOnlineUserIds)) {
        publishOnlineUsers(window.__appOnlineUserIds.map((id) => ({ id })));
    }

    const userId = Number(page.props.auth?.user?.id || 0);
    if (!userId) {
        return;
    }

    if (!window.__appUnreadSubscribedUsers) {
        window.__appUnreadSubscribedUsers = {};
    }

    if (window.__appUnreadSubscribedUsers[userId]) {
        return;
    }

    window.__appUnreadSubscribedUsers[userId] = true;

    window.Echo.private(`App.Models.User.${userId}`)
        .listen('.unread-messages.updated', (payload) => {
            publishUnreadCount(Number(payload?.count ?? 0));
        })
        .notification((notification) => {
            unreadNotificationsCount.value += 1;
            window.dispatchEvent(new CustomEvent('app:notification-received', {
                detail: {
                    id: notification.id,
                    type: notification.type ?? 'notification',
                    actor_id: notification.actor_id ?? null,
                    actor_name: notification.actor_name ?? '',
                    actor_avatar: notification.actor_avatar ?? '/images/avatar-default.svg',
                    message: notification.message ?? '',
                    url: notification.url ?? null,
                    product_id: notification.product_id ?? null,
                    product_title: notification.product_title ?? null,
                    conversation_id: notification.conversation_id ?? null,
                    read_at: null,
                    created_at: new Date().toISOString(),
                },
            }));
        });
});

onBeforeUnmount(() => {
    window.removeEventListener('app:unread-messages-updated', handleUnreadCountEvent);

    removeStart();
    removeFinish();
    removeError();
    removeInvalid();
    clearTimeout(loadingTimer);
});
</script>

<template>
    <div>
        <div class="min-h-screen bg-gray-100 dark:bg-slate-950">
            <Navbar :nav-items="navItems" :saved-count="savedCount" :unread-messages-count="unreadMessagesCount" :unread-notifications-count="unreadNotificationsCount" />
            <ToastNotifications />

            <!-- Page Heading -->
            <header
                class="bg-white dark:bg-slate-900 shadow"
                v-if="showPageHeader && $slots.header"
            >
                <div class="px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="pb-24 md:pb-0">
                <div v-if="isPageLoading" class="space-y-6 p-4 md:p-6">
                    <template v-if="isMarketplaceLikeSkeleton">
                        <div class="animate-pulse rounded-2xl bg-slate-200/80 p-6 dark:bg-slate-800/80">
                            <div class="h-6 w-48 rounded bg-slate-300 dark:bg-slate-700" />
                            <div class="mt-4 h-4 w-full rounded bg-slate-300 dark:bg-slate-700" />
                            <div class="mt-2 h-4 w-5/6 rounded bg-slate-300 dark:bg-slate-700" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                            <div v-for="item in 6" :key="item" class="animate-pulse rounded-2xl bg-slate-200/80 p-4 dark:bg-slate-800/80">
                                <div class="h-40 w-full rounded-xl bg-slate-300 dark:bg-slate-700" />
                                <div class="mt-4 h-4 w-3/4 rounded bg-slate-300 dark:bg-slate-700" />
                                <div class="mt-2 h-4 w-1/2 rounded bg-slate-300 dark:bg-slate-700" />
                                <div class="mt-4 h-9 w-24 rounded-lg bg-slate-300 dark:bg-slate-700" />
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <div class="animate-pulse rounded-2xl bg-slate-200/80 p-6 dark:bg-slate-800/80">
                            <div class="h-7 w-56 rounded bg-slate-300 dark:bg-slate-700" />
                            <div class="mt-3 h-4 w-80 rounded bg-slate-300 dark:bg-slate-700" />
                        </div>

                        <div class="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
                            <div class="animate-pulse rounded-2xl bg-slate-200/80 p-6 dark:bg-slate-800/80">
                                <div class="h-5 w-44 rounded bg-slate-300 dark:bg-slate-700" />
                                <div class="mt-4 h-10 w-full rounded-xl bg-slate-300 dark:bg-slate-700" />
                                <div class="mt-3 h-10 w-full rounded-xl bg-slate-300 dark:bg-slate-700" />
                                <div class="mt-4 h-10 w-32 rounded-xl bg-slate-300 dark:bg-slate-700" />
                            </div>
                            <div class="space-y-4">
                                <div class="animate-pulse rounded-2xl bg-slate-200/80 p-6 dark:bg-slate-800/80">
                                    <div class="h-5 w-40 rounded bg-slate-300 dark:bg-slate-700" />
                                    <div class="mt-4 h-10 w-full rounded-xl bg-slate-300 dark:bg-slate-700" />
                                    <div class="mt-3 h-10 w-full rounded-xl bg-slate-300 dark:bg-slate-700" />
                                </div>
                                <div class="animate-pulse rounded-2xl bg-slate-200/80 p-6 dark:bg-slate-800/80">
                                    <div class="h-5 w-36 rounded bg-slate-300 dark:bg-slate-700" />
                                    <div class="mt-4 h-10 w-40 rounded-xl bg-slate-300 dark:bg-slate-700" />
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <slot v-else />
            </main>

            <MobileBottomNav :unread-messages-count="unreadMessagesCount" />
        </div>
    </div>
</template>
