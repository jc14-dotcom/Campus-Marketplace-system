<template>
	<div class="flex items-center gap-2 py-1 overflow-x-auto no-scrollbar">
		<button
			v-for="category in categories"
			:key="category"
			type="button"
			class="filter-chip brand-interactive-shadow"
			:class="selectedCategory === category
				? 'filter-chip-active'
				: 'filter-chip-idle'"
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
