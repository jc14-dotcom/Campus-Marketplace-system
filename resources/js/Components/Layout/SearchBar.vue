<template>
    <form class="max-w-5xl mx-auto" @submit.prevent="emitSearch()">
        <div class="glass-panel brand-interactive-shadow rounded-2xl p-2 flex flex-col md:flex-row gap-2">
            <select
                v-model="localCategory"
                class="focus-ring-brand md:w-48 min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                @change="emit('update:selectedCategory', localCategory)"
            >
                <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
            </select>

            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <input
                    v-model="localValue"
                    type="search"
                    class="focus-ring-brand w-full min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-11 py-3 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    :placeholder="placeholder"
                    @input="handleInput"
                    @search="handleNativeSearch"
                >
            </div>

            <button type="submit" class="brand-primary-btn brand-interactive-shadow focus-ring-brand min-h-11 w-full md:w-auto">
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

const emitSearch = () => {
    emit('search', {
        query: localValue.value,
        category: localCategory.value,
    });
};

const handleInput = () => {
    emit('update:modelValue', localValue.value);

    if (String(localValue.value || '').trim() === '') {
        emitSearch();
    }
};

const handleNativeSearch = () => {
    emit('update:modelValue', localValue.value);
    emitSearch();
};

watch(() => props.modelValue, (nextValue) => {
    localValue.value = nextValue;
});

watch(() => props.selectedCategory, (nextValue) => {
    localCategory.value = nextValue;
});
</script>

