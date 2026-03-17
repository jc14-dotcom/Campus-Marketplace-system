<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ProductInfo from '@/Components/Product/ProductInfo.vue';
import SellerCard from '@/Components/Product/SellerCard.vue';
import ChatSellerButton from '@/Components/Product/ChatSellerButton.vue';
import { ref, watch } from 'vue';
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

const product = ref(normalizeProduct(props.product));
const seller = normalizeSeller(props.seller);
const isSavePending = ref(false);
const queuedSaveTarget = ref(null);
const committedSaveState = ref(Boolean(product.value.isSaved));

watch(() => props.product, (nextProduct) => {
	product.value = normalizeProduct(nextProduct);

	if (!isSavePending.value) {
		committedSaveState.value = Boolean(product.value.isSaved);
		queuedSaveTarget.value = null;
	}
}, { deep: true });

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

	router.delete(route('products.destroy', product.value.id));
};

const dispatchSaveRequest = (target) => {
	const previousCommitted = committedSaveState.value;
	isSavePending.value = true;

	const options = {
		preserveState: true,
		preserveScroll: true,
		only: ['savedCount'],
		onSuccess: () => {
			committedSaveState.value = target;
		},
		onError: () => {
			product.value.isSaved = previousCommitted;
			committedSaveState.value = previousCommitted;
			queuedSaveTarget.value = null;
		},
		onFinish: () => {
			isSavePending.value = false;

			if (queuedSaveTarget.value !== null && queuedSaveTarget.value !== committedSaveState.value) {
				const nextTarget = Boolean(queuedSaveTarget.value);
				queuedSaveTarget.value = null;
				product.value.isSaved = nextTarget;
				dispatchSaveRequest(nextTarget);
				return;
			}

			queuedSaveTarget.value = null;
			product.value.isSaved = committedSaveState.value;
		},
	};

	if (target) {
		router.post(route('saved-items.store', product.value.id), {}, options);
		return;
	}

	router.delete(route('saved-items.destroy', product.value.id), options);
};

const toggleSaved = () => {
	if (props.canEdit) {
		return;
	}

	const nextTarget = !product.value.isSaved;
	product.value.isSaved = nextTarget;

	if (isSavePending.value) {
		queuedSaveTarget.value = nextTarget;
		return;
	}

	dispatchSaveRequest(nextTarget);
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
				<div class="glass-panel inline-flex items-center gap-2 rounded-xl p-1">
					<Link :href="route('marketplace.index')" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-slate-100">Back</Link>
					<button
						v-if="!props.canEdit"
						type="button"
						class="rounded-lg px-3 py-2 text-sm font-medium transition"
						:class="product.isSaved
							? 'bg-emerald-600 text-white hover:bg-emerald-700'
							: 'text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800 dark:text-emerald-300 dark:hover:bg-emerald-900/20'"
						@click="toggleSaved"
					>
						{{ product.isSaved ? 'Saved' : 'Save' }}
					</button>
					<template v-if="props.canEdit">
						<Link :href="route('products.edit', product.id)" class="rounded-lg px-3 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 hover:text-emerald-800 dark:text-emerald-300 dark:hover:bg-emerald-900/20">Edit</Link>
						<button type="button" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-rose-700" @click="onDelete">Delete</button>
					</template>
				</div>
			</div>

			<div class="grid gap-4 lg:grid-cols-[1fr_320px]">
				<ProductInfo :product="product" />

				<div class="space-y-4">
					<SellerCard :seller="seller" :show-actions="!props.canEdit" @follow="onFollow" @message="onMessage" />
					<div v-if="props.canEdit" class="glass-panel rounded-xl p-4 text-sm text-slate-600 dark:text-slate-300">
						This is your own listing. Buyer actions are hidden for a cleaner management view.
					</div>
					<ChatSellerButton v-else label="Start chat with seller" @chat="onMessage(seller)" />
				</div>
			</div>
		</section>
	</AuthenticatedLayout>
</template>
