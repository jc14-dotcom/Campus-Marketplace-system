<template>
    <div class="relative" ref="containerRef">
        <button
            type="button"
            class="relative hidden sm:inline-flex items-center rounded-xl justify-center p-2.5 text-sm font-medium leading-none text-slate-700 transition dark:text-slate-200 nav-tab brand-interactive-shadow"
            :class="isOpen ? 'nav-tab-active' : 'nav-tab-idle'"
            title="Notifications"
            @click="toggle"
        >
            <span class="sr-only">Notifications</span>
            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/>
            </svg>
            <span
                v-if="localUnreadCount > 0"
                class="absolute -top-1 -right-1 flex min-w-[1.1rem] h-[1.1rem] items-center justify-center rounded-full bg-violet-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:ring-slate-900"
            >{{ badgeLabel }}</span>
        </button>

        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-1"
        >
            <div
                v-if="isOpen"
                class="absolute right-0 top-full z-50 mt-2 w-80 rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
            >
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Notifications</p>
                    <div class="flex items-center gap-3">
                        <button
                            v-if="hasUnread"
                            type="button"
                            class="text-xs font-medium text-violet-600 hover:text-violet-700 dark:text-violet-400 dark:hover:text-violet-300"
                            @click="markAllRead"
                        >
                            Mark all read
                        </button>
                        <button
                            v-if="hasRead"
                            type="button"
                            class="text-xs font-medium text-slate-400 hover:text-rose-500 dark:text-slate-500 dark:hover:text-rose-400"
                            @click="clearRead"
                        >
                            Clear read
                        </button>
                    </div>
                </div>

                <div class="max-h-[22rem] overflow-y-auto">
                    <div v-if="loading" class="flex items-center justify-center py-10">
                        <svg class="h-5 w-5 animate-spin text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                    </div>

                    <div v-else-if="notifications.length === 0" class="py-10 text-center">
                        <svg class="mx-auto h-8 w-8 text-slate-300 dark:text-slate-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/>
                        </svg>
                        <p class="mt-2 text-sm text-slate-400 dark:text-slate-500">No notifications yet</p>
                    </div>

                    <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                        <li
                            v-for="notification in notifications"
                            :key="notification.id"
                            class="group cursor-pointer transition"
                            :class="!notification.read_at
                                ? 'bg-violet-50/60 hover:bg-violet-50 dark:bg-violet-950/20 dark:hover:bg-violet-950/30'
                                : 'hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                            @click="clickNotification(notification)"
                        >
                            <div class="flex items-start gap-3 px-4 py-3">
                                <img
                                    :src="notification.actor_avatar || '/images/avatar-default.svg'"
                                    class="h-9 w-9 flex-shrink-0 rounded-full object-cover"
                                    alt=""
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm leading-snug text-slate-800 dark:text-slate-200">{{ notification.message }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400 dark:text-slate-500">{{ timeAgo(notification.created_at) }}</p>
                                </div>
                                <div class="flex flex-shrink-0 items-center gap-1.5 pt-1">
                                    <span
                                        v-if="!notification.read_at"
                                        class="h-2 w-2 rounded-full bg-violet-500"
                                    />
                                    <button
                                        type="button"
                                        class="flex h-5 w-5 items-center justify-center rounded-md text-slate-300 opacity-0 transition hover:bg-rose-50 hover:text-rose-500 group-hover:opacity-100 dark:text-slate-600 dark:hover:bg-rose-950/30 dark:hover:text-rose-400"
                                        title="Delete notification"
                                        @click.stop="deleteNotification(notification.id, !notification.read_at)"
                                    >
                                        <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18 18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    unreadCount: {
        type: Number,
        default: 0,
    },
});

const isOpen = ref(false);
const loading = ref(false);
const notifications = ref([]);
const localUnreadCount = ref(props.unreadCount);
const containerRef = ref(null);

const badgeLabel = computed(() => (localUnreadCount.value > 99 ? '99+' : String(localUnreadCount.value)));
const hasUnread = computed(() => notifications.value.some((n) => !n.read_at));
const hasRead = computed(() => notifications.value.some((n) => n.read_at));

const fetchNotifications = async () => {
    loading.value = true;
    try {
        const { data } = await window.axios.get('/notifications');
        notifications.value = data.notifications ?? [];
        localUnreadCount.value = data.unread_count ?? 0;
    } catch {
        // silent
    } finally {
        loading.value = false;
    }
};

const toggle = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        fetchNotifications();
    }
};

const clickNotification = async (notification) => {
    if (!notification.read_at) {
        try {
            const { data } = await window.axios.post(`/notifications/${notification.id}`);
            notification.read_at = new Date().toISOString();
            localUnreadCount.value = data.unread_count ?? Math.max(0, localUnreadCount.value - 1);
        } catch {
            // silent
        }
    }
    isOpen.value = false;
    if (notification.url) {
        router.visit(notification.url);
    }
};

const markAllRead = async () => {
    try {
        await window.axios.post('/notifications/read-all');
        notifications.value.forEach((n) => {
            if (!n.read_at) {
                n.read_at = new Date().toISOString();
            }
        });
        localUnreadCount.value = 0;
    } catch {
        // silent
    }
};

const deleteNotification = async (id, wasUnread) => {
    try {
        const { data } = await window.axios.delete(`/notifications/${id}`);
        notifications.value = notifications.value.filter((n) => n.id !== id);
        if (wasUnread) {
            localUnreadCount.value = data.unread_count ?? Math.max(0, localUnreadCount.value - 1);
        }
    } catch {
        // silent
    }
};

const clearRead = async () => {
    try {
        await window.axios.delete('/notifications');
        notifications.value = notifications.value.filter((n) => !n.read_at);
    } catch {
        // silent
    }
};

const timeAgo = (isoString) => {
    const diff = Math.floor((Date.now() - new Date(isoString).getTime()) / 1000);
    if (diff < 60) return 'just now';
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    return `${Math.floor(diff / 86400)}d ago`;
};

const handleClickOutside = (event) => {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

const handleNotificationReceived = (event) => {
    localUnreadCount.value += 1;
    if (isOpen.value && event.detail) {
        notifications.value.unshift(event.detail);
    }
};

watch(() => props.unreadCount, (val) => {
    localUnreadCount.value = Number(val ?? 0);
});

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    window.addEventListener('app:notification-received', handleNotificationReceived);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
    window.removeEventListener('app:notification-received', handleNotificationReceived);
});
</script>
