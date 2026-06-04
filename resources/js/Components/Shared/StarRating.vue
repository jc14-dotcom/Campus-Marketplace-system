<template>
    <div class="inline-flex items-center gap-1.5" :class="sizeClass">
        <div class="inline-flex items-center" aria-hidden="true">
            <span
                v-for="index in 5"
                :key="index"
                class="leading-none"
                :class="index <= filledStars ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600'"
            >
                ★
            </span>
        </div>
        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ ratingLabel }}</span>
        <span class="text-slate-500 dark:text-slate-400">({{ countLabel }})</span>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    rating: {
        type: Number,
        default: 0,
    },
    count: {
        type: Number,
        default: 0,
    },
    size: {
        type: String,
        default: 'sm',
    },
});

const normalizedRating = computed(() => {
    const value = Number(props.rating || 0);

    if (!Number.isFinite(value) || value < 0) {
        return 0;
    }

    return Math.min(5, value);
});

const filledStars = computed(() => Math.round(normalizedRating.value));
const ratingLabel = computed(() => normalizedRating.value.toFixed(1));
const countLabel = computed(() => Math.max(0, Number(props.count || 0)));

const sizeClass = computed(() => {
    const sizeMap = {
        xs: 'text-[11px]',
        sm: 'text-xs',
        md: 'text-sm',
    };

    return sizeMap[String(props.size || 'sm')] || sizeMap.sm;
});
</script>
