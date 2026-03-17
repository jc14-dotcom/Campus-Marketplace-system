<template>
    <section class="glass-panel rounded-2xl p-5 md:p-8">
        <div class="grid gap-6 md:grid-cols-[1.2fr_1fr] md:items-start">
            <img class="rounded-2xl w-full h-72 md:h-[28rem] object-cover" :src="product.image" :alt="product.name">
            <div>
                <span class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-900/40 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                    Featured Product
                </span>
                <h1 class="mt-4 text-2xl md:text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">{{ product.name }}</h1>
                <p class="mt-3 text-slate-600 dark:text-slate-300 leading-relaxed">{{ product.description }}</p>
                <div class="mt-6 text-3xl font-bold text-slate-900 dark:text-slate-100">{{ formattedPrice }}</div>
            </div>
        </div>
    </section>
</template>

<script setup>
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
});

const formattedPrice = computed(() => {
    return new Intl.NumberFormat(props.locale, {
        style: 'currency',
        currency: props.currency,
        maximumFractionDigits: 0,
    }).format(Number(props.product.price || 0));
});
</script>

