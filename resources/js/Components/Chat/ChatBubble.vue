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

            <div
                class="rounded-2xl px-4 py-3 text-sm shadow-sm"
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

            <p class="mt-1 text-xs text-slate-400 dark:text-slate-500" :class="isMine ? 'text-right' : 'text-left'">{{ message.status || 'Delivered' }}</p>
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
</script>
