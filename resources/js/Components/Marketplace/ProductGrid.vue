<template>
	<div>
		<div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
			<div v-for="item in 4" :key="item" class="h-72 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 animate-pulse" />
		</div>

		<div v-else-if="errorMessage" class="rounded-xl border border-red-200 dark:border-red-700/40 bg-red-50 dark:bg-red-900/20 p-4 text-sm text-red-700 dark:text-red-300">
			{{ errorMessage }}
		</div>

		<div v-else-if="!products.length" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-10 text-center">
			<p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ emptyMessage }}</p>
			<p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Try a different category or search keyword.</p>
		</div>

		<div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
			<ProductCard
				v-for="product in products"
				:key="product.id"
				:product="product"
				:currency="currency"
				:locale="locale"
				:add-to-cart-label="addToCartLabel"
				@add-to-cart="$emit('add-to-cart', $event)"
			/>
		</div>
	</div>
</template>

<script setup>
import ProductCard from '@/Components/Marketplace/ProductCard.vue';

defineProps({
	products: {
		type: Array,
		default: () => [],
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
	loading: {
		type: Boolean,
		default: false,
	},
	emptyMessage: {
		type: String,
		default: 'No products found.',
	},
	errorMessage: {
		type: String,
		default: '',
	},
});

defineEmits(['add-to-cart']);
</script>
