<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();

const currentPath = computed(() => page.url || '/');

const isActive = (paths = []) => {
    return paths.some((path) => currentPath.value.startsWith(path));
};
</script>

<template>
    <nav class="fixed inset-x-3 bottom-3 z-40 md:hidden" aria-label="Mobile quick navigation">
        <div class="glass-panel rounded-2xl px-2 py-2">
            <ul class="grid grid-cols-5 gap-1">
                <li>
                    <Link
                        :href="route('marketplace.index')"
                        prefetch
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/marketplace']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                    >
                        <span>Home</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('saved-items.index')"
                        prefetch
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/saved-items']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                    >
                        <span>Saved</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('products.mine')"
                        prefetch
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/my-listings']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                    >
                        <span>Listings</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('chat.index')"
                        prefetch
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/chat']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                    >
                        <span>Chat</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('profile.edit')"
                        prefetch
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/profile']) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                    >
                        <span>Profile</span>
                    </Link>
                </li>
            </ul>
        </div>
    </nav>
</template>
