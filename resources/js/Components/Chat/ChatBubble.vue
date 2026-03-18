<template>
    <div class="w-full" :class="isGroupStart ? 'mt-4' : 'mt-1'">
        <div v-if="showTimeDivider" class="my-4 flex justify-center">
            <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500">{{ formattedDividerTime }}</span>
        </div>

        <article class="group flex items-end gap-2.5" :class="isMine ? 'justify-end' : 'justify-start'">
            <div v-if="!isMine" class="h-8 w-8 shrink-0">
                <img
                    v-if="isGroupEnd"
                    class="h-8 w-8 rounded-full"
                    :src="message.avatar || fallbackAvatar"
                    :alt="`${message.senderName} avatar`"
                >
            </div>

            <div class="max-w-[75%]">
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

                <div v-if="message.repliedMessage" class="mb-1.5 flex max-w-full" :class="isMine ? 'justify-end' : 'justify-start'">
                    <div
                        class="inline-block w-max max-w-full px-3 py-2 text-left shadow-sm"
                        :class="isMine
                            ? 'rounded-2xl rounded-br-md bg-emerald-700/35 text-emerald-50/95 ring-1 ring-emerald-300/20'
                            : 'rounded-2xl rounded-bl-md bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-slate-800/85 dark:text-slate-200 dark:ring-slate-700'"
                    >
                        <p class="whitespace-pre-wrap break-words [overflow-wrap:anywhere] text-xs leading-4" :class="isMine ? 'text-emerald-50/90' : 'text-slate-600 dark:text-slate-300'">
                            {{ repliedExcerpt }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2" :class="isMine ? 'justify-end' : 'justify-start'">
                    <span
                        v-if="isMine"
                        class="text-[10px] text-slate-400 opacity-0 transition-opacity duration-150 group-hover:opacity-100 dark:text-slate-500"
                    >
                        {{ formattedTime }}
                    </span>

                    <div class="flex items-center gap-2" :class="isMine ? 'flex-row-reverse' : 'flex-row'">
                        <div
                            class="relative inline-block max-w-full px-4 py-3 text-sm shadow-sm"
                            :class="bubbleClass"
                        >
                            <p v-if="message.text" class="whitespace-pre-wrap break-words [overflow-wrap:anywhere] leading-5">{{ message.text }}</p>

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

                            <span
                                v-if="reactionEmoji"
                                class="absolute -bottom-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full border border-slate-200 bg-white px-1 text-xs shadow-sm dark:border-slate-700 dark:bg-slate-900"
                                :class="isMine ? '-right-1.5' : '-left-1.5'"
                            >
                                {{ reactionEmoji }}
                            </span>
                        </div>

                        <div class="relative flex shrink-0 items-center gap-1 transition duration-150" :class="menuOpen || emojiPickerOpen ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'">
                            <div
                                v-if="emojiPickerOpen"
                                ref="emojiPickerRef"
                                class="absolute bottom-full z-30 mb-2 rounded-full border border-slate-200 bg-white px-1.5 py-1 shadow-lg dark:border-slate-700 dark:bg-slate-900"
                                :class="isMine ? 'right-0' : 'left-0'"
                            >
                                <div class="flex items-center gap-1">
                                    <button
                                        v-for="emoji in quickEmojis"
                                        :key="emoji"
                                        type="button"
                                        class="rounded-full px-1.5 py-0.5 text-base transition hover:scale-110"
                                        @click.stop="selectEmoji(emoji)"
                                    >
                                        <span class="sr-only">React with {{ emoji }}</span>
                                        {{ emoji }}
                                    </button>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="list-none cursor-pointer rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                                @click.stop="emitAction('reply')"
                            >
                                <span class="sr-only">Quick reply</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M10 7 4 12l6 5m-5-5h12a4 4 0 0 1 4 4v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>

                            <button
                                ref="emojiButtonRef"
                                type="button"
                                class="list-none cursor-pointer rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                                @click.stop="toggleEmojiPicker"
                            >
                                <span class="sr-only">Quick emoji</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                                    <path d="M8.5 14.5a4.2 4.2 0 0 0 7 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                    <circle cx="9" cy="10" r="1" fill="currentColor"/>
                                    <circle cx="15" cy="10" r="1" fill="currentColor"/>
                                </svg>
                            </button>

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
                    </div>

                    <span
                        v-if="!isMine"
                        class="text-[10px] text-slate-400 opacity-0 transition-opacity duration-150 group-hover:opacity-100 dark:text-slate-500"
                    >
                        {{ formattedTime }}
                    </span>
                </div>

                <div v-if="isLatest && isMine" class="mt-0.5 text-right">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ latestStatusLabel }}</p>
                    <button
                        v-if="latestStatusLabel === 'Failed to send'"
                        type="button"
                        class="mt-1 rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300"
                        @click="emit('retry', message.id)"
                    >
                        Retry
                    </button>
                </div>
            </div>

        </article>
    </div>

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
    isGroupStart: {
        type: Boolean,
        default: true,
    },
    isGroupEnd: {
        type: Boolean,
        default: true,
    },
    showTimeDivider: {
        type: Boolean,
        default: false,
    },
    isLatest: {
        type: Boolean,
        default: false,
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
const emojiButtonRef = ref(null);
const menuRef = ref(null);
const emojiPickerRef = ref(null);
const menuOpen = ref(false);
const emojiPickerOpen = ref(false);
const menuStyle = ref({ top: '0px', left: '0px' });
const quickEmojis = ['❤️', '😂', '😮', '😢', '😡', '👍'];

const isMine = computed(() => String(props.message.senderId) === String(props.currentUserId));

const bubbleClass = computed(() => {
    if (isMine.value) {
        return props.isGroupEnd
            ? 'rounded-2xl rounded-br-sm bg-emerald-600 text-white'
            : 'rounded-2xl rounded-br-md bg-emerald-600 text-white';
    }

    return props.isGroupEnd
        ? 'rounded-2xl rounded-bl-sm border border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200'
        : 'rounded-2xl rounded-bl-md border border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
});

const repliedLabel = computed(() => {
    if (!props.message.repliedMessage) {
        return '';
    }

    const senderId = String(props.message.senderId);
    const repliedId = String(props.message.repliedMessage.senderId);
    const myId = String(props.currentUserId);
    const repliedName = String(props.message.repliedMessage.senderName || '').trim().toLowerCase();
    const isReplyToSelf = (repliedId === myId) || (senderId === myId && repliedName === 'you');

    if (senderId === myId) {
        if (isReplyToSelf) {
            return 'You replied to yourself';
        }

        return `You replied to ${props.message.repliedMessage.senderName}`;
    }

    if (repliedId === myId) {
        return `${props.message.senderName} replied to you`;
    }

    if (senderId === repliedId) {
        return `${props.message.senderName} replied to themself`;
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

const reactionEmoji = computed(() => {
    const direct = String(props.message.reactionEmoji || '').trim();
    if (direct) {
        return direct;
    }

    const nested = String(props.message.reaction?.emoji || '').trim();
    if (nested) {
        return nested;
    }

    const list = Array.isArray(props.message.reactions) ? props.message.reactions : [];
    const first = String(list[0]?.emoji || '').trim();
    return first;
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

const formattedDividerTime = computed(() => {
    if (!props.message.createdAt) {
        return '';
    }

    const date = new Date(props.message.createdAt);
    return new Intl.DateTimeFormat(props.timeLocale, {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
});

const messageAgeLabel = computed(() => {
    if (!props.message.createdAt) {
        return 'just now';
    }

    const now = Date.now();
    const at = new Date(props.message.createdAt).getTime();
    const diff = Math.max(0, now - at);
    const minute = 60 * 1000;
    const hour = 60 * minute;
    const day = 24 * hour;

    if (diff < minute) {
        return 'just now';
    }

    if (diff < hour) {
        return `${Math.floor(diff / minute)}m ago`;
    }

    if (diff < day) {
        return `${Math.floor(diff / hour)}h ago`;
    }

    return `${Math.floor(diff / day)}d ago`;
});

const normalizeStatus = (value) => {
    const raw = String(value || 'Delivered').trim().toLowerCase();

    if (raw === 'failed') {
        return 'Failed to send';
    }

    if (raw === 'sent') {
        return 'Sent';
    }

    if (raw === 'seen' || raw === 'read') {
        return 'Seen';
    }

    if (raw === 'delivered') {
        return 'Delivered';
    }

    return String(value || 'Delivered');
};

const latestStatusLabel = computed(() => {
    const status = normalizeStatus(props.message.status);
    if (status === 'Sent') {
        return `Sent ${messageAgeLabel.value}`;
    }

    return status;
});

const emitAction = (action, meta = {}) => {
    emit('action', {
        action,
        message: props.message,
        ...meta,
    });

    closeEmojiPicker();
    closeMenu();
};

const selectEmoji = (emoji) => {
    emitAction('react', { emoji });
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
    closeEmojiPicker();
    menuOpen.value = true;
    await positionMenu();
};

const closeMenu = () => {
    menuOpen.value = false;
};

const openEmojiPicker = () => {
    closeMenu();
    emojiPickerOpen.value = true;
};

const closeEmojiPicker = () => {
    emojiPickerOpen.value = false;
};

const toggleEmojiPicker = () => {
    if (emojiPickerOpen.value) {
        closeEmojiPicker();
        return;
    }

    openEmojiPicker();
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
    const inMenu = Boolean(menuRef.value?.contains(target));
    const onMenuButton = Boolean(actionButtonRef.value?.contains(target));
    const inEmojiPicker = Boolean(emojiPickerRef.value?.contains(target));
    const onEmojiButton = Boolean(emojiButtonRef.value?.contains(target));

    if (menuOpen.value && !inMenu && !onMenuButton) {
        closeMenu();
    }

    if (emojiPickerOpen.value && !inEmojiPicker && !onEmojiButton) {
        closeEmojiPicker();
    }
};

const onEscape = (event) => {
    if (event.key === 'Escape') {
        closeEmojiPicker();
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
