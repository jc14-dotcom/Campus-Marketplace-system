<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SearchBar from '@/Components/Layout/SearchBar.vue';
import CategoryFilter from '@/Components/Marketplace/CategoryFilter.vue';
import ProductGrid from '@/Components/Marketplace/ProductGrid.vue';
import Footer from '@/Components/Layout/Footer.vue';
import { useDebouncedSearchSync } from '@/composables/useDebouncedSearchSync';
import { getDemoBoostMap, hydrateDemoBoostProducts } from '@/composables/useDemoBoosting';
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

const selectedCategory = ref(props.filters.category || 'All');
const saveStates = ref({});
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

const normalizedProducts = computed(() => {
    const products = (props.products.data || []).map((item) => {
        const product = normalizeProduct(item);
        const state = saveStates.value[Number(product.id)];

        if (!state) {
            return product;
        }

        return {
            ...product,
            isSaved: Boolean(state.current),
        };
    });

    return hydrateDemoBoostProducts(products, boostMap.value);
});

const boostedCount = computed(() => normalizedProducts.value.filter((item) => item.isBoosted).length);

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

const fetchProducts = (nextQuery) => {
    const normalizedQuery = String(nextQuery || '').trim();
    const normalizedCategory = String(selectedCategory.value || 'All');

    isListLoading.value = true;

    router.get(route('marketplace.index'), {
        q: normalizedQuery || undefined,
        category: normalizedCategory !== 'All' ? normalizedCategory : undefined,
        sort: props.filters.sort || undefined,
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
        fetchProducts(nextQuery);
    },
});

watch(selectedCategory, (nextCategory) => {
    const normalizedCategory = String(nextCategory || 'All');
    const serverCategory = String(props.filters?.category || 'All');

    if (normalizedCategory === serverCategory && normalizedValue() === String(props.filters?.q || '').trim()) {
        return;
    }

    fetchProducts(normalizedValue());
});

watch(() => props.filters, (nextFilters) => {
    syncFromServer(nextFilters?.q || '');
    selectedCategory.value = nextFilters?.category || 'All';
}, { deep: true });

const applyFilters = () => {
    applyNow({ force: true });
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
</script>

<template>
    <Head title="Marketplace" />

    <AuthenticatedLayout :show-page-header="false">

        <div class="pb-12 animate-rise">
            <div class="mt-6 space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="glass-panel rounded-3xl p-5 md:p-8 overflow-hidden relative">
                    <div class="absolute -right-10 -top-10 h-36 w-36 rounded-full bg-emerald-200/40 blur-2xl" />
                    <div class="absolute -left-10 -bottom-10 h-32 w-32 rounded-full bg-amber-200/35 blur-2xl" />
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

                <div class="relative glass-panel overflow-hidden rounded-2xl">
                    <div
                        v-if="isListLoading"
                        class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center bg-white/60 dark:bg-slate-950/40"
                    >
                        <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm dark:bg-slate-900/90 dark:text-slate-200">
                            Refreshing products...
                        </span>
                    </div>

                    <div class="p-4 md:p-6 text-slate-900 dark:text-slate-100">
                        <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-300">Showing {{ normalizedProducts.length }} of {{ props.products.total || normalizedProducts.length }} products</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Category: {{ selectedCategory }}</p>
                        </div>
                        <p v-if="boostedCount > 0" class="mb-4 text-xs font-medium text-indigo-700 dark:text-indigo-300">
                            Sponsored listings are pinned first for presentation mode.
                        </p>
                        <ProductGrid
                            :products="normalizedProducts"
                            :error-message="props.errors.products || ''"
                            @toggle-save="toggleSaved"
                        />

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
                </div>
            </div>

            <Footer brand-name="Marketplace" />
        </div>
    </AuthenticatedLayout>
</template>
