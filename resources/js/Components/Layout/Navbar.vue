<template>
    <nav class="sticky top-0 z-30 antialiased">
        <div class="glass-panel border-x-0 border-t-0">
            <div class="max-w-screen-xl px-4 mx-auto py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 md:gap-8">
                    <Link :href="brandUrl" class="shrink-0 flex items-center gap-3">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 font-bold dark:bg-emerald-900/40 dark:text-emerald-300">M</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ brandName }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Curated marketplace</p>
                        </div>
                    </Link>

                    <ul class="hidden lg:flex items-center justify-start gap-2 md:gap-3 py-1">
                        <li v-for="item in navItems" :key="item.label" class="shrink-0">
                            <Link
                                :href="item.href"
                                :data="item.data || {}"
                                :only="item.only"
                                :preserve-state="item.preserveState ?? false"
                                :preserve-scroll="item.preserveScroll ?? false"
                                :replace="item.replace ?? false"
                                class="inline-flex rounded-full px-3 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition-colors"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <div class="flex items-center gap-1 md:gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center rounded-xl justify-center p-2 hover:bg-slate-100 text-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="toggleDarkMode"
                    >
                        <svg v-if="!isDark" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364-1.414-1.414M7.05 7.05 5.636 5.636m12.728 0L16.95 7.05M7.05 16.95l-1.414 1.414M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20.354 15.354A9 9 0 0 1 8.646 3.646a9 9 0 1 0 11.708 11.708Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>

                    <Link
                        :href="route('chat.index')"
                        class="hidden sm:inline-flex items-center rounded-xl justify-center px-3 py-2.5 hover:bg-slate-100 text-sm font-medium leading-none text-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span class="sr-only">Messages</span>
                        <svg class="w-5 h-5 lg:me-1" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8m-8 4h5m7-2c0 3.866-3.582 7-8 7a8.841 8.841 0 0 1-4.083-.98L4 19l1.395-3.72C4.512 14.042 4 12.574 4 11c0-3.866 3.582-7 8-7s8 3.134 8 7Z"/>
                        </svg>
                        <span class="hidden sm:flex">Messages</span>
                        <span v-if="props.unreadMessagesCount > 0" class="ms-2 rounded-full bg-rose-500 px-2 py-0.5 text-xs font-semibold text-white">{{ unreadBadgeLabel }}</span>
                    </Link>

                    <Link
                        :href="route('saved-items.index')"
                        class="hidden sm:inline-flex items-center rounded-xl justify-center px-3 py-2.5 hover:bg-slate-100 text-sm font-medium leading-none text-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span class="sr-only">Saved items</span>
                        <svg class="w-5 h-5 lg:me-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m12 17.27-4.15 2.35 1.1-4.72L5.1 11.24l4.89-.42L12 6.3l2.01 4.52 4.89.42-3.85 3.66 1.1 4.72L12 17.27Z"/>
                        </svg>
                        <span class="hidden sm:flex">Saved</span>
                        <span class="ms-2 rounded-full bg-emerald-500 px-2 py-0.5 text-xs font-semibold text-white">{{ savedCount }}</span>
                    </Link>

                    <div class="block">
                        <ProfileDropdown />
                    </div>

                    <button
                        type="button"
                        class="inline-flex lg:hidden items-center rounded-xl justify-center p-2 hover:bg-slate-100 text-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="isMobileMenuOpen = !isMobileMenuOpen"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                </div>
            </div>

            <div v-if="isMobileMenuOpen" class="lg:hidden mt-3 rounded-2xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                <div class="mb-3 flex items-center gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                    <img class="h-9 w-9 rounded-full object-cover" :src="user.avatar_url || '/images/avatar-default.svg'" alt="User avatar">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ user.name || 'Account' }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ user.email }}</p>
                    </div>
                </div>

                <ul class="space-y-1">
                    <li v-for="item in navItems" :key="`mobile-${item.label}`">
                        <Link
                            :href="item.href"
                            :data="item.data || {}"
                            :only="item.only"
                            :preserve-state="item.preserveState ?? false"
                            :preserve-scroll="item.preserveScroll ?? false"
                            :replace="item.replace ?? false"
                            class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="isMobileMenuOpen = false"
                        >
                            {{ item.label }}
                        </Link>
                    </li>
                </ul>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <Link :href="route('chat.index')" class="rounded-xl bg-rose-600 px-3 py-2.5 text-center text-sm font-semibold text-white" @click="isMobileMenuOpen = false">
                        Messages<span v-if="props.unreadMessagesCount > 0"> ({{ unreadBadgeLabel }})</span>
                    </Link>
                    <Link :href="route('saved-items.index')" class="rounded-xl bg-emerald-600 px-3 py-2.5 text-center text-sm font-semibold text-white" @click="isMobileMenuOpen = false">Saved ({{ savedCount }})</Link>
                    <Link :href="route('profile.edit')" class="col-span-2 rounded-xl border border-slate-200 px-3 py-2.5 text-center text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" @click="isMobileMenuOpen = false">Profile</Link>
                </div>

                <button
                    type="button"
                    class="mt-2 w-full rounded-xl bg-rose-600 px-3 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-rose-700"
                    @click="signOut"
                >
                    Sign out
                </button>
            </div>
        </div>
        </div>
    </nav>
</template>

<script setup>
import ProfileDropdown from '@/Components/User/ProfileDropdown.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    brandName: {
        type: String,
        default: 'Marketplace',
    },
    brandUrl: {
        type: String,
        default: '#',
    },
    logoSrc: {
        type: String,
        default: '',
    },
    navItems: {
        type: Array,
        default: () => [
            { label: 'Home', href: '#' },
            { label: 'Best Sellers', href: '#' },
            { label: 'Deals', href: '#' },
        ],
    },
    savedCount: {
        type: Number,
        default: 0,
    },
    unreadMessagesCount: {
        type: Number,
        default: 0,
    },
});

const isMobileMenuOpen = ref(false);
const isDark = ref(false);
const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const unreadBadgeLabel = computed(() => (props.unreadMessagesCount > 99 ? '99+' : String(props.unreadMessagesCount)));

const signOut = () => {
    isMobileMenuOpen.value = false;
    router.post(route('logout'));
};

const applyTheme = (dark) => {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('theme', dark ? 'dark' : 'light');
};

const toggleDarkMode = () => {
    applyTheme(!isDark.value);
};

onMounted(() => {
    const saved = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(saved ? saved === 'dark' : prefersDark);
});
</script>

