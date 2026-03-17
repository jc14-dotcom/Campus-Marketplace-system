<template>
    <article class="group animate-rise w-full rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
        <Link :href="product.url || '#'" class="block overflow-hidden rounded-xl">
            <img class="mb-4 w-full h-48 object-cover transition-transform duration-500 group-hover:scale-105" :src="product.image" :alt="product.name">
        </Link>

        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-600 dark:text-slate-300">{{ product.category || 'General' }}</span>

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
                <button
                    type="button"
                    class="inline-flex items-center text-white bg-emerald-600 hover:bg-emerald-700 focus:ring-4 focus:ring-emerald-300 font-medium rounded-xl text-sm px-3.5 py-2.5 focus:outline-none transition-colors"
                    @click="$emit('add-to-cart', product)"
                >
                    <svg class="w-4 h-4 me-1.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 4h1.5L9 16m0 0h8m-8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8.5-3h9.25L19 7H7.312"/></svg>
                    {{ addToCartLabel }}
                </button>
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
        default: 'USD',
    },
    locale: {
        type: String,
        default: 'en-US',
    },
    addToCartLabel: {
        type: String,
        default: 'Add to cart',
    },
});

defineEmits(['add-to-cart']);

const roundedRating = computed(() => Math.round(Number(props.product.rating || 0)));
const formattedPrice = computed(() => {
    const value = Number(props.product.price || 0);
    return new Intl.NumberFormat(props.locale, {
        style: 'currency',
        currency: props.currency,
        maximumFractionDigits: 0,
    }).format(value);
});
</script>

