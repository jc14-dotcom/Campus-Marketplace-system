<script setup>
import Navbar from '@/Components/Layout/Navbar.vue';
import MobileBottomNav from '@/Components/Layout/MobileBottomNav.vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();

const navItems = computed(() => [
    {
        label: 'Home',
        href: route('marketplace.index'),
        only: ['products', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    },
    { label: 'Saved', href: route('saved-items.index') },
    { label: 'My Listings', href: route('products.mine') },
    {
        label: 'Best Sellers',
        href: route('marketplace.index'),
        data: { sort: 'best' },
        only: ['products', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    },
    {
        label: 'Deals',
        href: route('marketplace.index'),
        data: { sort: 'deals' },
        only: ['products', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    },
    { label: 'Sell', href: route('products.create') },
]);

const savedCount = computed(() => Number(page.props.savedCount ?? 0));

const isPageLoading = ref(false);
let loadingTimer = null;

const isPartialReloadVisit = (event) => {
    const onlyProps = event?.detail?.visit?.only;
    return Array.isArray(onlyProps) && onlyProps.length > 0;
};

const beginLoading = (event) => {
    if (isPartialReloadVisit(event)) {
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

const removeStart = router.on('start', beginLoading);
const removeFinish = router.on('finish', endLoading);
const removeError = router.on('error', endLoading);
const removeInvalid = router.on('invalid', endLoading);

onBeforeUnmount(() => {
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
            <Navbar :nav-items="navItems" :saved-count="savedCount" />

            <!-- Page Heading -->
            <header
                class="bg-white dark:bg-slate-900 shadow"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="pb-24 md:pb-0">
                <div v-if="isPageLoading" class="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
                    <div class="animate-pulse rounded-2xl bg-slate-200/80 p-6 dark:bg-slate-800/80">
                        <div class="h-6 w-48 rounded bg-slate-300 dark:bg-slate-700" />
                        <div class="mt-4 h-4 w-full rounded bg-slate-300 dark:bg-slate-700" />
                        <div class="mt-2 h-4 w-5/6 rounded bg-slate-300 dark:bg-slate-700" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="item in 6" :key="item" class="animate-pulse rounded-2xl bg-slate-200/80 p-4 dark:bg-slate-800/80">
                            <div class="h-40 w-full rounded-xl bg-slate-300 dark:bg-slate-700" />
                            <div class="mt-4 h-4 w-3/4 rounded bg-slate-300 dark:bg-slate-700" />
                            <div class="mt-2 h-4 w-1/2 rounded bg-slate-300 dark:bg-slate-700" />
                            <div class="mt-4 h-9 w-24 rounded-lg bg-slate-300 dark:bg-slate-700" />
                        </div>
                    </div>
                </div>

                <slot v-else />
            </main>

            <MobileBottomNav />
        </div>
    </div>
</template>
