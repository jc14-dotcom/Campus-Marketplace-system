<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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
    currency: props.product.currency || 'PHP',
    condition: props.product.condition || '',
    status: props.product.status || 'available',
    category_id: props.product.category_id || '',
    images: [],
});

const existingImages = ref(Array.isArray(props.product.images) ? props.product.images : []);
const previews = ref([]);
const isDragging = ref(false);
const fileInput = ref(null);
const page = usePage();

const productViewHref = computed(() => {
    const base = route('product.show', props.product.id);
    const currentUrl = String(page.url || '');
    const queryString = currentUrl.includes('?') ? currentUrl.split('?')[1] : '';

    return queryString ? `${base}?${queryString}` : base;
});

const productUpdateHref = computed(() => {
    const base = route('products.update', props.product.id);
    const currentUrl = String(page.url || '');
    const queryString = currentUrl.includes('?') ? currentUrl.split('?')[1] : '';

    return queryString ? `${base}?${queryString}` : base;
});

const addFiles = (fileList) => {
    const files = Array.from(fileList || [])
        .filter((file) => file.type.startsWith('image/'));

    if (!files.length) {
        return;
    }

    const nextImages = [...form.images, ...files].slice(0, 8);
    form.images = nextImages;
    previews.value = nextImages.map((file) => ({
        name: file.name,
        url: URL.createObjectURL(file),
    }));
};

const onImageSelected = (event) => {
    addFiles(event.target.files);
    event.target.value = '';
};

const onDrop = (event) => {
    isDragging.value = false;
    addFiles(event.dataTransfer?.files);
};

const removeImage = (index) => {
    const next = [...form.images];
    next.splice(index, 1);
    form.images = next;
    previews.value = next.map((file) => ({
        name: file.name,
        url: URL.createObjectURL(file),
    }));
};

const submit = () => {
    form
        .transform((data) => ({
            ...data,
            _method: 'put',
        }))
        .post(productUpdateHref.value, {
            forceFormData: true,
        });
};
</script>

<template>
    <Head title="Edit Product" />

    <AuthenticatedLayout :show-page-header="false">
        <section class="mx-auto mt-6 max-w-[92rem] space-y-6 px-4 pb-12 sm:px-6 lg:px-8 animate-rise">
            <div class="glass-panel relative overflow-hidden rounded-2xl p-5 md:p-6">
                <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-emerald-200/35 blur-2xl" />
                <div class="absolute -left-8 -bottom-10 h-28 w-28 rounded-full bg-amber-200/30 blur-2xl" />

                <div class="relative z-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Seller Hub</p>
                    <h1 class="mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">Edit Product</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Update details, refresh photos, and keep your listing accurate for buyers.</p>
                </div>
            </div>

            <form class="glass-panel rounded-2xl p-5 md:p-7" @submit.prevent="submit">
                <div class="grid gap-6 xl:grid-cols-12">
                    <div class="space-y-5 xl:col-span-7">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="title">Title</label>
                            <input id="title" v-model="form.title" type="text" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                            <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="description">Description</label>
                            <textarea id="description" v-model="form.description" rows="8" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required />
                            <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="price">Price</label>
                                <input id="price" v-model="form.price" type="number" min="0" step="0.01" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                                <p v-if="form.errors.price" class="mt-1 text-xs text-rose-600">{{ form.errors.price }}</p>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="currency">Currency</label>
                                <select id="currency" v-model="form.currency" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                                    <option value="PHP">Philippine Peso (PHP)</option>
                                    <option value="USD">US Dollar (USD)</option>
                                </select>
                                <p v-if="form.errors.currency" class="mt-1 text-xs text-rose-600">{{ form.errors.currency }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="condition">Condition</label>
                            <input id="condition" v-model="form.condition" type="text" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" required>
                            <p v-if="form.errors.condition" class="mt-1 text-xs text-rose-600">{{ form.errors.condition }}</p>
                        </div>
                    </div>

                    <div class="space-y-5 xl:col-span-5">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200" for="images">Product Images</label>
                            <input ref="fileInput" id="images" type="file" accept="image/png,image/jpeg,image/jpg,image/webp" class="hidden" multiple @change="onImageSelected">
                            <div
                                class="rounded-xl border-2 border-dashed p-5 transition"
                                :class="isDragging ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-900/20' : 'border-slate-300 dark:border-slate-700'"
                                @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="onDrop"
                            >
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200">Drag and drop replacement images here</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">or click to browse (up to 8 images). Uploading new images replaces the current gallery.</p>
                                <button type="button" class="mt-3 inline-flex items-center rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700" @click="fileInput?.click()">Choose Images</button>
                            </div>
                            <p v-if="form.errors.images" class="mt-1 text-xs text-rose-600">{{ form.errors.images }}</p>
                            <p v-if="form.errors['images.0']" class="mt-1 text-xs text-rose-600">{{ form.errors['images.0'] }}</p>

                            <div v-if="previews.length" class="mt-3">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">New uploads</p>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    <div v-for="(preview, index) in previews" :key="`${preview.name}-${index}`" class="relative">
                                        <img :src="preview.url" :alt="preview.name" class="h-28 w-full rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700">
                                        <button type="button" class="absolute right-1 top-1 rounded-md bg-black/70 px-2 py-1 text-xs font-medium text-white" @click="removeImage(index)">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <div v-if="!previews.length && existingImages.length" class="mt-3">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Current gallery</p>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    <img v-for="(image, index) in existingImages" :key="`existing-${index}`" :src="image" alt="Current product image" class="h-28 w-full rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700">
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-1">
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
                    </div>
                </div>

                <div class="mt-6 flex flex-col items-stretch gap-3 border-t border-slate-200 pt-4 dark:border-slate-700 sm:flex-row sm:items-center">
                    <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700" :disabled="form.processing">
                        {{ form.processing ? 'Saving...' : 'Update Product' }}
                    </button>
                    <Link :href="productViewHref" class="text-center text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-slate-100 sm:text-left">Cancel</Link>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
