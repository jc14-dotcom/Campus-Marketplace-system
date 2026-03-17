<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    statuses: {
        type: Array,
        default: () => ['available', 'reserved', 'sold'],
    },
});

const form = useForm({
    title: props.product.title || '',
    description: props.product.description || '',
    price: props.product.price || '',
    condition: props.product.condition || '',
    status: props.product.status || 'available',
    category_id: props.product.category_id || '',
});

const submit = () => {
    form.put(route('products.update', props.product.id));
};
</script>

<template>
    <Head title="Edit Product" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Edit Product</h2>
        </template>

        <section class="mx-auto max-w-3xl p-4 md:p-6 animate-rise">
            <form class="glass-panel rounded-2xl p-5 md:p-7 space-y-5" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="title">Title</label>
                    <input id="title" v-model="form.title" type="text" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                    <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="description">Description</label>
                    <textarea id="description" v-model="form.description" rows="5" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required />
                    <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="price">Price</label>
                        <input id="price" v-model="form.price" type="number" min="0" step="0.01" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                        <p v-if="form.errors.price" class="mt-1 text-xs text-rose-600">{{ form.errors.price }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="condition">Condition</label>
                        <input id="condition" v-model="form.condition" type="text" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                        <p v-if="form.errors.condition" class="mt-1 text-xs text-rose-600">{{ form.errors.condition }}</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="status">Status</label>
                        <select id="status" v-model="form.status" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                            <option v-for="status in props.statuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <p v-if="form.errors.status" class="mt-1 text-xs text-rose-600">{{ form.errors.status }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="category_id">Category</label>
                        <select id="category_id" v-model="form.category_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">Uncategorized</option>
                            <option v-for="category in props.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-xs text-rose-600">{{ form.errors.category_id }}</p>
                    </div>
                </div>

                <div class="flex flex-col items-stretch gap-3 pt-2 sm:flex-row sm:items-center">
                    <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700" :disabled="form.processing">
                        {{ form.processing ? 'Saving...' : 'Update Product' }}
                    </button>
                    <Link :href="route('product.show', props.product.id)" class="text-center text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-slate-100 sm:text-left">Cancel</Link>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
