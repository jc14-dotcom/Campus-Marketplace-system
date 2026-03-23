<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import SearchBar from '@/Components/Layout/SearchBar.vue';
import CategoryFilter from '@/Components/Marketplace/CategoryFilter.vue';
import ProductGrid from '@/Components/Marketplace/ProductGrid.vue';
import Footer from '@/Components/Layout/Footer.vue';
import { normalizeProduct } from '@/types/contracts';

const props = defineProps({
    categories: {
        type: Array,
        default: () => ['All'],
    },
    featuredCategories: {
        type: Array,
        default: () => ['All'],
    },
    products: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    filters: {
        type: Object,
        default: () => ({
            q: '',
            category: 'All',
            sort: '',
        }),
    },
    errors: {
        type: Object,
        default: () => ({}),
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
}));

const paginationLinks = computed(() => props.products.links || []);

const quickCategories = computed(() => {
    const normalized = Array.isArray(props.featuredCategories) && props.featuredCategories.length > 0
        ? props.featuredCategories
        : ['All'];

    if (selectedCategory.value !== 'All' && !normalized.includes(selectedCategory.value)) {
        return [...normalized, selectedCategory.value];
    }

    return normalized;
});

const applyFilters = () => {
    router.get(route('marketplace.index'), {
        q: query.value || undefined,
        category: selectedCategory.value !== 'All' ? selectedCategory.value : undefined,
        sort: props.filters.sort || undefined,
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
</script>

<template>
    <Head title="Marketplace" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Marketplace</h2>
        </template>

        <div class="pb-12 animate-rise">
            <div class="mx-auto mt-6 max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="glass-panel rounded-3xl p-5 md:p-8 overflow-hidden relative">
                    <div class="absolute -right-10 -top-10 h-36 w-36 rounded-full bg-emerald-200/40 blur-2xl" />
                    <div class="absolute -left-10 -bottom-10 h-32 w-32 rounded-full bg-sky-200/40 blur-2xl" />
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Spring Collection</p>
                    <h1 class="mt-2 text-2xl md:text-4xl font-semibold text-slate-900 dark:text-slate-100 max-w-2xl">Discover curated products with a cleaner buying experience</h1>
                    <p class="mt-3 text-sm md:text-base text-slate-600 dark:text-slate-300 max-w-2xl">Browse categories, compare ratings, and save products you want to review later.</p>
                </section>

                <SearchBar
                    v-model="query"
                    :categories="props.categories"
                    :selected-category="selectedCategory"
                    @update:selected-category="selectedCategory = $event"
                    @search="applyFilters"
                />

                <CategoryFilter
                    v-model="selectedCategory"
                    :categories="quickCategories"
                />

                <div class="glass-panel overflow-hidden rounded-2xl">
                    <div class="p-4 md:p-6 text-slate-900 dark:text-slate-100">
                        <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-300">Showing {{ normalizedProducts.length }} of {{ props.products.total || normalizedProducts.length }} products</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Category: {{ selectedCategory }}</p>
                        </div>
                        <ProductGrid
                            :products="normalizedProducts"
                            :error-message="props.errors.products || ''"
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
            </div>

            <Footer brand-name="Marketplace" />
        </div>
    </AuthenticatedLayout>
</template>
