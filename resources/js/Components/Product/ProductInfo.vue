<template>
    <section class="glass-panel relative rounded-2xl p-5 md:p-8">
        <div class="grid gap-6 lg:grid-cols-[1.2fr_1fr] lg:items-start">
            <div>
                <div class="flex items-start gap-3">
                    <div v-if="$slots.leadingAction" class="shrink-0 pt-1">
                        <slot name="leadingAction" />
                    </div>

                    <button type="button" class="block min-w-0 flex-1" @click="openPreview">
                        <img class="rounded-2xl w-full h-72 sm:h-80 lg:h-[28rem] object-cover" :src="selectedImage" :alt="product.name">
                    </button>
                </div>

                <div v-if="galleryImages.length > 1" class="mt-3 grid grid-cols-4 gap-2">
                    <button
                        v-for="(image, index) in galleryImages"
                        :key="`gallery-${index}`"
                        type="button"
                        class="overflow-hidden rounded-lg ring-2 transition"
                        :class="selectedImage === image ? 'ring-emerald-500' : 'ring-transparent hover:ring-slate-300 dark:hover:ring-slate-700'"
                        @click="selectedImage = image"
                    >
                        <img :src="image" :alt="`${product.name} image ${index + 1}`" class="h-16 w-full object-cover">
                    </button>
                </div>
            </div>
            <div>
                <div class="flex items-start justify-between gap-3">
                    <span class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-900/40 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                        Featured Product
                    </span>

                    <div v-if="$slots.topActions" class="absolute right-5 top-5 z-20 lg:static lg:w-auto lg:shrink-0">
                        <slot name="topActions" />
                    </div>
                </div>

                <h1 class="mt-4 text-2xl md:text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">{{ product.name }}</h1>
                <p class="mt-3 text-slate-600 dark:text-slate-300 leading-relaxed">{{ product.description }}</p>
                <div class="mt-6 text-3xl font-bold text-slate-900 dark:text-slate-100">{{ formattedPrice }}</div>

                <div v-if="$slots.actions" class="mt-6">
                    <slot name="actions" />
                </div>
            </div>
        </div>

    </section>

    <Teleport to="body">
        <div
            v-if="isPreviewOpen"
            class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-950/92 p-4"
            @click.self="closePreview"
        >
            <button
                type="button"
                class="absolute right-4 top-4 rounded-lg bg-slate-800/80 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700"
                @click="closePreview"
            >
                Close
            </button>

            <button
                v-if="galleryImages.length > 1"
                type="button"
                class="absolute left-4 top-1/2 -translate-y-1/2 rounded-full bg-slate-800/80 p-3 text-white hover:bg-slate-700"
                @click="showPreviousImage"
            >
                Prev
            </button>

            <img
                :src="galleryImages[previewIndex]"
                :alt="`${product.name} preview`"
                class="max-h-[85vh] w-auto max-w-[92vw] rounded-xl object-contain"
            >

            <button
                v-if="galleryImages.length > 1"
                type="button"
                class="absolute right-4 top-1/2 -translate-y-1/2 rounded-full bg-slate-800/80 p-3 text-white hover:bg-slate-700"
                @click="showNextImage"
            >
                Next
            </button>
        </div>
    </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    currency: {
        type: String,
        default: 'PHP',
    },
    locale: {
        type: String,
        default: 'en-US',
    },
});

const formattedPrice = computed(() => {
    const currency = String(props.product.currency || props.currency || 'PHP').toUpperCase();
    return new Intl.NumberFormat(props.locale, {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(Number(props.product.price || 0));
});

const galleryImages = computed(() => {
    if (Array.isArray(props.product.images) && props.product.images.length > 0) {
        return props.product.images;
    }

    return [props.product.image];
});

const selectedImage = ref(galleryImages.value[0]);
const isPreviewOpen = ref(false);
const previewIndex = ref(0);

const syncBodyScrollLock = (isLocked) => {
    document.body.style.overflow = isLocked ? 'hidden' : '';
};

watch(galleryImages, (nextImages) => {
    selectedImage.value = nextImages[0];
    previewIndex.value = 0;
});

watch(isPreviewOpen, (isOpen) => {
    syncBodyScrollLock(isOpen);
});

const openPreview = () => {
    const activeIndex = galleryImages.value.findIndex((image) => image === selectedImage.value);
    previewIndex.value = activeIndex >= 0 ? activeIndex : 0;
    isPreviewOpen.value = true;
};

const closePreview = () => {
    isPreviewOpen.value = false;
};

const showPreviousImage = () => {
    const total = galleryImages.value.length;
    previewIndex.value = (previewIndex.value - 1 + total) % total;
    selectedImage.value = galleryImages.value[previewIndex.value];
};

const showNextImage = () => {
    const total = galleryImages.value.length;
    previewIndex.value = (previewIndex.value + 1) % total;
    selectedImage.value = galleryImages.value[previewIndex.value];
};

const handleKeyDown = (event) => {
    if (!isPreviewOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        closePreview();
    }

    if (event.key === 'ArrowLeft' && galleryImages.value.length > 1) {
        showPreviousImage();
    }

    if (event.key === 'ArrowRight' && galleryImages.value.length > 1) {
        showNextImage();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
    syncBodyScrollLock(false);
    window.removeEventListener('keydown', handleKeyDown);
});
</script>

