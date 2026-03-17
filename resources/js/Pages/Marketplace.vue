<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Navbar from '@/Components/Layout/Navbar.vue';
import SearchBar from '@/Components/Layout/SearchBar.vue';
import CategoryFilter from '@/Components/Marketplace/CategoryFilter.vue';
import ProductGrid from '@/Components/Marketplace/ProductGrid.vue';
import Footer from '@/Components/Layout/Footer.vue';
import { normalizeProduct } from '@/types/contracts';

const props = defineProps({
    navItems: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => ['All'],
    },
    products: {
        type: Array,
        default: () => [],
    },
    cartCount: {
        type: Number,
        default: 0,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
});

const query = ref('');
const selectedCategory = ref('All');

const normalizedProducts = computed(() => props.products.map((item) => normalizeProduct(item)));

const filteredProducts = computed(() => {
    return normalizedProducts.value.filter((product) => {
        const categoryMatch = selectedCategory.value === 'All' || product.category === selectedCategory.value;
        const queryMatch = product.name.toLowerCase().includes(query.value.toLowerCase());
        return categoryMatch && queryMatch;
    });
});

const handleAddToCart = (product) => {
    router.post('/cart/items', {
        product_id: product.id,
    }, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Marketplace" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Marketplace</h2>
        </template>

        <div class="pb-12 animate-rise">
            <Navbar :nav-items="props.navItems" :cart-count="props.cartCount" />

            <div class="mx-auto mt-6 max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="glass-panel rounded-3xl p-5 md:p-8 overflow-hidden relative">
                    <div class="absolute -right-10 -top-10 h-36 w-36 rounded-full bg-emerald-200/40 blur-2xl" />
                    <div class="absolute -left-10 -bottom-10 h-32 w-32 rounded-full bg-sky-200/40 blur-2xl" />
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Spring Collection</p>
                    <h1 class="mt-2 text-2xl md:text-4xl font-semibold text-slate-900 dark:text-slate-100 max-w-2xl">Discover curated products with a cleaner buying experience</h1>
                    <p class="mt-3 text-sm md:text-base text-slate-600 dark:text-slate-300 max-w-2xl">Browse categories, compare ratings, and build your cart with reusable UI components ready for backend integration.</p>
                </section>

                <SearchBar
                    v-model="query"
                    :categories="props.categories"
                    :selected-category="selectedCategory"
                    @update:selected-category="selectedCategory = $event"
                />

                <CategoryFilter
                    v-model="selectedCategory"
                    :categories="props.categories"
                />

                <div class="glass-panel overflow-hidden rounded-2xl">
                    <div class="p-4 md:p-6 text-slate-900 dark:text-slate-100">
                        <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-300">Showing {{ filteredProducts.length }} products</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Category: {{ selectedCategory }}</p>
                        </div>
                        <ProductGrid
                            :products="filteredProducts"
                            :error-message="props.errors.products || ''"
                            @add-to-cart="handleAddToCart"
                        />
                    </div>
                </div>
            </div>

            <Footer brand-name="Marketplace" />
        </div>
    </AuthenticatedLayout>
</template>
