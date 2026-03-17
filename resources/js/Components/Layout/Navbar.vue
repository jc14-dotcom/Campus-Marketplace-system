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
                            <Link :href="item.href" class="inline-flex rounded-full px-3 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition-colors">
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

                    <button
                        type="button"
                        class="hidden sm:inline-flex items-center rounded-xl justify-center px-3 py-2.5 hover:bg-slate-100 text-sm font-medium leading-none text-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="$emit('cart-click')"
                    >
                        <span class="sr-only">Cart</span>
                        <svg class="w-5 h-5 lg:me-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 4h1.5L9 16m0 0h8m-8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8.5-3h9.25L19 7H7.312"/>
                        </svg>
                        <span class="hidden sm:flex">My Cart</span>
                        <span class="ms-2 rounded-full bg-emerald-500 px-2 py-0.5 text-xs font-semibold text-white">{{ cartCount }}</span>
                    </button>

                    <div class="hidden md:block">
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
                <ul class="space-y-1">
                    <li v-for="item in navItems" :key="`mobile-${item.label}`">
                        <Link :href="item.href" class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">{{ item.label }}</Link>
                    </li>
                </ul>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" class="rounded-xl bg-emerald-600 px-3 py-2.5 text-sm font-semibold text-white" @click="$emit('cart-click')">Cart ({{ cartCount }})</button>
                    <Link :href="route('profile.edit')" class="rounded-xl border border-slate-200 px-3 py-2.5 text-center text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200">Profile</Link>
                </div>
            </div>
        </div>
        </div>
    </nav>
</template>

<script setup>
import ProfileDropdown from '@/Components/User/ProfileDropdown.vue';
import { Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

defineProps({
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
    cartCount: {
        type: Number,
        default: 0,
    },
});

defineEmits(['cart-click']);

const isMobileMenuOpen = ref(false);
const isDark = ref(false);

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

