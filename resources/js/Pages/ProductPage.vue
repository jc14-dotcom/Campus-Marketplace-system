<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ProductInfo from '@/Components/Product/ProductInfo.vue';
import SellerCard from '@/Components/Product/SellerCard.vue';
import ChatSellerButton from '@/Components/Product/ChatSellerButton.vue';
import { normalizeProduct, normalizeSeller } from '@/types/contracts';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    seller: {
        type: Object,
        required: true,
    },
	canEdit: {
		type: Boolean,
		default: false,
	},
});

const product = normalizeProduct(props.product);
const seller = normalizeSeller(props.seller);

const onFollow = (payload) => {
	router.post('/chat/messages', {
		conversationId: payload.id,
		text: `You followed ${payload.name}.`,
	}, {
		preserveScroll: true,
	});
};

const onMessage = (payload) => {
	router.visit('/chat');
};

const onDelete = () => {
	if (!window.confirm('Are you sure you want to delete this product?')) {
		return;
	}

	router.delete(route('products.destroy', product.id));
};
</script>

<template>
	<Head :title="product.name" />

	<AuthenticatedLayout>
		<template #header>
			<h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Product Details</h2>
		</template>

		<section class="mx-auto max-w-7xl p-4 md:p-6 space-y-6 animate-rise">
			<div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
				<h1 class="text-2xl font-semibold text-slate-900 dark:text-slate-100">Product Details</h1>
				<div class="flex flex-wrap items-center gap-3">
					<Link :href="route('marketplace.index')" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to marketplace</Link>
					<template v-if="props.canEdit">
						<Link :href="route('products.edit', product.id)" class="text-sm font-medium text-slate-700 hover:text-slate-900 dark:text-slate-300 dark:hover:text-slate-100">Edit</Link>
						<button type="button" class="text-sm font-medium text-rose-600 hover:text-rose-700" @click="onDelete">Delete</button>
					</template>
				</div>
			</div>

			<div class="grid gap-4 lg:grid-cols-[1fr_320px]">
				<ProductInfo :product="product" />

				<div class="space-y-4">
					<SellerCard :seller="seller" @follow="onFollow" @message="onMessage" />
					<ChatSellerButton label="Start chat with seller" @chat="onMessage(seller)" />
				</div>
			</div>
		</section>
	</AuthenticatedLayout>
</template>
