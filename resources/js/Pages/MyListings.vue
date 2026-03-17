<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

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
const listingItems = computed(() => props.products.data || []);
const paginationLinks = computed(() => props.products.links || []);
const query = ref(props.filters.q || '');
const selectedStatus = ref(props.filters.status || 'all');
const debounceHandle = ref(null);

const applyFilters = () => {
    router.get(route('products.mine'), {
        q: query.value || undefined,
        status: selectedStatus.value !== 'all' ? selectedStatus.value : undefined,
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

watch(() => props.filters, (nextFilters) => {
    query.value = nextFilters?.q || '';
    selectedStatus.value = nextFilters?.status || 'all';
}, { deep: true });

onBeforeUnmount(() => {
    clearTimeout(debounceHandle.value);
});

const formatPrice = (price, currency = 'PHP') => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: String(currency || 'PHP').toUpperCase(),
        maximumFractionDigits: 0,
    }).format(Number(price || 0));
};

const deleteProduct = (product) => {
    if (!window.confirm(`Delete ${product.name}? This action cannot be undone.`)) {
        return;
    }

    router.delete(product.deleteUrl, {
        preserveState: true,
        preserveScroll: true,
        only: ['products', 'filters'],
    });
};
</script>

<template>
    <Head title="My Listings" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">My Listings</h2>
        </template>

        <section class="mx-auto max-w-7xl space-y-6 p-4 md:p-6 animate-rise">
            <div class="glass-panel rounded-2xl p-5 md:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Seller Hub</p>
                        <h1 class="mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">Manage Your Listings</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">You have {{ listingCount }} active products in your listing manager.</p>
                    </div>
                    <Link :href="route('products.create')" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        Add New Product
                    </Link>
                </div>

                <div class="mt-4 grid gap-3 md:grid-cols-[1fr_220px]">
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Search your listings"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                    >
                    <select
                        v-model="selectedStatus"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                    >
                        <option v-for="status in props.statuses" :key="status" :value="status">{{ status }}</option>
                    </select>
                </div>
            </div>

            <div v-if="!listingItems.length" class="glass-panel rounded-2xl p-10 text-center">
                <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">No listings yet</p>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Start selling by creating your first product listing.</p>
                <Link :href="route('products.create')" class="mt-4 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    Create Product
                </Link>
            </div>

            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article v-for="product in listingItems" :key="product.id" class="glass-panel overflow-hidden rounded-2xl">
                    <img :src="product.image" :alt="product.name" class="h-52 w-full object-cover">
                    <div class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="line-clamp-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ product.name }}</h3>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ product.status }}</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Updated: {{ product.updatedAt || 'N/A' }}</p>
                        <div class="flex items-center justify-between">
                            <p class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ formatPrice(product.price, product.currency) }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ product.category }}</p>
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-1">
                            <Link :href="product.url" class="rounded-lg border border-slate-200 px-3 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">View</Link>
                            <Link :href="product.editUrl" class="rounded-lg bg-emerald-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-emerald-700">Edit</Link>
                            <button type="button" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium text-white hover:bg-rose-700" @click="deleteProduct(product)">Delete</button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-if="paginationLinks.length > 3" class="flex flex-wrap items-center gap-2">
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
        </section>
    </AuthenticatedLayout>
</template>
