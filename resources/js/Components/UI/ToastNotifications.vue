<script setup>
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const page = usePage();
const toasts = ref([]);
let toastId = 0;
let lastFlashSignature = '';

const addToast = (type, message, timeout = 3600) => {
    const text = String(message || '').trim();
    if (!text) {
        return;
    }

    const id = ++toastId;
    toasts.value.push({ id, type, message: text });

    if (timeout > 0) {
        setTimeout(() => {
            removeToast(id);
        }, timeout);
    }
};

const removeToast = (id) => {
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
};

const flashWatcher = () => {
    const flash = page.props.flash || {};
    const signature = JSON.stringify({
        success: flash.success || '',
        error: flash.error || '',
        info: flash.info || '',
    });

    if (signature === lastFlashSignature) {
        return;
    }

    lastFlashSignature = signature;

    if (flash.success) {
        addToast('success', flash.success);
    }

    if (flash.error) {
        addToast('error', flash.error, 5000);
    }

    if (flash.info) {
        addToast('info', flash.info);
    }
};

watch(() => page.props.flash, flashWatcher, { immediate: true, deep: true });

const onToastEvent = (event) => {
    const type = event?.detail?.type || 'info';
    const message = event?.detail?.message || '';
    const timeout = Number(event?.detail?.timeout || 3600);

    addToast(type, message, timeout);
};

onMounted(() => {
    window.addEventListener('app:toast', onToastEvent);
});

onBeforeUnmount(() => {
    window.removeEventListener('app:toast', onToastEvent);
});
</script>

<template>
    <div class="pointer-events-none fixed right-4 top-4 z-[70] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-2">
        <TransitionGroup
            enter-active-class="transform-gpu transition duration-300 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transform-gpu transition duration-200 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-2 opacity-0"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto rounded-2xl border px-4 py-3 shadow-lg backdrop-blur"
                :class="toast.type === 'success'
                    ? 'border-emerald-300 bg-emerald-50/95 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-900/80 dark:text-emerald-100'
                    : toast.type === 'error'
                        ? 'border-rose-300 bg-rose-50/95 text-rose-900 dark:border-rose-700 dark:bg-rose-900/80 dark:text-rose-100'
                        : 'border-amber-300 bg-amber-50/95 text-amber-900 dark:border-amber-700 dark:bg-amber-900/80 dark:text-amber-100'"
            >
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 h-2 w-2 rounded-full"
                        :class="toast.type === 'success'
                            ? 'bg-emerald-500'
                            : toast.type === 'error'
                                ? 'bg-rose-500'
                                : 'bg-amber-500'" />
                    <p class="flex-1 text-sm font-medium leading-5">{{ toast.message }}</p>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-current/70 transition hover:bg-black/5 hover:text-current dark:hover:bg-white/10"
                        @click="removeToast(toast.id)"
                    >
                        <span class="sr-only">Dismiss notification</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M6 18 18 6M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            </div>
        </TransitionGroup>
    </div>
</template>
