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
                v-if="message.repliedMessage"
                class="mb-1 flex items-center gap-1.5 text-[11px]"
                :class="isMine ? 'justify-end text-emerald-200/90 dark:text-emerald-300/90' : 'justify-start text-slate-500 dark:text-slate-400'"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 7 4 12l6 5m-5-5h12a4 4 0 0 1 4 4v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ repliedLabel }}</span>
            </div>

            <div class="flex items-start gap-2" :class="isMine ? 'justify-end flex-row-reverse' : 'justify-start'">
                <div class="max-w-full">
                    <div v-if="message.repliedMessage" class="mb-1.5 flex" :class="isMine ? 'justify-end' : 'justify-start'">
                        <div
                            class="inline-block w-auto max-w-[85%] px-3 py-2 text-left shadow-sm"
                            :class="isMine
                                ? 'rounded-2xl rounded-br-md bg-emerald-700/35 text-emerald-50/95 ring-1 ring-emerald-300/20'
                                : 'rounded-2xl rounded-bl-md bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-slate-800/85 dark:text-slate-200 dark:ring-slate-700'"
                        >
                            <p class="whitespace-normal break-words text-xs leading-4" :class="isMine ? 'text-emerald-50/90' : 'text-slate-600 dark:text-slate-300'">
                                {{ repliedExcerpt }}
                            </p>
                        </div>
                    </div>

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
                </div>

                <div class="relative">
                    <button
                        ref="actionButtonRef"
                        type="button"
                        class="list-none cursor-pointer rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                        @click.stop="toggleMenu"
                    >
                        <span class="sr-only">Message actions</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 5.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z" fill="currentColor"/>
                        </svg>
                    </button>
                </div>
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

    <Teleport to="body">
        <div
            v-if="menuOpen"
            ref="menuRef"
            class="fixed z-50 w-36 overflow-hidden rounded-xl border border-slate-200 bg-white text-xs shadow-lg dark:border-slate-700 dark:bg-slate-900"
            :style="menuStyle"
        >
            <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('reply')">Reply</button>
            <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('forward')">Forward</button>
            <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('copy')">Copy</button>
            <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800" @click="emitAction('report')">Report</button>
            <button type="button" class="block w-full px-3 py-2 text-left text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30" @click="emitAction('delete')">Delete</button>
        </div>
    </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';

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
const actionButtonRef = ref(null);
const menuRef = ref(null);
const menuOpen = ref(false);
const menuStyle = ref({ top: '0px', left: '0px' });

const isMine = computed(() => String(props.message.senderId) === String(props.currentUserId));

const repliedLabel = computed(() => {
    if (!props.message.repliedMessage) {
        return '';
    }

    if (isMine.value) {
        return `You replied to ${props.message.repliedMessage.senderName}`;
    }

    return `${props.message.senderName} replied to ${props.message.repliedMessage.senderName}`;
});

const repliedExcerpt = computed(() => {
    const replied = props.message.repliedMessage;
    if (!replied) {
        return '';
    }

    const text = String(replied.text || '').replace(/\s+/g, ' ').trim();
    if (text) {
        if (text.length <= 120) {
            return text;
        }

        return `${text.slice(0, 120)}...`;
    }

    return replied.hasAttachments ? 'Attachment' : 'Message';
});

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

    closeMenu();
};

const positionMenu = async () => {
    if (!actionButtonRef.value) {
        return;
    }

    const buttonRect = actionButtonRef.value.getBoundingClientRect();
    const menuWidth = 144;
    const gap = 8;

    let left = isMine.value ? buttonRect.left : buttonRect.right - menuWidth;
    left = Math.max(8, Math.min(left, window.innerWidth - menuWidth - 8));

    let top = buttonRect.bottom + gap;
    menuStyle.value = {
        top: `${top}px`,
        left: `${left}px`,
    };

    await nextTick();

    const menuHeight = menuRef.value?.offsetHeight || 200;
    const spaceBelow = window.innerHeight - buttonRect.bottom;
    const shouldOpenUpward = spaceBelow < menuHeight + 12;

    if (shouldOpenUpward) {
        top = Math.max(8, buttonRect.top - menuHeight - gap);
        menuStyle.value = {
            top: `${top}px`,
            left: `${left}px`,
        };
    }
};

const openMenu = async () => {
    menuOpen.value = true;
    await positionMenu();
};

const closeMenu = () => {
    menuOpen.value = false;
};

const toggleMenu = async () => {
    if (menuOpen.value) {
        closeMenu();
        return;
    }

    await openMenu();
};

const onDocumentMouseDown = (event) => {
    const target = event.target;
    if (!menuOpen.value) {
        return;
    }

    if (menuRef.value?.contains(target) || actionButtonRef.value?.contains(target)) {
        return;
    }

    closeMenu();
};

const onEscape = (event) => {
    if (event.key === 'Escape') {
        closeMenu();
    }
};

document.addEventListener('mousedown', onDocumentMouseDown);
document.addEventListener('keydown', onEscape);

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onDocumentMouseDown);
    document.removeEventListener('keydown', onEscape);
});
</script>
