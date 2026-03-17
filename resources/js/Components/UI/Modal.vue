<script setup>
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'medium',
    },
    title: {
        type: String,
        default: '',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
    showCloseButton: {
        type: Boolean,
        default: true,
    },
    showIcon: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);

const mappedWidth = computed(() => {
    return {
        small: 'max-w-md',
        medium: 'max-w-2xl',
        large: 'max-w-4xl',
        extralarge: 'max-w-7xl',
    }[String(props.size || 'medium').toLowerCase()] || 'max-w-2xl';
});

const close = () => {
    emit('close');
};

const onEscape = (event) => {
    if (event.key === 'Escape' && props.show && props.closeable) {
        close();
    }
};

watch(() => props.show, (visible) => {
    document.body.style.overflow = visible ? 'hidden' : '';
});

onMounted(() => {
    window.addEventListener('keydown', onEscape);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onEscape);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-[200] flex items-center justify-center p-4"
            >
                <div
                    class="absolute inset-0 bg-black/70"
                    @click="closeable ? close() : null"
                />

                <div
                    class="relative z-10 max-h-[calc(100vh-2rem)] w-full overflow-y-auto rounded-2xl border border-slate-700 bg-slate-900 p-5 text-slate-100 shadow-2xl sm:p-6"
                    :class="mappedWidth"
                >
                    <button
                        v-if="showCloseButton"
                        type="button"
                        class="absolute right-4 top-4 rounded-lg p-1 text-slate-400 transition hover:bg-slate-800 hover:text-slate-200"
                        @click="close"
                    >
                        <span class="sr-only">Close modal</span>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M6 18 18 6M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </button>

                    <div v-if="showIcon" class="mb-4 flex justify-center">
                        <slot name="icon">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-slate-500">
                                <svg class="h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 8v5m0 3h.01M4.93 19h14.14c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.2 16c-.77 1.33.19 3 1.73 3Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </slot>
                    </div>

                    <h3 v-if="title" class="text-center text-xl font-semibold text-slate-100 sm:text-2xl">{{ title }}</h3>

                    <div class="mt-4 text-center text-base text-slate-300 sm:text-lg">
                        <slot />
                    </div>

                    <div v-if="$slots.footer" class="mt-8 flex flex-wrap justify-center gap-3">
                        <slot name="footer" />
                    </div>
                    <div v-else class="mt-8 flex justify-center">
                        <SecondaryButton @click="close">Close</SecondaryButton>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
