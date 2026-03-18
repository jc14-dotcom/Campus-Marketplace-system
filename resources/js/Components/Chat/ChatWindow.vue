<template>
	<section class="grid gap-4 md:grid-cols-[320px_1fr]" :class="showInfoPanel ? 'xl:grid-cols-[320px_1fr_280px]' : ''">
		<ConversationList
			v-model="selectedConversationId"
			:conversations="conversations"
			:typing-by-conversation="typingByConversation"
			:online-by-conversation="onlineByConversation"
			@select="handleSelect"
		/>

		<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/85 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-900/80">
			<div class="border-b border-slate-700/80 bg-slate-900 px-4 py-3">
				<div class="flex items-center justify-between gap-3">
					<div class="flex items-center gap-3">
						<img class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-600/70" :src="activeConversationAvatar" :alt="activeConversationTitle">
						<div>
							<h2 class="text-xl leading-tight font-bold text-white">{{ activeConversationTitle }}</h2>
							<p class="mt-0.5 text-xs font-medium" :class="activeConversationOnline ? 'text-emerald-400' : 'text-slate-400'">
								{{ activeConversationOnline ? 'Online' : 'Offline' }}
							</p>
						</div>
					</div>

					<div class="flex items-center gap-1.5">
						<button type="button" class="rounded-full p-2 text-blue-500 transition hover:bg-slate-800 hover:text-blue-400" @click="emitHeaderAction('call')">
							<span class="sr-only">Call</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.5 4.5h3l1.5 4-2 1.5a15 15 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.8 16.8 0 0 1 3.5 6.7 2 2 0 0 1 5.5 4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</button>
						<button type="button" class="rounded-full p-2 text-blue-500 transition hover:bg-slate-800 hover:text-blue-400" @click="emitHeaderAction('video')">
							<span class="sr-only">Video</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="6" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="m15 10 6-3v10l-6-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</button>
						<button type="button" class="rounded-full p-2 text-blue-500 transition hover:bg-slate-800 hover:text-blue-400" @click="toggleInfoPanel">
							<span class="sr-only">Conversation info</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M12 10v6m0-8h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
						</button>
					</div>
				</div>
			</div>

			<div v-if="loading" class="p-4 text-sm text-slate-500 dark:text-slate-400">Loading conversations...</div>
			<div v-else-if="errorMessage" class="m-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ errorMessage }}</div>
			<div v-else-if="!activeConversation" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
				Select a conversation to view messages.
			</div>
			<div v-else-if="!activeMessages.length" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ emptyMessage }}</div>

			<div class="relative">
				<div ref="messagesContainer" class="flex flex-col p-4 h-[56vh] overflow-auto bg-slate-50/60 dark:bg-slate-950/40 md:h-[62vh]" @scroll="handleScroll">
					<p v-if="isLoadingOlder" class="text-center text-xs text-slate-500 dark:text-slate-400">Loading older messages...</p>

					<ChatBubble
						v-for="(message, index) in activeMessages"
						:key="message.id"
						:message="message"
						:current-user-id="currentUserId"
						:is-group-start="isGroupStart(index)"
						:is-group-end="isGroupEnd(index)"
						:show-time-divider="showTimeDivider(index)"
						:is-latest="index === (activeMessages.length - 1)"
						@action="handleMessageAction"
						@retry="handleRetryMessage"
					/>
					<p v-if="typingLabel" class="text-xs text-slate-500 dark:text-slate-400">{{ typingLabel }}</p>
				</div>

				<Transition
					enter-active-class="transition duration-200 ease-out"
					enter-from-class="opacity-0 translate-y-2"
					enter-to-class="opacity-100 translate-y-0"
					leave-active-class="transition duration-150 ease-in"
					leave-from-class="opacity-100 translate-y-0"
					leave-to-class="opacity-0 translate-y-2"
				>
					<button
						v-if="showJumpToLatestButton"
						type="button"
						class="absolute bottom-4 left-1/2 inline-flex h-10 w-10 -translate-x-1/2 items-center justify-center rounded-full border border-slate-300 bg-white text-slate-700 shadow-md transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
						:class="{
							'jump-scroll-wiggle': scrollAnimationActive,
							'jump-click-pop': jumpClickAnimationActive,
						}"
						@click="scrollToLatest"
					>
						<span class="sr-only">Scroll to latest message</span>
						<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</button>
				</Transition>
			</div>

			<MessageInput
				ref="messageInputRef"
				v-model="draft"
				:disabled="loading || !activeConversation || isConversationBlocked"
				:placeholder="composerPlaceholder"
				:reply-preview="replyPreview"
				@send="handleSend"
				@clear-reply="clearReplyPreview"
				@typing-start="handleTypingStart"
				@typing-stop="handleTypingStop"
			/>
		</div>

		<aside v-if="showInfoPanel && activeConversation" class="relative overflow-hidden rounded-2xl border border-slate-700 bg-slate-900 p-4 text-slate-100 shadow-xl">
			<button type="button" class="absolute right-3 top-3 rounded-md p-1.5 text-slate-400 transition hover:bg-slate-800 hover:text-slate-200" @click="toggleInfoPanel">
				<span class="sr-only">Close contact panel</span>
				<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
			</button>

			<div class="pt-1 text-center">
				<img class="mx-auto h-20 w-20 rounded-full object-cover ring-2 ring-slate-600" :src="activeConversationAvatar" :alt="activeConversationTitle">
				<p class="mt-4 text-3xl font-bold text-white">{{ activeConversationTitle }}</p>
				<p class="mt-1 text-lg text-slate-300">{{ activeConversation?.partnerEmail || 'Marketplace user' }}</p>
			</div>

			<div class="mt-5 grid grid-cols-2 gap-3">
				<button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-600 bg-slate-800/30 px-3 py-2.5 text-sm font-semibold text-slate-100 transition hover:bg-slate-800" @click="emitHeaderAction('call')">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.5 4.5h3l1.5 4-2 1.5a15 15 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.8 16.8 0 0 1 3.5 6.7 2 2 0 0 1 5.5 4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Audio call
				</button>
				<button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-600 bg-slate-800/30 px-3 py-2.5 text-sm font-semibold text-slate-100 transition hover:bg-slate-800" @click="emitHeaderAction('video')">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="6" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="m15 10 6-3v10l-6-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Video call
				</button>
			</div>

			<div class="mt-6">
				<p class="text-lg font-semibold text-slate-100">Media</p>
				<div v-if="mediaAttachments.length" class="mt-3 grid grid-cols-3 gap-2">
					<a v-for="(attachment, index) in mediaPreview" :key="attachment.id" :href="attachment.url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl" :class="index === 2 && remainingMediaCount > 0 ? 'relative' : ''">
						<img :src="attachment.url" :alt="attachment.name" class="h-20 w-full object-cover">
						<div v-if="index === 2 && remainingMediaCount > 0" class="absolute inset-0 flex items-center justify-center bg-slate-950/65 text-lg font-semibold text-white">+{{ remainingMediaCount }}</div>
					</a>
				</div>
				<p v-else class="mt-2 text-sm text-slate-400">No shared media yet.</p>
			</div>

			<div class="mt-6">
				<p class="text-lg font-semibold text-slate-100">Files</p>
				<div v-if="fileAttachments.length" class="mt-3 space-y-2">
					<a
						v-for="file in fileAttachments"
						:key="file.id"
						:href="file.url"
						target="_blank"
						rel="noopener noreferrer"
						class="flex items-center justify-between rounded-xl bg-slate-700/70 px-3 py-2.5 transition hover:bg-slate-700"
					>
						<div class="min-w-0">
							<p class="truncate text-sm font-semibold text-slate-100">{{ file.name }}</p>
							<p class="mt-0.5 text-xs text-slate-300">{{ formatFileMeta(file) }}</p>
						</div>
						<svg class="h-4 w-4 shrink-0 text-slate-200" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 16v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				</div>
				<p v-else class="mt-2 text-sm text-slate-400">No shared files yet.</p>
			</div>

			<div class="mt-6 border-t border-slate-700 pt-4">
				<div class="flex items-center justify-between">
					<div>
						<p class="text-base font-semibold text-white">Mute notifications</p>
						<p class="text-xs text-slate-400">Silence alerts for this chat</p>
					</div>
					<button
						type="button"
						class="relative inline-flex h-7 w-12 items-center rounded-full transition"
						:class="panelMuteNotifications ? 'bg-emerald-500' : 'bg-slate-600'"
						@click="panelMuteNotifications = !panelMuteNotifications"
					>
						<span class="h-5 w-5 rounded-full bg-white transition" :class="panelMuteNotifications ? 'translate-x-6' : 'translate-x-1'" />
					</button>
				</div>
			</div>

			<div class="mt-5 space-y-2 border-t border-slate-700 pt-4">
				<button
					v-if="activeConversation?.blockedByMe"
					type="button"
					class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-emerald-300 transition hover:bg-emerald-950/40"
					@click="emitPanelAction('unblock-user')"
				>
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m9 12 2 2 4-4m6-1a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Unblock user
				</button>
				<button
					v-else
					type="button"
					class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-rose-400 transition hover:bg-rose-950/40"
					@click="emitPanelAction('block-user')"
				>
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="m8.5 8.5 7 7m0-7-7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
					Block user
				</button>
				<button type="button" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-rose-400 transition hover:bg-rose-950/40" @click="emitPanelAction('report-user')">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 9v4m0 3h.01M10.3 4.5 3.8 16a1.2 1.2 0 0 0 1.04 1.8h14.32A1.2 1.2 0 0 0 20.2 16L13.7 4.5a1 1 0 0 0-1.74 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
					Report user
				</button>
				<button type="button" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-rose-400 transition hover:bg-rose-950/40" @click="handleDeleteConversation(selectedConversationId)">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 3h6m-9 4h12m-1 0-.7 11.1A2 2 0 0 1 14.3 20H9.7a2 2 0 0 1-1.99-1.9L7 7m3 4v5m4-5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Delete chat
				</button>
			</div>
		</aside>
	</section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ChatBubble from '@/Components/Chat/ChatBubble.vue';
import ConversationList from '@/Components/Chat/ConversationList.vue';
import MessageInput from '@/Components/Chat/MessageInput.vue';

const props = defineProps({
	conversations: {
		type: Array,
		default: () => [],
	},
	currentUserId: {
		type: [Number, String],
		required: true,
	},
	initialConversationId: {
		type: [Number, String, null],
		default: null,
	},
	loading: {
		type: Boolean,
		default: false,
	},
	emptyMessage: {
		type: String,
		default: 'No messages yet.',
	},
	errorMessage: {
		type: String,
		default: '',
	},
	typingByConversation: {
		type: Object,
		default: () => ({}),
	},
	onlineByConversation: {
		type: Object,
		default: () => ({}),
	},
	loadingOlderByConversation: {
		type: Object,
		default: () => ({}),
	},
	composerAction: {
		type: Object,
		default: null,
	},
});

const emit = defineEmits(['send', 'select-conversation', 'delete-conversation', 'typing-start', 'typing-stop', 'retry-message', 'message-action', 'header-action', 'panel-action', 'load-older-messages']);

const selectedConversationId = ref(props.initialConversationId ?? props.conversations[0]?.id ?? null);
const draft = ref('');
const replyPreview = ref(null);
const showInfoPanel = ref(false);
const panelMuteNotifications = ref(false);
const messagesContainer = ref(null);
const messageInputRef = ref(null);
const shouldAutoScroll = ref(true);
const scrollAnimationActive = ref(false);
const jumpClickAnimationActive = ref(false);
const lastAutoLoadAt = ref(0);
const AUTO_LOAD_TOP_THRESHOLD = 56;
const AUTO_LOAD_COOLDOWN_MS = 700;
let scrollAnimationTimer = null;
let jumpClickAnimationTimer = null;

watch(() => props.initialConversationId, (nextValue) => {
	if (nextValue != null) {
		selectedConversationId.value = nextValue;
		emit('select-conversation', nextValue);
	}
});

watch(() => props.conversations, (nextConversations) => {
	if (!nextConversations.length) {
		selectedConversationId.value = null;
		return;
	}

	const hasSelected = nextConversations.some((item) => item.id === selectedConversationId.value);
	if (!hasSelected) {
		selectedConversationId.value = nextConversations[0].id;
		emit('select-conversation', nextConversations[0].id);
	}
}, { deep: true });

const activeConversation = computed(() => {
	return props.conversations.find((item) => item.id === selectedConversationId.value) || null;
});

const activeConversationTitle = computed(() => activeConversation.value?.title || 'Conversation');
const activeConversationAvatar = computed(() => activeConversation.value?.avatar || '/images/avatar-default.svg');
const activeConversationSubtitle = computed(() => {
	if (!activeConversation.value) {
		return 'Your secure marketplace chat';
	}

	if (typingLabel.value) {
		return typingLabel.value;
	}

	if (activeConversationOnline.value) {
		return 'Online now';
	}

	return activeConversation.value.unreadCount > 0
		? `${activeConversation.value.unreadCount} unread`
		: 'All messages read';
});
const isConversationBlocked = computed(() => Boolean(activeConversation.value?.blockedByMe || activeConversation.value?.blockedByOther));
const composerPlaceholder = computed(() => {
	if (activeConversation.value?.blockedByMe) {
		return 'You blocked this user.';
	}

	if (activeConversation.value?.blockedByOther) {
		return 'You cannot reply to this conversation.';
	}

	return 'Type a message...';
});
const activeMessages = computed(() => activeConversation.value?.messages || []);
const MESSAGE_GROUP_GAP_MS = 10 * 60 * 1000;
const TIME_DIVIDER_GAP_MS = 60 * 60 * 1000;

const messageAt = (index) => activeMessages.value[index] || null;

const isGroupStart = (index) => {
	const current = messageAt(index);
	const prev = messageAt(index - 1);

	if (!current || !prev) {
		return true;
	}

	if (String(current.senderId) !== String(prev.senderId)) {
		return true;
	}

	const currentTime = new Date(current.createdAt || 0).getTime();
	const prevTime = new Date(prev.createdAt || 0).getTime();
    return (currentTime - prevTime) > MESSAGE_GROUP_GAP_MS;
};

const isGroupEnd = (index) => {
	const current = messageAt(index);
	const next = messageAt(index + 1);

	if (!current || !next) {
		return true;
	}

	if (String(current.senderId) !== String(next.senderId)) {
		return true;
	}

	const currentTime = new Date(current.createdAt || 0).getTime();
	const nextTime = new Date(next.createdAt || 0).getTime();
	return (nextTime - currentTime) > MESSAGE_GROUP_GAP_MS;
};

const showTimeDivider = (index) => {
	if (index <= 0) {
		return false;
	}

	const current = messageAt(index);
	const prev = messageAt(index - 1);
	if (!current || !prev) {
		return false;
	}

	const currentTime = new Date(current.createdAt || 0).getTime();
	const prevTime = new Date(prev.createdAt || 0).getTime();
	return (currentTime - prevTime) > TIME_DIVIDER_GAP_MS;
};

const conversationAttachments = computed(() => {
	return activeMessages.value.flatMap((message) => Array.isArray(message.attachments) ? message.attachments : []);
});
const mediaAttachments = computed(() => conversationAttachments.value.filter((attachment) => attachment.isImage));
const mediaPreview = computed(() => mediaAttachments.value.slice(0, 3));
const remainingMediaCount = computed(() => Math.max(0, mediaAttachments.value.length - 3));
const fileAttachments = computed(() => conversationAttachments.value.filter((attachment) => !attachment.isImage).slice(0, 4));
const activeConversationOnline = computed(() => {
	if (!selectedConversationId.value) {
		return false;
	}

	return Boolean(props.onlineByConversation?.[String(selectedConversationId.value)]);
});
const typingLabel = computed(() => {
	if (!selectedConversationId.value) {
		return '';
	}

	return props.typingByConversation?.[String(selectedConversationId.value)] || '';
});
const isLoadingOlder = computed(() => {
	if (!selectedConversationId.value) {
		return false;
	}

	return Boolean(props.loadingOlderByConversation?.[String(selectedConversationId.value)]);
});
const showJumpToLatestButton = computed(() => {
	return Boolean(activeConversation.value && activeMessages.value.length > 0 && !shouldAutoScroll.value);
});

const scrollToBottom = async (force = false, smooth = false) => {
	await nextTick();

	if (!messagesContainer.value) {
		return;
	}

	if (!force && !shouldAutoScroll.value) {
		return;
	}

	if (smooth && typeof messagesContainer.value.scrollTo === 'function') {
		messagesContainer.value.scrollTo({
			top: messagesContainer.value.scrollHeight,
			behavior: 'smooth',
		});
		return;
	}

	messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
};

watch(() => selectedConversationId.value, () => {
	shouldAutoScroll.value = true;
	lastAutoLoadAt.value = 0;
	replyPreview.value = null;
	scrollToBottom(true);
});

watch(() => activeConversation.value?.id, () => {
	shouldAutoScroll.value = true;
	replyPreview.value = null;
	scrollToBottom(true);
});

watch(() => props.composerAction?.token, async () => {
	const token = Number(props.composerAction?.token || 0);
	if (!token) {
		return;
	}

	if (String(props.composerAction?.type || '') !== 'reply') {
		return;
	}

	const actionConversationId = Number(props.composerAction?.conversationId || 0);
	if (actionConversationId && actionConversationId !== Number(selectedConversationId.value || 0)) {
		return;
	}

	const sourceMessage = props.composerAction?.message;
	if (!sourceMessage?.id) {
		return;
	}

	replyPreview.value = {
		messageId: Number(sourceMessage.id),
		senderName: String(sourceMessage.senderName || 'User'),
		text: String(sourceMessage.text || '').replace(/\s+/g, ' ').trim(),
		hasAttachments: Boolean(Array.isArray(sourceMessage.attachments) && sourceMessage.attachments.length),
	};

	await nextTick();
	messageInputRef.value?.focusInput?.();
});

onMounted(() => {
	shouldAutoScroll.value = true;
	scrollToBottom(true);
});

onBeforeUnmount(() => {
	if (scrollAnimationTimer) {
		clearTimeout(scrollAnimationTimer);
		scrollAnimationTimer = null;
	}

	if (jumpClickAnimationTimer) {
		clearTimeout(jumpClickAnimationTimer);
		jumpClickAnimationTimer = null;
	}
});

watch(() => activeMessages.value.length, async () => {
	scrollToBottom();
});

watch(() => typingLabel.value, (nextValue) => {
	if (!nextValue) {
		return;
	}

	shouldAutoScroll.value = true;
	scrollToBottom(true);
});

const handleScroll = () => {
	if (!messagesContainer.value) {
		return;
	}

	const top = messagesContainer.value.scrollTop;
	const threshold = 120;
	const remaining = messagesContainer.value.scrollHeight - (top + messagesContainer.value.clientHeight);
	shouldAutoScroll.value = remaining <= threshold;

	if (!shouldAutoScroll.value) {
		scrollAnimationActive.value = true;
		if (scrollAnimationTimer) {
			clearTimeout(scrollAnimationTimer);
		}

		scrollAnimationTimer = setTimeout(() => {
			scrollAnimationActive.value = false;
			scrollAnimationTimer = null;
		}, 220);
	} else {
		scrollAnimationActive.value = false;
	}

	if (!activeConversation.value?.hasMoreMessages || isLoadingOlder.value) {
		return;
	}

	if (top > AUTO_LOAD_TOP_THRESHOLD) {
		return;
	}

	const now = Date.now();
	if ((now - Number(lastAutoLoadAt.value || 0)) < AUTO_LOAD_COOLDOWN_MS) {
		return;
	}

	lastAutoLoadAt.value = now;
	handleLoadOlderMessages();
};

const handleSend = (payload) => {
	if (!selectedConversationId.value) {
		return;
	}

	const outgoingReply = replyPreview.value
		? {
			id: Number(replyPreview.value.messageId),
			senderName: String(replyPreview.value.senderName || 'User'),
			text: String(replyPreview.value.text || ''),
			hasAttachments: Boolean(replyPreview.value.hasAttachments),
		}
		: null;

	emit('send', {
		conversationId: selectedConversationId.value,
		text: payload.text,
		attachments: payload.attachments || [],
		replyToMessageId: outgoingReply?.id || null,
		replyToMessage: outgoingReply,
	});

	shouldAutoScroll.value = true;
	scrollToBottom(true);
	replyPreview.value = null;
};

const handleSelect = (conversationId) => {
	selectedConversationId.value = conversationId;
	emit('select-conversation', conversationId);
};

const handleDeleteConversation = (conversationId) => {
	emit('delete-conversation', conversationId);
};

const handleRetryMessage = (messageId) => {
	emit('retry-message', {
		conversationId: selectedConversationId.value,
		messageId,
	});
};

const handleMessageAction = ({ action, message, emoji }) => {
	emit('message-action', {
		action,
		conversationId: selectedConversationId.value,
		message,
		emoji,
	});
};

const handleTypingStart = () => {
	if (!selectedConversationId.value) {
		return;
	}

	emit('typing-start', selectedConversationId.value);
};

const handleTypingStop = () => {
	if (!selectedConversationId.value) {
		return;
	}

	emit('typing-stop', selectedConversationId.value);
};

const toggleInfoPanel = () => {
	showInfoPanel.value = !showInfoPanel.value;
};

const emitHeaderAction = (action) => {
	emit('header-action', {
		action,
		conversationId: selectedConversationId.value,
	});
};

const emitPanelAction = (action) => {
	emit('panel-action', {
		action,
		conversationId: selectedConversationId.value,
		conversation: activeConversation.value,
	});
};

const handleLoadOlderMessages = () => {
	if (!selectedConversationId.value) {
		return;
	}

	shouldAutoScroll.value = false;
	emit('load-older-messages', {
		conversationId: selectedConversationId.value,
	});
};

const clearReplyPreview = () => {
	replyPreview.value = null;
};

const scrollToLatest = () => {
	shouldAutoScroll.value = true;
	jumpClickAnimationActive.value = true;
	if (jumpClickAnimationTimer) {
		clearTimeout(jumpClickAnimationTimer);
	}

	jumpClickAnimationTimer = setTimeout(() => {
		jumpClickAnimationActive.value = false;
		jumpClickAnimationTimer = null;
	}, 260);

	scrollToBottom(true, true);
};

const formatFileMeta = (file) => {
	const ext = String(file.name || '').split('.').pop()?.toUpperCase() || 'FILE';
	return `${Math.max(1, Number(file.sizeKb || 0))} KB · ${ext}`;
};
</script>

<style scoped>
@keyframes jump-scroll-wiggle {
	0% { transform: translateX(-50%) translateY(0); }
	30% { transform: translateX(-50%) translateY(-2px); }
	60% { transform: translateX(-50%) translateY(1px); }
	100% { transform: translateX(-50%) translateY(0); }
}

@keyframes jump-click-pop {
	0% { transform: translateX(-50%) scale(1); }
	45% { transform: translateX(-50%) scale(1.16); }
	100% { transform: translateX(-50%) scale(1); }
}

.jump-scroll-wiggle {
	animation: jump-scroll-wiggle 220ms ease-out;
}

.jump-click-pop {
	animation: jump-click-pop 260ms cubic-bezier(0.2, 0.8, 0.2, 1);
}
</style>
