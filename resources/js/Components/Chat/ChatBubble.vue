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
                {{ message.text }}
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
