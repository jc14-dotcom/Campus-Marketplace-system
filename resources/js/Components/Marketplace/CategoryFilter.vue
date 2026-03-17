<template>
	<div class="flex items-center gap-2 py-1 overflow-x-auto no-scrollbar">
		<button
			v-for="category in categories"
			:key="category"
			type="button"
			class="rounded-full text-sm font-medium px-4 py-2.5 text-center border whitespace-nowrap transition-all"
			:class="selectedCategory === category
				? 'text-white border-emerald-600 bg-emerald-600 shadow-sm'
				: 'text-slate-600 dark:text-slate-300 border-slate-300 dark:border-slate-600 hover:border-slate-400 dark:hover:border-slate-500 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700'"
			@click="selectCategory(category)"
		>
			{{ category }}
		</button>
	</div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
	categories: {
		type: Array,
		default: () => ['All'],
	},
	modelValue: {
		type: String,
		default: 'All',
	},
});

const emit = defineEmits(['update:modelValue', 'change']);

const selectedCategory = computed(() => props.modelValue);

const selectCategory = (category) => {
	emit('update:modelValue', category);
	emit('change', category);
};
</script>
