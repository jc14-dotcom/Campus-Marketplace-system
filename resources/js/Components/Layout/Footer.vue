<template>
    <footer class="mt-10">
        <div class="glass-panel rounded-2xl w-full max-w-[92rem] mx-auto p-6 md:p-8">
            <div class="grid gap-8 lg:grid-cols-[1.5fr_repeat(3,minmax(0,1fr))]">
                <div class="space-y-4">
                    <component :is="resolveLinkComponent(brandUrl)" :href="brandUrl" class="inline-flex items-center space-x-3 rtl:space-x-reverse">
                        <img v-if="logoSrc" :src="logoSrc" class="h-7" :alt="`${brandName} logo`">
                        <span class="self-center whitespace-nowrap text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ brandName }}</span>
                    </component>

                    <p class="max-w-sm text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ description }}</p>

                    <component
                        :is="resolveLinkComponent(primaryCta.href)"
                        :href="primaryCta.href"
                        class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700"
                    >
                        {{ primaryCta.label }}
                    </component>
                </div>

                <div v-for="section in resolvedSections" :key="section.title" class="space-y-3">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-800 dark:text-slate-100">{{ section.title }}</h3>
                    <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-300">
                        <li v-for="link in section.links || []" :key="`${section.title}-${link.label}`">
                            <component :is="resolveLinkComponent(link.href)" :href="link.href" class="transition hover:text-slate-900 dark:hover:text-slate-100">{{ link.label }}</component>
                        </li>
                    </ul>
                </div>
            </div>

            <hr class="my-6 border-slate-200 sm:mx-auto lg:my-8">
            <div class="flex flex-col gap-2 text-sm text-slate-500 dark:text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <span>
                    {{ copyrightPrefix }} {{ year }}
                    <component :is="resolveLinkComponent(brandUrl)" :href="brandUrl" class="hover:text-slate-800 dark:hover:text-slate-200">{{ brandName }}</component>.
                    {{ copyrightSuffix }}
                </span>
                <span class="text-xs uppercase tracking-wide">Campus marketplace experience</span>
            </div>
        </div>
    </footer>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    brandName: {
        type: String,
        default: 'Marketplace',
    },
    brandUrl: {
        type: String,
        default: () => (typeof route === 'function' ? route('marketplace.index') : '/marketplace'),
    },
    logoSrc: {
        type: String,
        default: '',
    },
    description: {
        type: String,
        default: 'Buy and sell with confidence. Discover curated listings, connect with verified sellers, and manage deals in one place.',
    },
    year: {
        type: Number,
        default: () => new Date().getFullYear(),
    },
    primaryCta: {
        type: Object,
        default: () => ({
            label: 'Start Selling',
            href: typeof route === 'function' ? route('products.create') : '/products/create',
        }),
    },
    sections: {
        type: Array,
        default: () => [
            {
                title: 'Explore',
                links: [
                    {
                        label: 'Marketplace',
                        href: typeof route === 'function' ? route('marketplace.index') : '/marketplace',
                    },
                    {
                        label: 'Sellers',
                        href: typeof route === 'function' ? route('sellers.index') : '/sellers',
                    },
                    {
                        label: 'Saved Items',
                        href: typeof route === 'function' ? route('saved-items.index') : '/saved-items',
                    },
                ],
            },
            {
                title: 'Sell & Manage',
                links: [
                    {
                        label: 'My Listings',
                        href: typeof route === 'function' ? route('products.mine') : '/my-listings',
                    },
                    {
                        label: 'Create Listing',
                        href: typeof route === 'function' ? route('products.create') : '/products/create',
                    },
                ],
            },
            {
                title: 'Account',
                links: [
                    {
                        label: 'Chat',
                        href: typeof route === 'function' ? route('chat.index') : '/chat',
                    },
                    {
                        label: 'Profile',
                        href: typeof route === 'function' ? route('profile.edit') : '/profile',
                    },
                    {
                        label: 'Blocked Users',
                        href: typeof route === 'function' ? route('blocked-users.index') : '/blocked-users',
                    },
                ],
            },
        ],
    },
    links: {
        type: Array,
        default: () => [],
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

const resolvedSections = computed(() => {
    if (Array.isArray(props.sections) && props.sections.length > 0) {
        return props.sections;
    }

    if (Array.isArray(props.links) && props.links.length > 0) {
        return [
            {
                title: 'Explore',
                links: props.links,
            },
        ];
    }

    return [];
});

const isExternalUrl = (href) => /^(https?:|mailto:|tel:)/i.test(String(href || ''));

const resolveLinkComponent = (href) => (isExternalUrl(href) ? 'a' : Link);
</script>

