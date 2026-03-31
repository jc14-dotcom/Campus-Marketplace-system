<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { normalizeSeller } from '@/types/contracts';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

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
const query = ref(props.filters.q || '');
const selectedStatus = ref(props.filters.status || 'available');
const debounceHandle = ref(null);
const isFollowPending = ref(false);
const lastAppliedFilters = ref({
    q: String(props.filters.q || '').trim(),
    status: String(props.filters.status || 'available'),
});

watch(() => props.seller, (nextSeller) => {
    seller.value = normalizeSeller(nextSeller);
});

watch(() => props.filters, (nextFilters) => {
    const nextQuery = String(nextFilters?.q || '').trim();
    const nextStatus = String(nextFilters?.status || 'available');

    query.value = nextQuery;
    selectedStatus.value = nextStatus;
    lastAppliedFilters.value = {
        q: nextQuery,
        status: nextStatus,
    };
});

const listingItems = computed(() => props.products.data || []);
const paginationLinks = computed(() => props.products.links || []);

const applyFilters = () => {
    const normalizedQuery = String(query.value || '').trim();
    const normalizedStatus = String(selectedStatus.value || 'available');

    if (
        normalizedQuery === lastAppliedFilters.value.q
        && normalizedStatus === lastAppliedFilters.value.status
    ) {
        return;
    }

    lastAppliedFilters.value = {
        q: normalizedQuery,
        status: normalizedStatus,
    };

    router.get(route('sellers.show', seller.value.id), {
        q: normalizedQuery || undefined,
        status: normalizedStatus,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['products', 'filters'],
    });
};

const applyFiltersDebounced = () => {
    clearTimeout(debounceHandle.value);
    debounceHandle.value = setTimeout(applyFilters, 350);
};

watch([query, selectedStatus], () => {
    applyFiltersDebounced();
});

const submitFilters = () => {
    clearTimeout(debounceHandle.value);
    applyFilters();
};

onBeforeUnmount(() => {
    clearTimeout(debounceHandle.value);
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
</script>

<template>
    <Head :title="`${seller.name} - Seller`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Seller Profile</h2>
        </template>

        <section class="mx-auto max-w-7xl space-y-6 p-4 md:p-6 animate-rise">
            <div class="glass-panel rounded-2xl p-5 md:p-6">
                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-center gap-4">
                        <img :src="seller.avatar" :alt="seller.name" class="h-20 w-20 rounded-full object-cover ring-2 ring-emerald-300/50" loading="lazy" decoding="async">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Seller</p>
                            <h1 class="mt-1 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ seller.name }}</h1>
                            <p class="text-sm text-slate-600 dark:text-slate-300">{{ seller.followersCount }} followers • {{ seller.productsCount }} active listings</p>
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
                        <Link :href="route('sellers.index')" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:w-auto">
                            Back to sellers
                        </Link>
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

            <div v-if="!listingItems.length" class="glass-panel rounded-2xl p-10 text-center">
                <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">No listings found</p>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Try a different search or status filter.</p>
            </div>

            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article v-for="product in listingItems" :key="product.id" class="glass-panel overflow-hidden rounded-2xl">
                    <img :src="product.image" :alt="product.name" class="h-52 w-full object-cover" loading="lazy" decoding="async">
                    <div class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="line-clamp-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ product.name }}</h3>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ product.status }}</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <p class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ formatPrice(product.price, product.currency) }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ product.category }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <Link :href="product.url" class="rounded-lg border border-slate-200 px-3 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">View</Link>
                            <button
                                type="button"
                                class="rounded-lg bg-emerald-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-emerald-700"
                                :disabled="!seller.canMessage"
                                @click="startChat(product.id)"
                            >
                                Chat
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-if="paginationLinks.length > 3" class="overflow-x-auto pb-1">
                <div class="flex min-w-max items-center gap-2">
                <template v-for="(link, index) in paginationLinks" :key="`${link.url}-${index}`">
                    <span
                        v-if="!link.url"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-400 dark:border-slate-700 dark:text-slate-500"
                        v-html="link.label"
                    />
                    <Link
                        v-else
                        :href="link.url"
                        preserve-state
                        preserve-scroll
                        :only="['products', 'filters']"
                        class="rounded-lg border px-3 py-2 text-sm transition"
                        :class="link.active
                            ? 'border-emerald-600 bg-emerald-600 text-white'
                            : 'border-slate-200 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800'"
                        v-html="link.label"
                    />
                </template>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
