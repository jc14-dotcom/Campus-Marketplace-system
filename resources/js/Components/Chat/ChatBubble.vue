<template>
    <div class="w-full" :class="[
        isGroupStart ? 'mt-4' : 'mt-1',
        hasReactions ? 'mb-5' : ''
    ]">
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
                    :class="isMine ? 'justify-end text-emerald-500/90 dark:text-emerald-300/90' : 'justify-start text-slate-500 dark:text-slate-400'"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 7 4 12l6 5m-5-5h12a4 4 0 0 1 4 4v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>{{ repliedLabel }}</span>
                </div>

                <div v-if="message.repliedMessage" class="mb-0.5 flex max-w-full" :class="isMine ? 'justify-end' : 'justify-start'">
                    <button
                        type="button"
                        class="relative z-0 inline-block w-max max-w-[88%] px-3 py-2 text-left"
                        :disabled="!message.replyToMessageId"
                        :class="isMine
                            ? 'mr-3 rounded-2xl rounded-br-lg bg-emerald-100 text-emerald-900/80 ring-1 ring-emerald-300/70 dark:bg-emerald-900/45 dark:text-emerald-100 dark:ring-emerald-500/35'
                            : 'ml-3 rounded-2xl rounded-bl-lg bg-slate-200/85 text-slate-700 ring-1 ring-slate-300/85 dark:bg-slate-800/90 dark:text-slate-100 dark:ring-slate-600/90'"
                        @click.stop="jumpToReplyTarget"
                    >
                        <div class="flex items-center gap-2">
                            <img
                                v-if="repliedAttachmentPreview?.isImage"
                                :src="repliedAttachmentPreview.url"
                                :alt="repliedAttachmentPreview.name || 'Attachment preview'"
                                class="h-9 w-9 rounded-md object-cover"
                            >
                            <div
                                v-else-if="message.repliedMessage?.hasAttachments"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-md"
                                :class="isMine ? 'bg-emerald-200/80 text-emerald-700 dark:bg-emerald-800/70 dark:text-emerald-100' : 'bg-slate-300/70 text-slate-700 dark:bg-slate-700 dark:text-slate-100'"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v6h6" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                            </div>

                            <p class="whitespace-pre-wrap break-words [overflow-wrap:anywhere] text-xs leading-4" :class="isMine ? 'text-emerald-900/75 dark:text-emerald-100' : 'text-slate-600 dark:text-slate-100'">
                                {{ repliedExcerpt }}
                            </p>
                        </div>
                    </button>
                </div>

                <div class="relative z-10 flex items-center gap-2" :class="[
                    isMine ? 'justify-end' : 'justify-start',
                    message.repliedMessage ? '-mt-1.5' : ''
                ]">
                    <span
                        v-if="isMine"
                        class="text-[10px] text-slate-400 opacity-0 transition-opacity duration-150 group-hover:opacity-100 dark:text-slate-500"
                    >
                        {{ formattedTime }}
                    </span>

                    <div class="flex items-center gap-2" :class="isMine ? 'flex-row-reverse' : 'flex-row'">
                        <div
                            class="relative inline-block max-w-full text-sm"
                            :class="[
                                hasBubbleContent ? 'px-4 py-3 shadow-sm' : 'px-0 py-0 shadow-none',
                                hasBubbleContent ? bubbleClass : '',
                                isReplyTargetHighlighted ? 'reply-target-highlight' : ''
                            ]"
                        >
                            <p v-if="message.text" class="whitespace-pre-wrap break-words [overflow-wrap:anywhere] leading-5">{{ message.text }}</p>

                            <div v-if="imageAttachments.length" class="mt-2 space-y-2">
                                <div
                                    v-for="attachment in imageAttachments"
                                    :key="attachment.id"
                                    class="rounded-lg border px-2.5 py-2"
                                    :class="isMine ? 'border-emerald-300/40 bg-emerald-500/10' : 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/50'"
                                >
                                    <img
                                        :src="attachment.url"
                                        :alt="attachment.name"
                                        class="max-h-52 w-full cursor-zoom-in rounded-md object-cover"
                                        loading="lazy"
                                        @load="emit('media-load')"
                                        @click.stop="openImageViewer(attachment)"
                                    >
                                </div>
                            </div>

                            <div v-if="nonImageAttachments.length" :class="hasBubbleContent ? 'mt-2 space-y-2' : 'space-y-2'">
                                <div
                                    v-for="attachment in nonImageAttachments"
                                    :key="attachment.id"
                                    class="rounded-xl border px-2.5 py-2"
                                    :class="isMine ? 'border-emerald-300/40 bg-emerald-500/10' : 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/50'"
                                >
                                    <div
                                        v-if="attachment.isAudio"
                                        class="w-full"
                                    >
                                        <div class="w-full max-w-[320px] rounded-2xl bg-slate-600/95 px-3 py-2 text-white">
                                            <div class="flex items-center gap-3">
                                                <button
                                                    type="button"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-full text-white/95 transition hover:bg-white/10"
                                                    @click.stop="toggleAudioPlayback(attachment)"
                                                >
                                                    <span class="sr-only">Toggle voice playback</span>
                                                    <svg v-if="isAudioPlaying(attachment)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <rect x="6.5" y="5" width="4" height="14" rx="1.2" fill="currentColor"/>
                                                        <rect x="13.5" y="5" width="4" height="14" rx="1.2" fill="currentColor"/>
                                                    </svg>
                                                    <svg v-else class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M8 6.5v11a1 1 0 0 0 1.5.87l8.5-5.5a1 1 0 0 0 0-1.74l-8.5-5.5A1 1 0 0 0 8 6.5Z" fill="currentColor"/>
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    class="relative flex h-8 flex-1 items-center gap-[3px] overflow-hidden rounded-md px-1"
                                                    @click.stop="seekAudio(attachment, $event)"
                                                >
                                                    <span
                                                        v-for="(height, barIndex) in voiceWaveformPattern"
                                                        :key="`${attachment.id}-${barIndex}`"
                                                        class="w-[3px] rounded-full transition-colors duration-150"
                                                        :class="isWaveBarActive(attachment, barIndex) ? 'bg-white' : 'bg-slate-400/55'"
                                                        :style="{ height: `${height}px` }"
                                                    />

                                                    <span
                                                        class="pointer-events-none absolute top-1/2 h-2.5 w-2.5 -translate-y-1/2 rounded-full bg-blue-400 ring-2 ring-blue-400/25 transition-[left] duration-75"
                                                        :style="audioProgressStyle(attachment)"
                                                    />
                                                </button>

                                                <span class="shrink-0 text-sm font-semibold text-white/95">{{ audioDurationLabel(attachment) }}</span>
                                            </div>

                                            <audio
                                                :ref="(el) => setAudioRef(attachment, el)"
                                                preload="auto"
                                                :src="attachment.url"
                                                class="hidden"
                                                @loadedmetadata="onAudioLoadedMetadata(attachment)"
                                                @timeupdate="onAudioTimeUpdate(attachment)"
                                                @play="onAudioPlay"
                                                @pause="onAudioPause"
                                                @ended="onAudioEnded(attachment)"
                                            />
                                        </div>
                                    </div>

                                    <a
                                        v-else
                                        :href="attachment.url"
                                        :download="attachment.name || 'attachment'"
                                        class="inline-flex items-center gap-2 text-xs font-medium underline"
                                    >
                                        <span>{{ attachment.name }}</span>
                                        <span class="opacity-70">{{ attachment.sizeKb }} KB</span>
                                    </a>
                                </div>
                            </div>

                            <button
                                v-if="hasReactions"
                                type="button"
                                class="absolute -bottom-1.5 z-20 inline-flex min-h-5 items-center gap-1 rounded-full border border-slate-200 bg-white px-1.5 py-0.5 text-xs shadow-sm transition hover:scale-105 dark:border-slate-700 dark:bg-slate-900"
                                :class="isMine ? '-right-1.5' : '-left-1.5'"
                                @click.stop="emitAction('show-reactions')"
                            >
                                <span class="sr-only">Show reactions</span>

                                <span
                                    v-for="group in reactionBadgeGroups"
                                    :key="group.emoji"
                                    class="inline-flex items-center gap-0.5 leading-none"
                                >
                                    <span>{{ group.emoji }}</span>
                                    <span v-if="group.count > 1" class="text-[10px] font-semibold text-slate-600 dark:text-slate-300">{{ group.count }}</span>
                                </span>

                                <span v-if="reactionBadgeOverflow > 0" class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">+{{ reactionBadgeOverflow }}</span>
                            </button>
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
                                        class="rounded-full px-1.5 py-0.5 text-base transition"
                                        :class="emoji === myReactionEmoji
                                            ? 'scale-110 bg-slate-800 text-white shadow-[0_0_0_1px_rgba(255,255,255,0.22),0_10px_20px_rgba(0,0,0,0.28)] dark:bg-slate-100 dark:text-slate-900'
                                            : 'hover:scale-110 hover:bg-slate-100 dark:hover:bg-slate-800'"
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
import { computed, nextTick, onBeforeUnmount, reactive, ref } from 'vue';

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
    isReplyTargetHighlighted: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['action', 'retry', 'media-load']);
const actionButtonRef = ref(null);
const emojiButtonRef = ref(null);
const menuRef = ref(null);
const emojiPickerRef = ref(null);
const menuOpen = ref(false);
const emojiPickerOpen = ref(false);
const menuStyle = ref({ top: '0px', left: '0px' });
const quickEmojis = ['❤️', '😂', '😮', '😢', '😡', '👍'];
const audioElements = ref({});
const audioStates = reactive({});
let audioProgressTimer = null;
const voiceWaveformPattern = [
    8, 12, 18, 24, 28, 22, 16, 12, 10, 14, 20, 26, 30, 24, 18, 14, 12, 16, 22, 27, 25, 19, 14, 11,
];

const getAudioKey = (attachment) => String(attachment?.id ?? attachment?.url ?? '');

const ensureAudioState = (attachment) => {
    const key = getAudioKey(attachment);
    if (!key) {
        return null;
    }

    if (!audioStates[key]) {
        audioStates[key] = {
            playing: false,
            duration: 0,
            currentTime: 0,
        };
    }

    return audioStates[key];
};

const formatAudioTime = (seconds) => {
    const safeSeconds = Math.max(0, Math.floor(Number(seconds) || 0));
    const minutes = Math.floor(safeSeconds / 60);
    const remainder = safeSeconds % 60;
    return `${minutes}:${String(remainder).padStart(2, '0')}`;
};

const setAudioRef = (attachment, element) => {
    const key = getAudioKey(attachment);
    if (!key) {
        return;
    }

    if (element) {
        audioElements.value[key] = element;
        return;
    }

    delete audioElements.value[key];
};

const pauseOtherAudios = (activeKey) => {
    for (const [key, element] of Object.entries(audioElements.value)) {
        if (key === activeKey) {
            continue;
        }

        if (element && !element.paused) {
            element.pause();
        }

        if (audioStates[key]) {
            audioStates[key].playing = false;
        }
    }
};

const stopAudioProgressTimer = () => {
    if (audioProgressTimer) {
        clearInterval(audioProgressTimer);
        audioProgressTimer = null;
    }
};

const syncAllAudioStates = () => {
    let hasAnyPlaying = false;

    for (const [key, element] of Object.entries(audioElements.value)) {
        const state = ensureAudioState({ id: key, url: key });
        if (!state || !element) {
            continue;
        }

        if (Number.isFinite(element.duration)) {
            state.duration = Number(element.duration);
        }

        if (Number.isFinite(element.currentTime)) {
            state.currentTime = Number(element.currentTime);
        }

        state.playing = !element.paused;
        if (state.playing) {
            hasAnyPlaying = true;
        }
    }

    if (!hasAnyPlaying) {
        stopAudioProgressTimer();
    }
};

const startAudioProgressTimer = () => {
    if (audioProgressTimer) {
        return;
    }

    audioProgressTimer = setInterval(() => {
        syncAllAudioStates();
    }, 90);
};

const toggleAudioPlayback = (attachment) => {
    const key = getAudioKey(attachment);
    const element = audioElements.value[key];
    if (!element) {
        return;
    }

    const state = ensureAudioState(attachment);
    if (!state) {
        return;
    }

    if (element.paused) {
        pauseOtherAudios(key);
        element.play().then(() => {
            state.playing = true;
            startAudioProgressTimer();
        }).catch(() => {
            state.playing = false;
        });
        return;
    }

    element.pause();
    state.playing = false;
    syncAllAudioStates();
};

const onAudioLoadedMetadata = (attachment) => {
    const key = getAudioKey(attachment);
    const element = audioElements.value[key];
    const state = ensureAudioState(attachment);
    if (!element || !state) {
        return;
    }

    state.duration = Number.isFinite(element.duration) ? Number(element.duration) : state.duration;
};

const onAudioTimeUpdate = (attachment) => {
    const key = getAudioKey(attachment);
    const element = audioElements.value[key];
    const state = ensureAudioState(attachment);
    if (!element || !state) {
        return;
    }

    state.currentTime = Number.isFinite(element.currentTime) ? Number(element.currentTime) : 0;
    state.duration = Number.isFinite(element.duration) ? Number(element.duration) : state.duration;
    state.playing = !element.paused;
};

const getEffectiveAudioDuration = (attachment) => {
    const key = getAudioKey(attachment);
    const element = audioElements.value[key];
    const state = ensureAudioState(attachment);

    if (!element || !state) {
        return 0;
    }

    if (Number.isFinite(state.duration) && state.duration > 0) {
        return state.duration;
    }

    if (Number.isFinite(element.duration) && element.duration > 0) {
        return Number(element.duration);
    }

    const seekableEnd = element.seekable && element.seekable.length > 0
        ? Number(element.seekable.end(element.seekable.length - 1))
        : 0;
    if (Number.isFinite(seekableEnd) && seekableEnd > 0) {
        return seekableEnd;
    }

    const bufferedEnd = element.buffered && element.buffered.length > 0
        ? Number(element.buffered.end(element.buffered.length - 1))
        : 0;
    if (Number.isFinite(bufferedEnd) && bufferedEnd > 0) {
        return bufferedEnd;
    }

    return 0;
};

const onAudioPlay = () => {
    startAudioProgressTimer();
    syncAllAudioStates();
};

const onAudioPause = () => {
    syncAllAudioStates();
};

const onAudioEnded = (attachment) => {
    const state = ensureAudioState(attachment);
    if (!state) {
        return;
    }

    state.playing = false;
    state.currentTime = 0;
    syncAllAudioStates();
};

const audioProgressPercent = (attachment) => {
    const state = ensureAudioState(attachment);
    if (!state) {
        return 0;
    }

    const duration = getEffectiveAudioDuration(attachment);
    if (duration <= 0) {
        return 0;
    }

    return Math.max(0, Math.min(100, (state.currentTime / duration) * 100));
};

const isWaveBarActive = (attachment, barIndex) => {
    const progress = audioProgressPercent(attachment);
    const totalBars = voiceWaveformPattern.length;
    if (totalBars <= 0) {
        return false;
    }

    const threshold = ((barIndex + 1) / totalBars) * 100;
    return progress >= threshold;
};

const audioProgressStyle = (attachment) => {
    const progress = audioProgressPercent(attachment);
    return {
        left: `calc(${progress}% - 5px)`,
    };
};

const audioDurationLabel = (attachment) => {
    const state = ensureAudioState(attachment);
    if (!state) {
        return '0:00';
    }

    const reference = getEffectiveAudioDuration(attachment) || state.currentTime;
    return formatAudioTime(reference);
};

const isAudioPlaying = (attachment) => {
    const state = ensureAudioState(attachment);
    return Boolean(state?.playing);
};

const messageAttachments = computed(() => {
    return Array.isArray(props.message.attachments) ? props.message.attachments : [];
});

const imageAttachments = computed(() => {
    return messageAttachments.value.filter((attachment) => Boolean(attachment?.isImage));
});

const nonImageAttachments = computed(() => {
    return messageAttachments.value.filter((attachment) => !attachment?.isImage);
});

const hasBubbleContent = computed(() => {
    return String(props.message.text || '').trim() !== '' || imageAttachments.value.length > 0;
});

const seekAudio = (attachment, event) => {
    const key = getAudioKey(attachment);
    const element = audioElements.value[key];
    const state = ensureAudioState(attachment);
    const currentTarget = event.currentTarget;

    if (!element || !state || !currentTarget) {
        return;
    }

    const duration = getEffectiveAudioDuration(attachment);
    if (duration <= 0) {
        return;
    }

    state.duration = duration;

    const rect = currentTarget.getBoundingClientRect();
    if (rect.width <= 0) {
        return;
    }

    const pointerX = Number(event.clientX || rect.left);
    const ratio = Math.max(0, Math.min(1, (pointerX - rect.left) / rect.width));
    element.currentTime = ratio * duration;
    state.currentTime = element.currentTime;
};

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

const repliedAttachmentPreview = computed(() => {
    return props.message.repliedMessage?.attachmentPreview || null;
});

const jumpToReplyTarget = () => {
    const targetMessageId = Number(props.message.replyToMessageId || 0);
    if (!targetMessageId) {
        return;
    }

    emitAction('jump-reply-target', { targetMessageId });
};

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

const reactionGroups = computed(() => {
    const list = Array.isArray(props.message.reactions) ? props.message.reactions : [];

    if (!list.length) {
        return reactionEmoji.value
            ? [{ emoji: reactionEmoji.value, count: 1 }]
            : [];
    }

    const grouped = new Map();

    for (const entry of list) {
        const emoji = String(entry?.emoji || '').trim();
        if (!emoji) {
            continue;
        }

        grouped.set(emoji, Number(grouped.get(emoji) || 0) + 1);
    }

    return Array.from(grouped.entries()).map(([emoji, count]) => ({ emoji, count }));
});

const hasReactions = computed(() => reactionGroups.value.length > 0);

const reactionBadgeGroups = computed(() => reactionGroups.value.slice(0, 3));

const reactionBadgeOverflow = computed(() => {
    const overflow = reactionGroups.value.length - reactionBadgeGroups.value.length;
    return overflow > 0 ? overflow : 0;
});

const myReactionEmoji = computed(() => {
    const myId = Number(props.currentUserId || 0);
    if (!myId) {
        return '';
    }

    const list = Array.isArray(props.message.reactions) ? props.message.reactions : [];
    const fromList = list.find((entry) => Number(entry?.userId || 0) === myId);
    if (fromList) {
        return String(fromList.emoji || '').trim();
    }

    const single = props.message.reaction;
    if (single && Number(single.userId || 0) === myId) {
        return String(single.emoji || '').trim();
    }

    return '';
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

const openImageViewer = (attachment) => {
    const attachmentId = Number(attachment?.id || 0);
    const url = String(attachment?.url || '').trim();
    if (!url) {
        return;
    }

    emitAction('open-image-viewer', {
        attachmentId: attachmentId > 0 ? attachmentId : null,
        attachmentUrl: url,
    });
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
    stopAudioProgressTimer();

    for (const element of Object.values(audioElements.value)) {
        if (element && !element.paused) {
            element.pause();
        }
    }

    document.removeEventListener('mousedown', onDocumentMouseDown);
    document.removeEventListener('keydown', onEscape);
});
</script>

<style scoped>
@keyframes reply-target-flash {
    0% { box-shadow: 0 0 0 0 rgba(251, 191, 36, 0.55); }
    100% { box-shadow: 0 0 0 10px rgba(251, 191, 36, 0); }
}

.reply-target-highlight {
    outline: 2px solid rgba(251, 191, 36, 0.85);
    animation: reply-target-flash 1.2s ease-out 2;
}
</style>
