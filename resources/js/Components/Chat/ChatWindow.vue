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

			<div ref="messagesContainer" class="space-y-4 p-4 h-[56vh] overflow-auto bg-slate-50/60 dark:bg-slate-950/40 md:h-[62vh]" @scroll="handleScroll">
				<ChatBubble
					v-for="message in activeMessages"
					:key="message.id"
					:message="message"
					:current-user-id="currentUserId"
					@action="handleMessageAction"
					@retry="handleRetryMessage"
				/>
				<p v-if="typingLabel" class="text-xs text-slate-500 dark:text-slate-400">{{ typingLabel }}</p>
			</div>

			<MessageInput
				v-model="draft"
				:disabled="loading || !activeConversation"
				@send="handleSend"
				@typing-start="handleTypingStart"
				@typing-stop="handleTypingStop"
			/>
		</div>

		<aside v-if="showInfoPanel && activeConversation" class="rounded-2xl border border-slate-200/80 bg-white/85 p-4 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-900/80">
			<h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Contact info</h3>
			<div class="mt-4 flex items-center gap-3">
				<img class="h-12 w-12 rounded-full object-cover" :src="activeConversationAvatar" :alt="activeConversationTitle">
				<div>
					<p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ activeConversationTitle }}</p>
					<p class="text-xs text-slate-500 dark:text-slate-400">{{ activeConversation?.partnerEmail || 'Marketplace user' }}</p>
				</div>
			</div>

			<div class="mt-5 space-y-2">
				<button type="button" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800" @click="emitHeaderAction('view-profile')">View profile</button>
				<button type="button" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800" @click="emitHeaderAction('mute')">Mute notifications</button>
				<button type="button" class="w-full rounded-xl border border-rose-200 px-3 py-2 text-left text-sm text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/40 dark:text-rose-300 dark:hover:bg-rose-950/30" @click="handleDeleteConversation(selectedConversationId)">Delete conversation</button>
			</div>
		</aside>
	</section>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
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
});

const emit = defineEmits(['send', 'select-conversation', 'delete-conversation', 'typing-start', 'typing-stop', 'retry-message', 'message-action', 'header-action']);

const selectedConversationId = ref(props.initialConversationId ?? props.conversations[0]?.id ?? null);
const draft = ref('');
const showInfoPanel = ref(false);
const messagesContainer = ref(null);
const shouldAutoScroll = ref(true);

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
const activeMessages = computed(() => activeConversation.value?.messages || []);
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

const scrollToBottom = async (force = false) => {
	await nextTick();

	if (!messagesContainer.value) {
		return;
	}

	if (!force && !shouldAutoScroll.value) {
		return;
	}

	messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
};

watch(() => selectedConversationId.value, () => {
	shouldAutoScroll.value = true;
	scrollToBottom(true);
});

watch(() => activeConversation.value?.id, () => {
	shouldAutoScroll.value = true;
	scrollToBottom(true);
});

onMounted(() => {
	shouldAutoScroll.value = true;
	scrollToBottom(true);
});

watch(() => activeMessages.value.length, async () => {
	scrollToBottom();
});

const handleScroll = () => {
	if (!messagesContainer.value) {
		return;
	}

	const threshold = 120;
	const remaining = messagesContainer.value.scrollHeight - (messagesContainer.value.scrollTop + messagesContainer.value.clientHeight);
	shouldAutoScroll.value = remaining <= threshold;
};

const handleSend = (payload) => {
	if (!selectedConversationId.value) {
		return;
	}

	emit('send', {
		conversationId: selectedConversationId.value,
		text: payload.text,
		attachments: payload.attachments || [],
	});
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

const handleMessageAction = ({ action, message }) => {
	emit('message-action', {
		action,
		conversationId: selectedConversationId.value,
		message,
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
</script>
