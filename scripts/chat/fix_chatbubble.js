const fs = require('fs');
let cb = fs.readFileSync('resources/js/Components/Chat/ChatBubble.vue', 'utf8');

// 1. Add Props
cb = cb.replace('currentUserId: {',
\isGroupStart: {
        type: Boolean,
        default: true
    },
    isGroupEnd: {
        type: Boolean,
        default: true
    },
    isLatest: {
        type: Boolean,
        default: true
    },
    showTimeDivider: {
        type: Boolean,
        default: false
    },
    currentUserId: {\);

// 2. Adjust avatar
cb = cb.replace(\<img
            v-if="!isMine"
            class="w-8 h-8 rounded-full"
            :src="message.avatar || fallbackAvatar"
            :alt="\\ avatar\"
        >\,
    \<div v-if="!isMine" class="w-8 flex-shrink-0">
            <img
                v-if="isGroupEnd"
                class="w-8 h-8 rounded-full"
                :src="message.avatar || fallbackAvatar"
                :alt="\\ avatar\"
            >
        </div>\);
        
cb = cb.replace(\<img
            v-if="isMine"
            class="w-8 h-8 rounded-full"
            :src="message.avatar || fallbackAvatar"
            :alt="\\ avatar\"
        >\,
    \<div v-if="isMine" class="w-8 flex-shrink-0">
            <img
                v-if="isGroupEnd"
                class="w-8 h-8 rounded-full"
                :src="message.avatar || fallbackAvatar"
                :alt="\\ avatar\"
            >
        </div>\);

// 3. Remove inline time from the top of the bubble
cb = cb.replace(\        <div class="max-w-[75%]">
            <div class="mb-1 flex items-center" :class="isMine ? 'justify-end' : 'justify-start'">
                <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ formattedTime }}</span>
            </div>\,
    \        
        <!-- Hover timestamp left for mine -->
        <div v-if="isMine" class="opacity-0 group-hover:opacity-100 flex items-center px-1 transition-opacity duration-200">
            <span class="text-[10px] text-slate-400 dark:text-slate-500 whitespace-nowrap">{{ formattedTime }}</span>
        </div>

        <div class="max-w-[75%] flex flex-col pt-0">\);

// 4. Update group template wrapper
cb = cb.replace(\<template>
    <article class="flex items-end gap-2.5" :class="isMine ? 'justify-end' : 'justify-start'">\,
\<template>
    <div class="flex flex-col w-full" :class="isGroupStart ? 'mt-4' : 'mt-[2px]'">
        <div v-if="showTimeDivider" class="my-4 flex justify-center">
            <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500">{{ formattedDividerTime }}</span>
        </div>
        
    <article class="group flex items-end gap-2.5" :class="isMine ? 'justify-end' : 'justify-start'">\);

// 5. Add close tag for <div class="flex flex-col w-full"...> before teleport
cb = cb.replace(\    </article>

    <Teleport to="body">\,
\        <!-- Hover timestamp right for theirs -->
        <div v-if="!isMine" class="opacity-0 group-hover:opacity-100 flex items-center px-1 transition-opacity duration-200">
            <span class="text-[10px] text-slate-400 dark:text-slate-500 whitespace-nowrap">{{ formattedTime }}</span>
        </div>
    </article>
    
    <!-- Status message only on latest -->
    <div v-if="isLatest && isMine" class="mt-1 flex items-center gap-2 pr-11" :class="isMine ? 'justify-end' : 'justify-start'">
        <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ normalizeStatus(message.status) }}</p>
        <button
            v-if="normalizeStatus(message.status) === 'Failed to send'"
            type="button"
            class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-200"
            @click="emit('retry', message.id)"
        >
            Retry
        </button>
    </div>
    </div>

    <Teleport to="body">\);
    
// Remove old status text block since we moved it above
cb = cb.replace(\<div class="mt-1 flex items-center gap-2" :class="isMine ? 'justify-end' : 'justify-start'">
                <p class="text-xs text-slate-400 dark:text-slate-500">{{ normalizeStatus(message.status) }}</p>
                <button
                    v-if="isMine && normalizeStatus(message.status) === 'Failed to send'"
                    type="button"
                    class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300"
                    @click="emit('retry', message.id)"
                >
                    Retry
                </button>
            </div>\, '');
            
// Define formattedDividerTime
const computedDividerTime = \
const formattedDividerTime = computed(() => {
    if (!props.message.createdAt) return '';
    const date = new Date(props.message.createdAt);
    return new Intl.DateTimeFormat(props.timeLocale, {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
});
\;
cb = cb.replace('const formattedTime = computed', computedDividerTime + 'const formattedTime = computed');

fs.writeFileSync('resources/js/Components/Chat/ChatBubble.vue', cb, 'utf8');
