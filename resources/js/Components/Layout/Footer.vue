<template>
    <footer class="mt-10">
        <div class="glass-panel rounded-2xl w-full max-w-screen-xl mx-auto p-6 md:p-8">
            <div class="sm:flex sm:items-center sm:justify-between">
                <a :href="brandUrl" class="flex items-center mb-4 sm:mb-0 space-x-3 rtl:space-x-reverse">
                    <img v-if="logoSrc" :src="logoSrc" class="h-7" :alt="`${brandName} logo`">
                    <span class="self-center whitespace-nowrap text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ brandName }}</span>
                </a>

                <ul class="mb-6 flex flex-wrap items-center gap-y-2 text-sm font-medium text-slate-600 dark:text-slate-300 sm:mb-0">
                    <li v-for="link in links" :key="link.label">
                        <a :href="link.href" class="me-4 hover:text-slate-900 dark:hover:text-slate-100 md:me-6">{{ link.label }}</a>
                    </li>
                </ul>
            </div>

            <hr class="my-6 border-slate-200 sm:mx-auto lg:my-8">
            <span class="block text-sm text-slate-500 dark:text-slate-400 sm:text-center">
                {{ copyrightPrefix }} {{ year }}
                <a :href="brandUrl" class="hover:text-slate-800 dark:hover:text-slate-200">{{ brandName }}</a>.
                {{ copyrightSuffix }}
            </span>
        </div>
    </footer>
</template>

<script setup>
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
    year: {
        type: Number,
        default: () => new Date().getFullYear(),
    },
    links: {
        type: Array,
        default: () => [
            { label: 'About', href: '#' },
            { label: 'Privacy Policy', href: '#' },
            { label: 'Contact', href: '#' },
        ],
    },
    copyrightPrefix: {
        type: String,
        default: '©',
    },
    copyrightSuffix: {
        type: String,
        default: 'All Rights Reserved',
    },
});
</script>

