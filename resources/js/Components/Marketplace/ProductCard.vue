<template>
    <article class="group animate-rise w-full rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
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

        <div>
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-600 dark:text-slate-300">{{ product.category || 'General' }}</span>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">{{ String(product.currency || currency || 'PHP').toUpperCase() }}</span>
                </div>

                <div class="flex items-center space-x-1 rtl:space-x-reverse">
                    <svg
                        v-for="star in 5"
                        :key="star"
                        class="w-4 h-4"
                        :class="star <= roundedRating ? 'text-fg-yellow' : 'text-neutral-tertiary'"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                    >
                        <path d="M13.849 4.22c-.684-1.626-3.014-1.626-3.698 0L8.397 8.387l-4.552.361c-1.775.14-2.495 2.331-1.142 3.477l3.468 2.937-1.06 4.392c-.413 1.713 1.472 3.067 2.992 2.149L12 19.35l3.897 2.354c1.52.918 3.405-.436 2.992-2.15l-1.06-4.39 3.468-2.938c1.353-1.146.633-3.336-1.142-3.477l-4.552-.36-1.754-4.17Z" />
                    </svg>
                </div>
            </div>

            <Link :href="product.url || '#'">
                <h3 class="text-lg text-slate-900 dark:text-slate-100 font-semibold tracking-tight line-clamp-2 min-h-[3.5rem]">{{ product.name }}</h3>
            </Link>

            <div class="flex items-center justify-between mt-6 gap-3">
                <div>
                    <p class="text-2xl font-extrabold text-slate-900 dark:text-slate-100">{{ formattedPrice }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ product.rating.toFixed(1) }} rating</p>
                </div>
                <span class="inline-flex items-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Tap heart to save</span>
            </div>
        </div>
    </article>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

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

const roundedRating = computed(() => Math.round(Number(props.product.rating || 0)));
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

