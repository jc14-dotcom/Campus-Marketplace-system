<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import ProductInfo from '@/Components/Product/ProductInfo.vue';
import SellerCard from '@/Components/Product/SellerCard.vue';
import ChatSellerButton from '@/Components/Product/ChatSellerButton.vue';
import BoostListingModal from '@/Components/Product/BoostListingModal.vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { decorateWithDemoBoost, getDemoBoostMap, saveDemoBoost } from '@/composables/useDemoBoosting';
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
const isMarkSoldPending = ref(false);
const isBoostPending = ref(false);
const isBoostModalOpen = ref(false);
const isDeleteModalOpen = ref(false);
const isDeletePending = ref(false);
const queuedSaveTarget = ref(null);
const committedSaveState = ref(Boolean(product.value.isSaved));
const boostMap = ref(getDemoBoostMap());

const refreshBoostMap = () => {
	boostMap.value = getDemoBoostMap();
};

onMounted(() => {
	window.addEventListener('app:demo-boost-updated', refreshBoostMap);
	window.addEventListener('storage', refreshBoostMap);
});

onBeforeUnmount(() => {
	window.removeEventListener('app:demo-boost-updated', refreshBoostMap);
	window.removeEventListener('storage', refreshBoostMap);
});

const boostedProduct = computed(() => decorateWithDemoBoost(product.value, boostMap.value));

const backLink = computed(() => {
	const currentUrl = String(page.url || '');
	const queryString = currentUrl.includes('?') ? currentUrl.split('?')[1] : '';
	const params = new URLSearchParams(queryString);

	if (params.get('from') === 'my-listings') {
		const listingsQuery = new URLSearchParams();
		const listingsSearch = String(params.get('listings_q') || '').trim();
		const listingsStatus = String(params.get('listings_status') || '').trim();

		if (listingsSearch !== '') {
			listingsQuery.set('q', listingsSearch);
		}

		if (listingsStatus !== '' && listingsStatus !== 'all') {
			listingsQuery.set('status', listingsStatus);
		}

		const base = route('products.mine');
		const query = listingsQuery.toString();

		return {
			href: query ? `${base}?${query}` : base,
			label: 'Back to listings',
		};
	}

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

const editLink = computed(() => {
	const base = route('products.edit', product.value.id);
	const currentUrl = String(page.url || '');
	const queryString = currentUrl.includes('?') ? currentUrl.split('?')[1] : '';

	return queryString ? `${base}?${queryString}` : base;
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
	isDeleteModalOpen.value = true;
};

const closeDeleteModal = () => {
	if (isDeletePending.value) {
		return;
	}

	isDeleteModalOpen.value = false;
};

const confirmDelete = () => {
	if (isDeletePending.value) {
		return;
	}

	isDeletePending.value = true;

	router.delete(route('products.destroy', product.value.id), {
		onFinish: () => {
			isDeletePending.value = false;
		},
	});
};

const markAsSold = () => {
	if (!props.canEdit || product.value.status === 'sold' || isMarkSoldPending.value) {
		return;
	}

	isMarkSoldPending.value = true;

	router.patch(route('products.mark-sold', product.value.id), {}, {
		preserveScroll: true,
		onSuccess: () => {
			product.value.status = 'sold';
		},
		onFinish: () => {
			isMarkSoldPending.value = false;
		},
	});
};

const openBoostModal = () => {
	if (!props.canEdit || isBoostPending.value) {
		return;
	}

	isBoostModalOpen.value = true;
};

const closeBoostModal = () => {
	if (isBoostPending.value) {
		return;
	}

	isBoostModalOpen.value = false;
};

const confirmBoostListing = ({ plan, paymentMethod }) => {
	if (!props.canEdit || isBoostPending.value) {
		return;
	}

	const selectedPlan = plan || { days: 3, price: 20 };
	const selectedMethod = String(paymentMethod || 'GCash');

	isBoostPending.value = true;

	setTimeout(() => {
		saveDemoBoost({
			productId: product.value.id,
			days: selectedPlan.days,
			price: selectedPlan.price,
			paymentMethod: selectedMethod,
		});
		refreshBoostMap();

		isBoostPending.value = false;
		isBoostModalOpen.value = false;

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'success',
				message: `Boost activated: "${product.value.name}" for ${selectedPlan.days} days (PHP ${selectedPlan.price}) via ${selectedMethod}. Presentation only.`,
				timeout: 4500,
			},
		}));
	}, 900);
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

	<AuthenticatedLayout :show-page-header="false">

		<section class="p-4 md:p-6 space-y-6 animate-rise">
			<div class="grid gap-4 lg:grid-cols-[1fr_320px]">
				<ProductInfo :product="product">
					<template v-if="props.canEdit" #topActions>
						<Link
							:href="backLink.href"
							:aria-label="backLink.label"
							:title="backLink.label"
							class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200/70 bg-white/90 text-slate-600 shadow-md backdrop-blur transition hover:bg-white hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100"
						>
							<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
								<path d="M6 6 18 18M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
							</svg>
						</Link>
					</template>

					<template #actions>
						<div v-if="props.canEdit" class="w-full space-y-2">
							<div class="grid grid-cols-3 gap-2">
								<Link :href="editLink" class="inline-flex h-10 w-full items-center justify-center rounded-xl border border-emerald-200/70 bg-white/90 px-3.5 text-sm font-medium text-emerald-700 shadow-md backdrop-blur transition hover:bg-emerald-50 hover:text-emerald-800 dark:border-emerald-700 dark:bg-slate-900/90 dark:text-emerald-300 dark:hover:bg-emerald-900/20 sm:h-11">Edit</Link>

							<button
								type="button"
								class="inline-flex h-10 w-full items-center justify-center rounded-xl px-3.5 text-sm font-semibold shadow-md transition sm:h-11"
								:class="product.status === 'sold'
									? 'cursor-not-allowed bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
									: 'bg-amber-500 text-white hover:bg-amber-600'"
								:disabled="product.status === 'sold' || isMarkSoldPending"
								@click="markAsSold"
							>
								{{ isMarkSoldPending ? 'Updating...' : (product.status === 'sold' ? 'Sold' : 'Mark as Sold') }}
							</button>

							<button
								type="button"
								class="inline-flex h-10 w-full items-center justify-center rounded-xl bg-indigo-600 px-3.5 text-sm font-semibold text-white shadow-md transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60 sm:h-11"
								:disabled="isBoostPending"
								@click="openBoostModal"
							>
								{{ isBoostPending ? 'Processing...' : 'Boost Listing' }}
							</button>
							</div>

							<button type="button" class="inline-flex h-10 w-full items-center justify-center rounded-xl bg-rose-600 px-3.5 text-sm font-semibold text-white shadow-md transition hover:bg-rose-700 sm:h-11" @click="onDelete">Delete</button>
						</div>

						<div v-else class="grid w-full max-w-[26rem] grid-cols-2 gap-2">
							<Link
								:href="backLink.href"
								:aria-label="backLink.label"
								:title="backLink.label"
								class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200/70 bg-white/90 px-3.5 text-sm font-medium text-slate-700 shadow-md backdrop-blur transition hover:-translate-y-0.5 hover:bg-white hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-slate-100"
							>
								<svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
									<path d="M12.5 4.16666L6.66667 10L12.5 15.8333" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
								</svg>
								<span>Back</span>
							</Link>

							<button
								type="button"
								class="inline-flex h-11 w-full items-center justify-center rounded-xl border border-emerald-200/70 bg-white/90 px-3.5 text-sm font-medium shadow-md backdrop-blur transition"
								:class="product.isSaved
									? 'border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700'
									: 'text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800 dark:border-emerald-700 dark:bg-slate-900/90 dark:text-emerald-300 dark:hover:bg-emerald-900/20'"
								@click="toggleSaved"
							>
								{{ product.isSaved ? 'Saved' : 'Save' }}
							</button>
						</div>
					</template>
				</ProductInfo>

				<div class="space-y-4">
					<SellerCard :seller="seller" :follow-pending="isFollowPending" :show-actions="!props.canEdit" @follow="onFollow" @message="onMessage" />
					<div v-if="props.canEdit" class="glass-panel rounded-xl p-4 text-sm text-slate-600 dark:text-slate-300">
						This is your own listing. Buyer actions are hidden for a cleaner management view.
						<p v-if="boostedProduct.isBoosted" class="mt-2 font-medium text-indigo-700 dark:text-indigo-300">
							{{ boostedProduct.boostBadgeText }}
						</p>
					</div>
					<ChatSellerButton v-else label="Start chat with seller" @chat="onMessage" />
				</div>
			</div>

			<BoostListingModal
				:show="isBoostModalOpen"
				:submitting="isBoostPending"
				:product-name="product.name"
				@close="closeBoostModal"
				@confirm="confirmBoostListing"
			/>

			<UiModal
				:show="isDeleteModalOpen"
				title="Delete product"
				size="small"
				:closeable="!isDeletePending"
				:show-close-button="!isDeletePending"
				@close="closeDeleteModal"
			>
				<template #icon>
					<div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-rose-500/70 bg-rose-500/10">
						<svg class="h-6 w-6 text-rose-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M9 3h6m-9 4h12m-1 0-.7 11.1A2 2 0 0 1 14.3 20H9.7a2 2 0 0 1-1.99-1.9L7 7m3 4v5m4-5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>
				</template>

				<p>Delete <span class="font-semibold text-slate-100">{{ product.name }}</span>? This action cannot be undone.</p>

				<template #footer>
					<SecondaryButton :disabled="isDeletePending" @click="closeDeleteModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
						:disabled="isDeletePending"
						@click="confirmDelete"
					>
						{{ isDeletePending ? 'Deleting...' : 'Delete product' }}
					</button>
				</template>
			</UiModal>
		</section>
	</AuthenticatedLayout>
</template>
