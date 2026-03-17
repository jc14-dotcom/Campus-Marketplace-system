<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import SearchBar from '@/Components/Layout/SearchBar.vue';
import CategoryFilter from '@/Components/Marketplace/CategoryFilter.vue';
import ProductGrid from '@/Components/Marketplace/ProductGrid.vue';
import { normalizeProduct } from '@/types/contracts';

const props = defineProps({
    categories: {
        type: Array,
        default: () => ['All'],
    },
    products: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ q: '', category: 'All' }),
    },
});

const query = ref(props.filters.q || '');
const selectedCategory = ref(props.filters.category || 'All');
const debounceHandle = ref(null);
const saveStates = ref({});

const ensureSaveState = (product) => {
    const id = Number(product.id);

    if (!saveStates.value[id]) {
        saveStates.value[id] = {
            current: Boolean(product.isSaved),
            committed: Boolean(product.isSaved),
            pending: false,
            queued: null,
        };
    }

    return saveStates.value[id];
};

const syncSaveStatesFromProps = (items) => {
    (items || []).forEach((item) => {
        const product = normalizeProduct(item);
        const state = ensureSaveState(product);

        if (!state.pending) {
            state.current = Boolean(product.isSaved);
            state.committed = Boolean(product.isSaved);
            state.queued = null;
        }
    });
};

watch(() => props.products.data, (items) => {
    syncSaveStatesFromProps(items);
}, { immediate: true });

const normalizedProducts = computed(() => (props.products.data || []).map((item) => {
    const product = normalizeProduct(item);
    const state = saveStates.value[Number(product.id)];

    if (!state) {
        return product;
    }

    return {
        ...product,
        isSaved: Boolean(state.current),
    };
}).filter((product) => product.isSaved));
const paginationLinks = computed(() => props.products.links || []);

const applyFilters = () => {
    router.get(route('saved-items.index'), {
        q: query.value || undefined,
        category: selectedCategory.value !== 'All' ? selectedCategory.value : undefined,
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

const dispatchSaveRequest = (productId, target) => {
    const state = saveStates.value[Number(productId)];
    if (!state) {
        return;
    }

    const previouslyCommitted = state.committed;
    state.pending = true;

    const options = {
        preserveState: true,
        preserveScroll: true,
        only: ['savedCount'],
        onSuccess: () => {
            state.committed = target;
        },
        onError: () => {
            state.current = previouslyCommitted;
            state.committed = previouslyCommitted;
            state.queued = null;
        },
        onFinish: () => {
            state.pending = false;

            if (state.queued !== null && state.queued !== state.committed) {
                const nextTarget = Boolean(state.queued);
                state.queued = null;
                state.current = nextTarget;
                dispatchSaveRequest(productId, nextTarget);
                return;
            }

            state.queued = null;
            state.current = state.committed;
        },
    };

    if (target) {
        router.post(route('saved-items.store', productId), {}, options);
        return;
    }

    router.delete(route('saved-items.destroy', productId), options);
};

const toggleSaved = (product) => {
    const state = ensureSaveState(product);
    const nextTarget = !state.current;
    state.current = nextTarget;

    if (state.pending) {
        state.queued = nextTarget;
        return;
    }

    dispatchSaveRequest(product.id, nextTarget);
};

watch([query, selectedCategory], () => {
    applyFiltersDebounced();
});

watch(() => props.filters, (nextFilters) => {
    query.value = nextFilters?.q || '';
    selectedCategory.value = nextFilters?.category || 'All';
}, { deep: true });

onBeforeUnmount(() => {
    clearTimeout(debounceHandle.value);
});
</script>

<template>
    <Head title="Saved Items" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Saved Items</h2>
        </template>

        <section class="mx-auto mt-6 max-w-7xl space-y-6 px-4 pb-12 sm:px-6 lg:px-8 animate-rise">
            <div class="glass-panel rounded-3xl p-5 md:p-8 overflow-hidden relative">
                <div class="absolute -right-10 -top-10 h-36 w-36 rounded-full bg-emerald-200/40 blur-2xl" />
                <div class="absolute -left-10 -bottom-10 h-32 w-32 rounded-full bg-sky-200/40 blur-2xl" />
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Wishlist</p>
                <h1 class="mt-2 text-2xl md:text-4xl font-semibold text-slate-900 dark:text-slate-100 max-w-2xl">Saved products you can revisit anytime</h1>
                <p class="mt-3 text-sm md:text-base text-slate-600 dark:text-slate-300 max-w-2xl">Keep your favorite finds here and jump back when you are ready to chat the seller.</p>
            </div>

            <SearchBar
                v-model="query"
                :categories="props.categories"
                :selected-category="selectedCategory"
                @update:selected-category="selectedCategory = $event"
                @search="applyFilters"
            />

            <CategoryFilter
                v-model="selectedCategory"
                :categories="props.categories"
            />

            <div class="glass-panel overflow-hidden rounded-2xl">
                <div class="p-4 md:p-6 text-slate-900 dark:text-slate-100">
                    <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm font-medium text-slate-600 dark:text-slate-300">Showing {{ normalizedProducts.length }} saved products on this page</p>
                        <Link :href="route('marketplace.index')" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">Browse marketplace</Link>
                    </div>

                    <ProductGrid
                        :products="normalizedProducts"
                        empty-message="No saved products yet."
                        @toggle-save="toggleSaved"
                    />

                    <div v-if="paginationLinks.length > 3" class="mt-6 flex flex-wrap items-center gap-2">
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
            </div>
        </section>
    </AuthenticatedLayout>
</template>
