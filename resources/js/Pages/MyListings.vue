<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import BoostListingModal from '@/Components/Product/BoostListingModal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useDebouncedSearchSync } from '@/composables/useDebouncedSearchSync';
import { getDemoBoostMap, hydrateDemoBoostProducts, saveDemoBoost } from '@/composables/useDemoBoosting';

const props = defineProps({
    products: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ q: '', status: 'all' }),
    },
    statuses: {
        type: Array,
        default: () => ['all', 'available', 'reserved', 'sold'],
    },
});

const listingCount = computed(() => Number(props.products.total || 0));
const boostMap = ref(getDemoBoostMap());
const listingItems = computed(() => hydrateDemoBoostProducts(props.products.data || [], boostMap.value));
const paginationLinks = computed(() => props.products.links || []);
const selectedStatus = ref(props.filters.status || 'all');
const soldPendingById = ref({});
const boostPendingById = ref({});
const isBoostModalOpen = ref(false);
const boostTargetProduct = ref(null);
const productToDelete = ref(null);
const isDeletePending = ref(false);
const isListLoading = ref(false);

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

const fetchListings = (nextQuery) => {
    const normalizedQuery = String(nextQuery || '').trim();
    const normalizedStatus = String(selectedStatus.value || 'all');

    isListLoading.value = true;

    router.get(route('products.mine'), {
        q: normalizedQuery || undefined,
        status: normalizedStatus !== 'all' ? normalizedStatus : undefined,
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
    delay: 350,
    onApply: (nextQuery) => {
        fetchListings(nextQuery);
    },
});

watch(selectedStatus, (nextStatus) => {
    const normalizedStatus = String(nextStatus || 'all');
    const serverStatus = String(props.filters?.status || 'all');

    if (normalizedStatus === serverStatus && normalizedValue() === String(props.filters?.q || '').trim()) {
        return;
    }

    fetchListings(normalizedValue());
});

watch(() => props.filters, (nextFilters) => {
    syncFromServer(nextFilters?.q || '');
    selectedStatus.value = nextFilters?.status || 'all';
}, { deep: true });

const handleSearchFieldSearch = () => {
    applyNow({ force: true });
};

const handleSearchFieldInput = (event) => {
    const nextValue = String(event?.target?.value || '').trim();
    if (nextValue === '') {
        handleSearchFieldSearch();
    }
};

const formatPrice = (price, currency = 'PHP') => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: String(currency || 'PHP').toUpperCase(),
        maximumFractionDigits: 0,
    }).format(Number(price || 0));
};

const openProduct = (product) => {
    if (!product?.url) {
        return;
    }

    router.visit(product.url, {
        preserveScroll: true,
    });
};

const openProductFromKeyboard = (event, product) => {
    if (event.target !== event.currentTarget) {
        return;
    }

    openProduct(product);
};

const setSoldPending = (productId, value) => {
    const key = String(productId || '');
    if (!key) {
        return;
    }

    if (value) {
        soldPendingById.value = {
            ...soldPendingById.value,
            [key]: true,
        };
        return;
    }

    const next = { ...soldPendingById.value };
    delete next[key];
    soldPendingById.value = next;
};

const isMarkSoldPending = (productId) => {
    return Boolean(soldPendingById.value[String(productId)]);
};

const setBoostPending = (productId, value) => {
    const key = String(productId || '');
    if (!key) {
        return;
    }

    if (value) {
        boostPendingById.value = {
            ...boostPendingById.value,
            [key]: true,
        };
        return;
    }

    const next = { ...boostPendingById.value };
    delete next[key];
    boostPendingById.value = next;
};

const isBoostPending = (productId) => {
    return Boolean(boostPendingById.value[String(productId)]);
};

const markAsSold = (product) => {
    if (!product || product.status === 'sold' || isMarkSoldPending(product.id)) {
        return;
    }

    setSoldPending(product.id, true);

    router.patch(route('products.mark-sold', product.id), {}, {
        preserveState: true,
        preserveScroll: true,
        only: ['products', 'filters'],
        onFinish: () => {
            setSoldPending(product.id, false);
        },
    });
};

const boostListing = (product) => {
    if (!product || isBoostPending(product.id)) {
        return;
    }

    boostTargetProduct.value = product;
    isBoostModalOpen.value = true;
};

const closeBoostModal = () => {
    const target = boostTargetProduct.value;

    if (target && isBoostPending(target.id)) {
        return;
    }

    isBoostModalOpen.value = false;
    boostTargetProduct.value = null;
};

const confirmBoostListing = ({ plan, paymentMethod }) => {
    const target = boostTargetProduct.value;

    if (!target || isBoostPending(target.id)) {
        return;
    }

    const selectedPlan = plan || { days: 3, price: 20 };
    const selectedMethod = String(paymentMethod || 'GCash');

    setBoostPending(target.id, true);

    setTimeout(() => {
        saveDemoBoost({
            productId: target.id,
            days: selectedPlan.days,
            price: selectedPlan.price,
            paymentMethod: selectedMethod,
        });
        refreshBoostMap();

        const boostedName = target.name;

        setBoostPending(target.id, false);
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

const openDeleteModal = (product) => {
    productToDelete.value = product;
};

const closeDeleteModal = () => {
    if (isDeletePending.value) {
        return;
    }

    productToDelete.value = null;
};

const confirmDeleteProduct = () => {
    const product = productToDelete.value;
    if (!product || isDeletePending.value) {
        return;
    }

    isDeletePending.value = true;

    router.delete(product.deleteUrl, {
        preserveState: true,
        preserveScroll: true,
        only: ['products', 'filters'],
        onSuccess: () => {
            productToDelete.value = null;
        },
        onFinish: () => {
            isDeletePending.value = false;
        },
    });
};

const deleteProductName = computed(() => String(productToDelete.value?.name || 'this listing'));
</script>

<template>
    <Head title="My Listings" />

    <AuthenticatedLayout :show-page-header="false">

        <section class="space-y-6 p-4 md:p-6 animate-rise">
            <div class="glass-panel relative overflow-hidden rounded-2xl p-5 md:p-6">
                <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-emerald-200/35 blur-2xl" />
                <div class="absolute -left-8 -bottom-10 h-28 w-28 rounded-full bg-amber-200/30 blur-2xl" />

                <div class="relative z-10 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Seller Hub</p>
                        <h1 class="mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">Manage Your Listings</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">You have {{ listingCount }} active products in your listing manager.</p>
                    </div>
                    <Link :href="route('products.create')" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        Add New Product
                    </Link>
                </div>

                <div class="relative z-10 mt-4 grid gap-3 md:grid-cols-[1fr_220px]">
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Search your listings"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        @input="handleSearchFieldInput"
                        @search="handleSearchFieldSearch"
                    >
                    <select
                        v-model="selectedStatus"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                    >
                        <option v-for="status in props.statuses" :key="status" :value="status">{{ status }}</option>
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

                <div v-if="!listingItems.length" class="glass-panel rounded-2xl p-10 text-center">
                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">No listings yet</p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Start selling by creating your first product listing.</p>
                    <Link :href="route('products.create')" class="mt-4 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        Create Product
                    </Link>
                </div>

                <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    <article
                        v-for="product in listingItems"
                        :key="product.id"
                        role="link"
                        tabindex="0"
                        class="group glass-panel brand-interactive-shadow cursor-pointer overflow-hidden rounded-2xl transition-all duration-300 hover:-translate-y-1"
                        @click="openProduct(product)"
                        @keydown.enter.prevent="openProductFromKeyboard($event, product)"
                        @keydown.space.prevent="openProductFromKeyboard($event, product)"
                    >
                        <img :src="product.image" :alt="product.name" class="h-52 w-full object-cover transition-transform duration-500 group-hover:scale-105">
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="line-clamp-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ product.name }}</h3>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <span v-if="product.isBoosted" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">{{ product.boostBadgeText || 'Sponsored' }}</span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ product.status }}</span>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Updated: {{ product.updatedAt || 'N/A' }}</p>
                            <div class="flex items-center justify-between">
                                <p class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ formatPrice(product.price, product.currency) }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ product.category }}</p>
                            </div>

                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <button
                                    type="button"
                                    class="rounded-lg px-3 py-2 text-sm font-medium transition"
                                    :class="product.status === 'sold'
                                        ? 'cursor-not-allowed bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                                        : 'bg-amber-500 text-white hover:bg-amber-600'"
                                    :disabled="product.status === 'sold' || isMarkSoldPending(product.id)"
                                    @click.stop="markAsSold(product)"
                                >
                                    {{ isMarkSoldPending(product.id) ? 'Updating...' : (product.status === 'sold' ? 'Sold' : 'Mark Sold') }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    :disabled="isBoostPending(product.id)"
                                    @click.stop="boostListing(product)"
                                >
                                    {{ isBoostPending(product.id) ? 'Boosting...' : 'Boost Listing' }}
                                </button>
                                <Link :href="product.editUrl" class="rounded-lg bg-emerald-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-emerald-700" @click.stop>Edit</Link>
                                <button type="button" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium text-white hover:bg-rose-700" @click.stop="openDeleteModal(product)">Delete</button>
                            </div>
                        </div>
                    </article>
                </div>

                <div v-if="paginationLinks.length > 3" class="mt-6 flex flex-wrap items-center gap-2">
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

            <UiModal
                :show="Boolean(productToDelete)"
                title="Delete listing"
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

                <p>Delete <span class="font-semibold text-slate-100">{{ deleteProductName }}</span>? This action cannot be undone.</p>

                <template #footer>
                    <SecondaryButton :disabled="isDeletePending" @click="closeDeleteModal">Cancel</SecondaryButton>
                    <button
                        type="button"
                        class="inline-flex items-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="isDeletePending"
                        @click="confirmDeleteProduct"
                    >
                        {{ isDeletePending ? 'Deleting...' : 'Delete listing' }}
                    </button>
                </template>
            </UiModal>

            <BoostListingModal
                :show="isBoostModalOpen"
                :submitting="Boolean(boostTargetProduct) && isBoostPending(boostTargetProduct.id)"
                :product-name="boostTargetProduct?.name || ''"
                @close="closeBoostModal"
                @confirm="confirmBoostListing"
            />
        </section>
    </AuthenticatedLayout>
</template>
