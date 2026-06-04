<template>
    <article class="group brand-interactive-shadow animate-rise w-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition-all duration-300 hover:-translate-y-1 dark:border-slate-700 dark:bg-slate-900">
        <div class="relative">
            <button
                type="button"
                class="absolute right-3 top-3 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/95 text-slate-700 shadow ring-1 ring-slate-200 transition hover:bg-white dark:bg-slate-900/95 dark:text-slate-200 dark:ring-slate-700"
                @click.stop.prevent="$emit('toggle-save', product)"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        :fill="product.isSaved ? 'currentColor' : 'none'"
                        d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5A4.5 4.5 0 0 1 6.5 4C8.24 4 9.91 4.81 11 6.09 12.09 4.81 13.76 4 15.5 4A4.5 4.5 0 0 1 20 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35Z"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </button>

            <Link :href="product.url || '#'" class="block overflow-hidden rounded-xl">
                <img class="mb-4 w-full h-48 object-cover transition-transform duration-500 group-hover:scale-105" :src="product.image" :alt="product.name" loading="lazy" decoding="async">
            </Link>
        </div>

        <div class="space-y-2">
            <div class="flex min-h-[1.75rem] flex-wrap items-center gap-2">
                <span v-if="product.isBoosted" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">{{ product.boostBadgeText || 'Sponsored' }}</span>
                <span v-if="displayCondition" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ displayCondition }}</span>
                <span v-if="displayStatus" class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">{{ displayStatus }}</span>
            </div>

            <Link :href="product.url || '#'">
                <h3 class="text-lg text-slate-900 dark:text-slate-100 font-semibold leading-snug tracking-tight line-clamp-2 min-h-[2.9rem]">{{ product.name }}</h3>
            </Link>

            <p class="min-h-[2.5rem] text-sm leading-relaxed text-slate-600 dark:text-slate-300 line-clamp-2">
                {{ descriptionPreview }}
            </p>

            <div class="flex items-end justify-between gap-3 pt-1">
                <div>
                    <p class="text-2xl font-extrabold text-slate-900 dark:text-slate-100">{{ formattedPrice }}</p>
                </div>
                <span class="inline-flex items-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ postedText }}</span>
            </div>

            <div class="flex items-center justify-between gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                <Link
                    :href="product?.seller?.profileUrl || '#'"
                    class="truncate text-sm font-semibold text-slate-700 transition hover:text-emerald-700 dark:text-slate-200 dark:hover:text-emerald-300"
                >
                    {{ product?.seller?.name || 'Seller' }}
                </Link>

                <StarRating
                    :rating="Number(product?.seller?.averageRating || 0)"
                    :count="Number(product?.seller?.reviewsCount || 0)"
                    size="xs"
                />
            </div>
        </div>
    </article>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import StarRating from '@/Components/Shared/StarRating.vue';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    currency: {
        type: String,
        default: 'PHP',
    },
    locale: {
        type: String,
        default: 'en-US',
    },
});

defineEmits(['toggle-save']);

const sanitizeValue = (value) => String(value || '').trim();

const normalizeMetaText = (value) => {
    const text = sanitizeValue(value);
    const normalized = text.toLowerCase();

    if (!text || ['others', 'other', 'general', 'all', 'n/a'].includes(normalized)) {
        return '';
    }

    return text;
};

const displayCondition = computed(() => normalizeMetaText(props.product.condition));
const displayStatus = computed(() => normalizeMetaText(props.product.status));

const descriptionPreview = computed(() => {
    const text = sanitizeValue(props.product.description);
    if (text !== '') {
        return text;
    }

    return 'Pre-loved item posted by a campus seller.';
});

const postedText = computed(() => {
    const raw = sanitizeValue(props.product.createdAt);
    if (!raw) {
        return 'Recently posted';
    }

    const postedAt = new Date(raw);
    if (Number.isNaN(postedAt.getTime())) {
        return 'Recently posted';
    }

    const diffMs = Date.now() - postedAt.getTime();
    const diffMinutes = Math.max(1, Math.floor(diffMs / 60000));

    if (diffMinutes < 60) {
        return `Posted ${diffMinutes} min ago`;
    }

    const diffHours = Math.floor(diffMinutes / 60);
    if (diffHours < 24) {
        return `Posted ${diffHours} hr${diffHours > 1 ? 's' : ''} ago`;
    }

    const diffDays = Math.floor(diffHours / 24);
    return `Posted ${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
});

const formattedPrice = computed(() => {
    const value = Number(props.product.price || 0);
    const currency = String(props.product.currency || props.currency || 'PHP').toUpperCase();
    return new Intl.NumberFormat(props.locale, {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(value);
});
</script>

