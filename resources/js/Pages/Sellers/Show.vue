<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import BoostListingModal from '@/Components/Product/BoostListingModal.vue';
import StarRating from '@/Components/Shared/StarRating.vue';
import { normalizeSeller } from '@/types/contracts';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useDebouncedSearchSync } from '@/composables/useDebouncedSearchSync';
import { getDemoBoostMap, hydrateDemoBoostProducts, saveDemoBoost } from '@/composables/useDemoBoosting';

const props = defineProps({
    seller: {
        type: Object,
        required: true,
    },
    products: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ q: '', status: 'available' }),
    },
    statuses: {
        type: Array,
        default: () => ['all', 'available', 'reserved', 'sold'],
    },
});

const seller = ref(normalizeSeller(props.seller));
const selectedStatus = ref(props.filters.status || 'available');
const isFollowPending = ref(false);
const isListLoading = ref(false);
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

watch(() => props.seller, (nextSeller) => {
    seller.value = normalizeSeller(nextSeller);
});

const listingItems = computed(() => hydrateDemoBoostProducts(props.products.data || [], boostMap.value));
const paginationLinks = computed(() => props.products.links || []);

const fetchSellerListings = (nextQuery) => {
    const normalizedQuery = String(nextQuery || '').trim();
    const normalizedStatus = String(selectedStatus.value || 'available');

    isListLoading.value = true;

    router.get(route('sellers.show', seller.value.id), {
        q: normalizedQuery || undefined,
        status: normalizedStatus,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        showProgress: false,
        only: ['products', 'filters'],
        onFinish: () => {
            isListLoading.value = false;
        },
    });
};

const {
    value: query,
    applyNow,
    syncFromServer,
    normalizedValue,
} = useDebouncedSearchSync({
    initialValue: props.filters.q || '',
    delay: 300,
    minimumDelay: 0,
    onApply: (nextQuery) => {
        fetchSellerListings(nextQuery);
    },
});

watch(selectedStatus, (nextStatus) => {
    const normalizedStatus = String(nextStatus || 'available');
    const serverStatus = String(props.filters?.status || 'available');

    if (normalizedStatus === serverStatus && normalizedValue() === String(props.filters?.q || '').trim()) {
        return;
    }

    fetchSellerListings(normalizedValue());
});

const submitFilters = () => {
    applyNow({ force: true });
};

const handleSearchFieldSearch = () => {
    submitFilters();
};

const handleSearchFieldInput = (event) => {
    const nextValue = String(event?.target?.value || '').trim();
    if (nextValue === '') {
        submitFilters();
    }
};

watch(() => props.filters, (nextFilters) => {
    syncFromServer(nextFilters?.q || '');
    selectedStatus.value = nextFilters?.status || 'available';
});

const toggleFollow = async () => {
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

const startChat = (productId = null) => {
    if (!seller.value.canMessage) {
        return;
    }

    const payload = {
        seller_id: seller.value.id,
    };

    const inquiryId = Number(productId || seller.value.defaultInquiryProductId || 0);
    if (inquiryId > 0) {
        payload.inquiry_product_id = inquiryId;
    }

    router.post(route('chat.conversations.store'), payload, {
        preserveScroll: true,
    });
};

const formatPrice = (price, currency = 'PHP') => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: String(currency || 'PHP').toUpperCase(),
        maximumFractionDigits: 0,
    }).format(Number(price || 0));
};

const sanitizeValue = (value) => String(value || '').trim();

const normalizeMetaText = (value) => {
    const text = sanitizeValue(value);
    const normalized = text.toLowerCase();

    if (!text || ['others', 'other', 'general', 'all', 'n/a'].includes(normalized)) {
        return '';
    }

    return text;
};

const descriptionPreviewFor = (product) => {
    const text = sanitizeValue(product?.description);
    if (text !== '') {
        return text;
    }

    return 'Pre-loved item posted by this seller.';
};

const postedTextFor = (product) => {
    const raw = sanitizeValue(product?.createdAt);
    if (!raw) {
        return 'Recently posted';
    }

    const postedAt = new Date(raw);
    if (Number.isNaN(postedAt.getTime())) {
        return 'Recently posted';
    }

    const diffMs = Date.now() - postedAt.getTime();
    const diffMinutes = Math.max(1, Math.floor(diffMs / 60000));

    if (diffMinutes < 60) {
        return `Posted ${diffMinutes} min ago`;
    }

    const diffHours = Math.floor(diffMinutes / 60);
    if (diffHours < 24) {
        return `Posted ${diffHours} hr${diffHours > 1 ? 's' : ''} ago`;
    }

    const diffDays = Math.floor(diffHours / 24);
    return `Posted ${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
};

const boostingProductId = ref(null);
const isBoostModalOpen = ref(false);
const boostTargetProduct = ref(null);

const boostListing = (product) => {
    if (boostingProductId.value || !product) {
        return;
    }

    boostTargetProduct.value = product;
    isBoostModalOpen.value = true;
};

const closeBoostModal = () => {
    if (boostingProductId.value) {
        return;
    }

    isBoostModalOpen.value = false;
    boostTargetProduct.value = null;
};

const confirmBoostListing = ({ plan, paymentMethod }) => {
    const target = boostTargetProduct.value;

    if (!target || boostingProductId.value) {
        return;
    }

    const selectedPlan = plan || { days: 3, price: 20 };
    const selectedMethod = String(paymentMethod || 'GCash');

    boostingProductId.value = target.id;

    setTimeout(() => {
        saveDemoBoost({
            productId: target.id,
            days: selectedPlan.days,
            price: selectedPlan.price,
            paymentMethod: selectedMethod,
        });
        refreshBoostMap();

        const boostedName = target.name;
        boostingProductId.value = null;
        isBoostModalOpen.value = false;
        boostTargetProduct.value = null;

        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'success',
                message: `Boost activated: "${boostedName}" for ${selectedPlan.days} days (PHP ${selectedPlan.price}) via ${selectedMethod}. Presentation only.`,
                timeout: 4500,
            },
        }));
    }, 900);
};

const buildProductUrl = (productId) => {
    const queryParams = new URLSearchParams({
        from: 'seller',
        seller: String(seller.value.id),
    });

    const currentQuery = String(query.value || '').trim();
    const currentStatus = String(selectedStatus.value || '').trim();

    if (currentQuery !== '') {
        queryParams.set('seller_q', currentQuery);
    }

    if (currentStatus !== '') {
        queryParams.set('seller_status', currentStatus);
    }

    return `${route('product.show', productId)}?${queryParams.toString()}`;
};
</script>

<template>
    <Head :title="`${seller.name} - Seller`" />

    <AuthenticatedLayout :show-page-header="false">

        <section class="space-y-6 p-4 md:p-6 animate-rise">
            <div class="glass-panel relative overflow-hidden rounded-2xl p-5 md:p-6">
                <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-emerald-200/35 blur-2xl" />
                <div class="absolute -left-8 -bottom-10 h-28 w-28 rounded-full bg-amber-200/30 blur-2xl" />

                <div class="relative z-10 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-start gap-4 md:items-center">
                        <Link
                            :href="route('sellers.index')"
                            aria-label="Back to sellers"
                            title="Back to sellers"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white/90 text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-white hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M12.5 4.16666L6.66667 10L12.5 15.8333" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </Link>

                        <img :src="seller.avatar" :alt="seller.name" class="h-20 w-20 rounded-full object-cover ring-2 ring-emerald-300/50" loading="lazy" decoding="async">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Seller</p>
                            <h1 class="mt-1 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ seller.name }}</h1>
                            <p class="text-sm text-slate-600 dark:text-slate-300">{{ seller.followersCount }} followers • {{ seller.productsCount }} active listings</p>
                            <StarRating class="mt-1" :rating="Number(seller.averageRating || 0)" :count="Number(seller.reviewsCount || 0)" size="sm" />
                        </div>
                    </div>

                    <div class="flex w-full flex-wrap items-center gap-2 md:w-auto">
                        <button
                            type="button"
                            class="w-full rounded-xl px-4 py-2.5 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                            :class="seller.isFollowing
                                ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                                : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                            :disabled="isFollowPending || !seller.canFollow || seller.isOwnProfile"
                            @click="toggleFollow"
                        >
                            <span v-if="isFollowPending">Saving...</span>
                            <span v-else>{{ seller.isFollowing ? 'Following' : 'Follow' }}</span>
                        </button>
                        <button
                            type="button"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:w-auto"
                            :disabled="!seller.canMessage"
                            @click="startChat()"
                        >
                            Message Seller
                        </button>
                    </div>
                </div>

                <p v-if="seller.blockedByMe || seller.blockedBySeller" class="mt-4 text-sm text-rose-500">
                    Some actions are disabled because one of you has blocked the other.
                </p>
            </div>

            <div class="glass-panel rounded-2xl p-5 md:p-6">
                <div class="grid gap-3 md:grid-cols-[1fr_220px]">
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Search seller listings"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        @input="handleSearchFieldInput"
                        @search="handleSearchFieldSearch"
                        @keydown.enter.prevent="submitFilters"
                    >
                    <select
                        v-model="selectedStatus"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                    >
                        <option v-for="status in statuses" :key="status" :value="status">{{ status }}</option>
                    </select>
                </div>
            </div>

            <div class="relative">
                <div
                    v-if="isListLoading"
                    class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center rounded-2xl bg-white/60 dark:bg-slate-950/40"
                >
                    <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm dark:bg-slate-900/90 dark:text-slate-200">
                        Refreshing listings...
                    </span>
                </div>

                <div v-if="!listingItems.length && !isListLoading" class="glass-panel rounded-2xl p-10 text-center">
                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">No listings found</p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Try a different search or status filter.</p>
                </div>

                <div v-else-if="listingItems.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    <article
                        v-for="product in listingItems"
                        :key="product.id"
                        class="group animate-rise overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-slate-700 dark:bg-slate-900"
                    >
                        <Link :href="buildProductUrl(product.id)" class="block">
                            <div class="overflow-hidden">
                                <img
                                    :src="product.image"
                                    :alt="product.name"
                                    class="h-52 w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    loading="lazy"
                                    decoding="async"
                                >
                            </div>

                            <div class="space-y-3 p-4">
                                <div class="flex min-h-[1.75rem] flex-wrap items-center gap-2">
                                    <span v-if="product.isBoosted" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">{{ product.boostBadgeText || 'Sponsored' }}</span>
                                    <span v-if="normalizeMetaText(product.condition)" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ normalizeMetaText(product.condition) }}</span>
                                    <span v-if="normalizeMetaText(product.status)" class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">{{ normalizeMetaText(product.status) }}</span>
                                </div>

                                <h3 class="line-clamp-2 min-h-[2.9rem] text-lg font-semibold leading-snug text-slate-900 dark:text-slate-100">{{ product.name }}</h3>

                                <p class="min-h-[2.5rem] text-sm leading-relaxed text-slate-600 dark:text-slate-300 line-clamp-2">
                                    {{ descriptionPreviewFor(product) }}
                                </p>

                                <div class="flex items-end justify-between gap-3 pt-1">
                                    <p class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ formatPrice(product.price, product.currency) }}</p>
                                    <span class="inline-flex items-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ postedTextFor(product) }}</span>
                                </div>
                            </div>
                        </Link>

                        <div class="grid gap-2 px-4 pb-4" :class="seller.isOwnProfile ? 'grid-cols-3' : 'grid-cols-2'">
                            <Link :href="buildProductUrl(product.id)" class="rounded-lg border border-slate-200 px-3 py-2 text-center text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">View</Link>
                            <button
                                type="button"
                                class="rounded-lg bg-emerald-600 px-3 py-2 text-center text-sm font-medium text-white transition hover:bg-emerald-700"
                                :disabled="!seller.canMessage"
                                @click="startChat(product.id)"
                            >
                                Chat
                            </button>
                            <button
                                v-if="seller.isOwnProfile"
                                type="button"
                                class="rounded-lg bg-amber-500 px-3 py-2 text-center text-sm font-medium text-white transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="boostingProductId === product.id"
                                @click="boostListing(product)"
                            >
                                <span v-if="boostingProductId === product.id">Boosting...</span>
                                <span v-else>Boost</span>
                            </button>
                        </div>
                    </article>
                </div>

                <div v-if="paginationLinks.length > 3" class="overflow-x-auto pb-1">
                    <div class="flex min-w-max items-center gap-2">
                        <template v-for="(link, index) in paginationLinks" :key="`${link.url}-${index}`">
                            <span
                                v-if="!link.url"
                                class="page-indicator page-indicator-muted"
                                v-html="link.label"
                            />
                            <Link
                                v-else
                                :href="link.url"
                                preserve-state
                                preserve-scroll
                                :only="['products', 'filters']"
                                class="page-indicator"
                                :class="link.active
                                    ? 'page-indicator-active'
                                    : 'page-indicator-idle'"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>

            <BoostListingModal
                :show="isBoostModalOpen"
                :submitting="Boolean(boostTargetProduct) && boostingProductId === boostTargetProduct.id"
                :product-name="boostTargetProduct?.name || ''"
                @close="closeBoostModal"
                @confirm="confirmBoostListing"
            />
        </section>
    </AuthenticatedLayout>
</template>
