<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import ProductInfo from '@/Components/Product/ProductInfo.vue';
import SellerCard from '@/Components/Product/SellerCard.vue';
import ChatSellerButton from '@/Components/Product/ChatSellerButton.vue';
import { computed, ref, watch } from 'vue';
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
const seller = ref(normalizeSeller(props.seller));
const page = usePage();
const isSavePending = ref(false);
const isFollowPending = ref(false);
const queuedSaveTarget = ref(null);
const committedSaveState = ref(Boolean(product.value.isSaved));

const backLink = computed(() => {
	const currentUrl = String(page.url || '');
	const queryString = currentUrl.includes('?') ? currentUrl.split('?')[1] : '';
	const params = new URLSearchParams(queryString);

	if (params.get('from') === 'seller') {
		const sellerId = Number(params.get('seller') || 0);

		if (sellerId > 0) {
			const sellerQuery = new URLSearchParams();
			const sellerSearch = String(params.get('seller_q') || '').trim();
			const sellerStatus = String(params.get('seller_status') || '').trim();

			if (sellerSearch !== '') {
				sellerQuery.set('q', sellerSearch);
			}

			if (sellerStatus !== '') {
				sellerQuery.set('status', sellerStatus);
			}

			const base = route('sellers.show', sellerId);
			const query = sellerQuery.toString();

			return {
				href: query ? `${base}?${query}` : base,
				label: 'Back to seller',
			};
		}
	}

	return {
		href: route('marketplace.index'),
		label: 'Back',
	};
});

watch(() => props.product, (nextProduct) => {
	product.value = normalizeProduct(nextProduct);

	if (!isSavePending.value) {
		committedSaveState.value = Boolean(product.value.isSaved);
		queuedSaveTarget.value = null;
	}
}, { deep: true });

watch(() => props.seller, (nextSeller) => {
	seller.value = normalizeSeller(nextSeller);
}, { deep: true });

const onFollow = async () => {
	if (isFollowPending.value || seller.value.isOwnProfile || !seller.value.canFollow) {
		return;
	}

	isFollowPending.value = true;

	try {
		if (seller.value.isFollowing) {
			const { data } = await window.axios.delete(route('sellers.unfollow', seller.value.id));
			seller.value.isFollowing = Boolean(data?.isFollowing || false);
			seller.value.followersCount = Number(data?.followersCount || 0);
		} else {
			const { data } = await window.axios.post(route('sellers.follow', seller.value.id));
			seller.value.isFollowing = Boolean(data?.isFollowing || false);
			seller.value.followersCount = Number(data?.followersCount || 0);
		}
	} catch {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Unable to update follow status right now.',
				timeout: 3200,
			},
		}));
	} finally {
		isFollowPending.value = false;
	}
};

const onMessage = () => {
	router.post(route('chat.conversations.store'), {
		product_id: product.value.id,
	}, {
		preserveScroll: true,
	});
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
			<div class="grid gap-4 lg:grid-cols-[1fr_320px]">
				<ProductInfo :product="product">
					<template #actions>
						<div class="flex flex-wrap items-center justify-end gap-2">
							<Link
								:href="backLink.href"
								:aria-label="backLink.label"
								:title="backLink.label"
								class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200/70 bg-white/90 px-3.5 text-sm font-medium text-slate-700 shadow-md backdrop-blur transition hover:-translate-y-0.5 hover:bg-white hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-slate-100"
							>
								<svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
									<path d="M12.5 4.16666L6.66667 10L12.5 15.8333" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
								</svg>
								<span>Back</span>
							</Link>

							<button
								v-if="!props.canEdit"
								type="button"
								class="inline-flex h-11 items-center rounded-xl border border-emerald-200/70 bg-white/90 px-3.5 text-sm font-medium shadow-md backdrop-blur transition"
								:class="product.isSaved
									? 'border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700'
									: 'text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800 dark:border-emerald-700 dark:bg-slate-900/90 dark:text-emerald-300 dark:hover:bg-emerald-900/20'"
								@click="toggleSaved"
							>
								{{ product.isSaved ? 'Saved' : 'Save' }}
							</button>
							<template v-if="props.canEdit">
								<Link :href="route('products.edit', product.id)" class="inline-flex h-11 items-center rounded-xl border border-emerald-200/70 bg-white/90 px-3.5 text-sm font-medium text-emerald-700 shadow-md backdrop-blur transition hover:bg-emerald-50 hover:text-emerald-800 dark:border-emerald-700 dark:bg-slate-900/90 dark:text-emerald-300 dark:hover:bg-emerald-900/20">Edit</Link>
								<button type="button" class="inline-flex h-11 items-center rounded-xl bg-rose-600 px-3.5 text-sm font-medium text-white shadow-md transition hover:bg-rose-700" @click="onDelete">Delete</button>
							</template>
						</div>
					</template>
				</ProductInfo>

				<div class="space-y-4">
					<SellerCard :seller="seller" :follow-pending="isFollowPending" :show-actions="!props.canEdit" @follow="onFollow" @message="onMessage" />
					<div v-if="props.canEdit" class="glass-panel rounded-xl p-4 text-sm text-slate-600 dark:text-slate-300">
						This is your own listing. Buyer actions are hidden for a cleaner management view.
					</div>
					<ChatSellerButton v-else label="Start chat with seller" @chat="onMessage" />
				</div>
			</div>
		</section>
	</AuthenticatedLayout>
</template>
