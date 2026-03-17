<template>
    <article class="flex items-end gap-2.5" :class="isMine ? 'justify-end' : 'justify-start'">
        <img
            v-if="!isMine"
            class="w-8 h-8 rounded-full"
            :src="message.avatar || fallbackAvatar"
            :alt="`${message.senderName} avatar`"
        >

        <div class="max-w-[75%]">
            <div class="mb-1 flex items-center gap-2" :class="isMine ? 'justify-end' : 'justify-start'">
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ message.senderName }}</span>
                <span class="text-xs text-slate-400 dark:text-slate-500">{{ formattedTime }}</span>
            </div>

            <div class="flex items-start gap-2" :class="isMine ? 'justify-end' : 'justify-start'">
                <div
                    class="inline-block max-w-full rounded-2xl px-4 py-3 text-sm shadow-sm"
                    :class="isMine ? 'bg-emerald-600 text-white rounded-br-sm' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-bl-sm'"
                >
                    <p v-if="message.text">{{ message.text }}</p>

                    <div v-if="message.attachments?.length" class="mt-2 space-y-2">
                        <div v-for="attachment in message.attachments" :key="attachment.id" class="rounded-lg border px-2.5 py-2" :class="isMine ? 'border-emerald-300/40 bg-emerald-500/10' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50'">
                            <img
                                v-if="attachment.isImage"
                                :src="attachment.url"
                                :alt="attachment.name"
                                class="max-h-52 w-full rounded-md object-cover"
                                loading="lazy"
                            >
                            <a
                                v-else
                                :href="attachment.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 text-xs font-medium underline"
                            >
                                <span>{{ attachment.name }}</span>
                                <span class="opacity-70">{{ attachment.sizeKb }} KB</span>
                            </a>
                        </div>
                    </div>
                </div>

                <details class="relative">
                    <summary class="list-none cursor-pointer rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800">
                        <span class="sr-only">Message actions</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 5.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z" fill="currentColor"/>
                        </svg>
                    </summary>
                    <div class="absolute z-10 mt-1 w-36 overflow-hidden rounded-xl border border-slate-200 bg-white text-xs shadow-lg dark:border-slate-700 dark:bg-slate-900" :class="isMine ? 'right-0' : 'left-0'">
                        <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('reply')">Reply</button>
                        <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('forward')">Forward</button>
                        <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('copy')">Copy</button>
                        <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('report')">Report</button>
                        <button type="button" class="block w-full px-3 py-2 text-left text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30" @click="emitAction('delete')">Delete</button>
                    </div>
                </details>
            </div>

            <div class="mt-1 flex items-center gap-2" :class="isMine ? 'justify-end' : 'justify-start'">
                <p class="text-xs text-slate-400 dark:text-slate-500">{{ normalizeStatus(message.status) }}</p>
                <button
                    v-if="isMine && normalizeStatus(message.status) === 'Failed to send'"
                    type="button"
                    class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300"
                    @click="emit('retry', message.id)"
                >
                    Retry
                </button>
            </div>
        </div>

        <img
            v-if="isMine"
            class="w-8 h-8 rounded-full"
            :src="message.avatar || fallbackAvatar"
            :alt="`${message.senderName} avatar`"
        >
    </article>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    message: {
        type: Object,
        required: true,
    },
    currentUserId: {
        type: [Number, String],
        required: true,
    },
    fallbackAvatar: {
        type: String,
        default: '/images/avatar-default.svg',
    },
    timeLocale: {
        type: String,
        default: 'en-US',
    },
});
const emit = defineEmits(['action', 'retry']);

const isMine = computed(() => String(props.message.senderId) === String(props.currentUserId));

const formattedTime = computed(() => {
    if (!props.message.createdAt) {
        return '';
    }

    const date = new Date(props.message.createdAt);
    return new Intl.DateTimeFormat(props.timeLocale, {
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
});

const normalizeStatus = (value) => {
    const status = String(value || 'Delivered');

    if (status === 'Failed') {
        return 'Failed to send';
    }

    return status;
};

const emitAction = (action) => {
    emit('action', {
        action,
        message: props.message,
    });
};
</script>
