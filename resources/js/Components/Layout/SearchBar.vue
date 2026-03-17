<template>
    <form class="max-w-5xl mx-auto" @submit.prevent="emit('search', { query: localValue, category: localCategory })">
        <div class="glass-panel rounded-2xl p-2 flex flex-col md:flex-row gap-2">
            <select
                v-model="localCategory"
                class="md:w-48 min-h-11 text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 focus:ring-2 focus:ring-emerald-300 font-medium rounded-xl text-sm px-4 py-3 focus:outline-none"
                @change="emit('update:selectedCategory', localCategory)"
            >
                <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
            </select>

            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <input
                    v-model="localValue"
                    type="search"
                    class="w-full min-h-11 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-11 py-3 text-slate-700 dark:text-slate-200 text-sm focus:ring-2 focus:ring-emerald-300 focus:border-emerald-400"
                    :placeholder="placeholder"
                    @input="emit('update:modelValue', localValue)"
                >
            </div>

            <button type="submit" class="inline-flex min-h-11 items-center justify-center text-white bg-emerald-600 hover:bg-emerald-700 focus:ring-4 focus:ring-emerald-300 font-medium rounded-xl text-sm px-5 py-3 transition-colors w-full md:w-auto">
                <svg class="w-4 h-4 me-1.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/></svg>
                Search
            </button>
        </div>
    </form>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    selectedCategory: {
        type: String,
        default: 'All',
    },
    categories: {
        type: Array,
        default: () => ['All'],
    },
    placeholder: {
        type: String,
        default: 'Search for products',
    },
});

const emit = defineEmits(['update:modelValue', 'update:selectedCategory', 'search']);

const localValue = ref(props.modelValue);
const localCategory = ref(props.selectedCategory);

watch(() => props.modelValue, (nextValue) => {
    localValue.value = nextValue;
});

watch(() => props.selectedCategory, (nextValue) => {
    localCategory.value = nextValue;
});
</script>

