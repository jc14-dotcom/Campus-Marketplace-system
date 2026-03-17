<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ChatWindow from '@/Components/Chat/ChatWindow.vue';
import { normalizeConversation, normalizeMessage } from '@/types/contracts';

const props = defineProps({
	currentUserId: {
		type: Number,
		required: true,
	},
	conversations: {
		type: Array,
		default: () => [],
	},
	initialConversationId: {
		type: [Number, String],
		default: null,
	},
	errors: {
		type: Object,
		default: () => ({}),
	},
});

const localConversations = ref(props.conversations.map((item) => normalizeConversation(item)));
const normalizedConversations = computed(() => localConversations.value.map((item) => normalizeConversation(item)));
const confirmingDeleteConversationId = ref(null);
const subscribedConversationIds = ref([]);
const activeConversationId = ref(props.initialConversationId ? Number(props.initialConversationId) : (localConversations.value[0]?.id || null));
const typingByConversation = ref({});
const typingTimers = new Map();
const page = usePage();
const currentUserName = computed(() => String(page.props.auth?.user?.name || 'User'));

watch(() => props.conversations, (nextConversations) => {
	localConversations.value = nextConversations.map((item) => normalizeConversation(item));

	if (!localConversations.value.length) {
		activeConversationId.value = null;
		return;
	}

	if (!activeConversationId.value || !localConversations.value.some((item) => item.id === activeConversationId.value)) {
		activeConversationId.value = localConversations.value[0].id;
	}
}, { deep: true });

const findConversation = (conversationId) => {
	return localConversations.value.find((item) => item.id === Number(conversationId)) || null;
};

const moveConversationToTop = (conversationId) => {
	const index = localConversations.value.findIndex((item) => item.id === Number(conversationId));
	if (index < 1) {
		return;
	}

	const [conversation] = localConversations.value.splice(index, 1);
	localConversations.value.unshift(conversation);
};

const applyMessagesRead = (conversationId, messageIds = []) => {
	if (!Array.isArray(messageIds) || !messageIds.length) {
		return;
	}

	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	for (const message of conversation.messages) {
		if (message.senderId === props.currentUserId && messageIds.includes(message.id)) {
			message.status = 'Seen';
		}
	}
};

const markMessagesRead = (conversationId, messageIds = []) => {
	if (!messageIds.length) {
		return;
	}

	window.axios.post(route('chat.conversations.read', conversationId), {
		messageIds,
	}).then(({ data }) => {
		applyMessagesRead(data.conversationId, data.readMessageIds || []);
	});
};

const handleIncomingMessage = (eventPayload) => {
	const conversationId = Number(eventPayload?.conversationId || 0);
	if (!conversationId) {
		return;
	}

	const message = normalizeMessage(eventPayload?.message || {});
	const conversation = findConversation(conversationId);

	if (!conversation) {
		router.reload({
			only: ['conversations', 'initialConversationId', 'unreadMessagesCount'],
			preserveState: true,
			preserveScroll: true,
		});
		return;
	}

	if (!conversation.messages.some((item) => item.id === message.id)) {
		conversation.messages.push(message);
	}

	conversation.lastMessage = message.text || (message.attachments.length ? 'Attachment' : 'New message');
	conversation.lastMessageAt = message.createdAt;

	if (message.senderId !== props.currentUserId) {
		if (activeConversationId.value === conversationId) {
			markMessagesRead(conversationId, [message.id]);
		} else {
			conversation.unreadCount = Number(conversation.unreadCount || 0) + 1;
		}
	}

	moveConversationToTop(conversationId);
};

const handleMessagesRead = (eventPayload) => {
	applyMessagesRead(Number(eventPayload?.conversationId || 0), eventPayload?.messageIds || []);
};

const applyTypingState = (conversationId, userName, isTyping) => {
	const key = String(conversationId);

	if (typingTimers.has(key)) {
		clearTimeout(typingTimers.get(key));
		typingTimers.delete(key);
	}

	if (!isTyping) {
		delete typingByConversation.value[key];
		typingByConversation.value = { ...typingByConversation.value };
		return;
	}

	typingByConversation.value[key] = `${userName || 'Someone'} is typing...`;
	typingByConversation.value = { ...typingByConversation.value };

	const timer = setTimeout(() => {
		delete typingByConversation.value[key];
		typingByConversation.value = { ...typingByConversation.value };
		typingTimers.delete(key);
	}, 1600);

	typingTimers.set(key, timer);
};

const syncRealtimeSubscriptions = (conversations) => {
	if (!window.Echo) {
		return;
	}

	const nextIds = conversations
		.map((conversation) => String(conversation.id || ''))
		.filter((id) => id !== '');

	for (const id of subscribedConversationIds.value) {
		if (!nextIds.includes(id)) {
			window.Echo.leave(`chat.${id}`);
		}
	}

	for (const id of nextIds) {
		if (!subscribedConversationIds.value.includes(id)) {
			window.Echo.private(`chat.${id}`)
				.listen('.message.sent', handleIncomingMessage)
				.listen('.messages.read', handleMessagesRead)
				.listenForWhisper('typing', (payload) => {
					if (Number(payload?.userId || 0) === Number(props.currentUserId)) {
						return;
					}

					applyTypingState(Number(payload?.conversationId || 0), payload?.userName || 'User', Boolean(payload?.isTyping));
				});
		}
	}

	subscribedConversationIds.value = nextIds;
};

watch(normalizedConversations, (nextConversations) => {
	syncRealtimeSubscriptions(nextConversations);
}, { deep: true, immediate: true });

onBeforeUnmount(() => {
	if (window.Echo) {
		for (const id of subscribedConversationIds.value) {
			window.Echo.leave(`chat.${id}`);
		}
	}

	for (const timer of typingTimers.values()) {
		clearTimeout(timer);
	}
});

const handleSend = ({ conversationId, text, attachments }) => {
	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	const attachmentPayload = (attachments || []).map((file, index) => ({
		id: Date.now() + index,
		name: file.name,
		url: URL.createObjectURL(file),
		mimeType: file.type || 'application/octet-stream',
		sizeKb: Math.max(1, Math.ceil((file.size || 0) / 1024)),
		isImage: String(file.type || '').startsWith('image/'),
	}));

	conversation.messages.push({
		id: Date.now(),
		senderId: props.currentUserId,
		senderName: 'You',
		text,
		status: 'Delivered',
		createdAt: new Date().toISOString(),
		avatar: '/images/avatar-default.svg',
		attachments: attachmentPayload,
	});

	conversation.lastMessage = text || (attachmentPayload.length ? 'Attachment' : 'New message');
	conversation.lastMessageAt = new Date().toISOString();
	moveConversationToTop(conversationId);

	const formData = new FormData();
	formData.append('conversationId', String(conversationId));
	formData.append('text', text || '');

	for (const file of attachments || []) {
		formData.append('attachments[]', file);
	}

	router.post(route('chat.send'), formData, {
		preserveScroll: true,
		preserveState: true,
		forceFormData: true,
	});
};

const handleSelectConversation = (conversationId) => {
	const nextId = Number(conversationId);
	if (!nextId) {
		return;
	}

	activeConversationId.value = nextId;

	const conversation = findConversation(nextId);
	if (!conversation) {
		return;
	}

	conversation.unreadCount = 0;

	const unreadIds = conversation.messages
		.filter((message) => message.senderId !== props.currentUserId && message.status !== 'Seen')
		.map((message) => message.id);

	markMessagesRead(nextId, unreadIds);

	window.history.replaceState({}, '', `${route('chat.index')}?conversation=${nextId}`);
};

const handleDeleteConversation = (conversationId) => {
	confirmingDeleteConversationId.value = conversationId;
};

const closeDeleteConversationModal = () => {
	confirmingDeleteConversationId.value = null;
};

const confirmDeleteConversation = () => {
	const conversationId = confirmingDeleteConversationId.value;
	if (!conversationId) {
		return;
	}

	confirmingDeleteConversationId.value = null;

	router.delete(route('chat.conversations.destroy', conversationId), {
		preserveScroll: true,
	});
};

const handleTypingStart = (conversationId) => {
	if (!window.Echo) {
		return;
	}

	window.Echo.private(`chat.${conversationId}`).whisper('typing', {
		conversationId,
		userId: props.currentUserId,
		userName: currentUserName.value,
		isTyping: true,
	});
};

const handleTypingStop = (conversationId) => {
	if (!window.Echo) {
		return;
	}

	window.Echo.private(`chat.${conversationId}`).whisper('typing', {
		conversationId,
		userId: props.currentUserId,
		userName: currentUserName.value,
		isTyping: false,
	});
};
</script>

<template>
	<Head title="Messages" />

	<AuthenticatedLayout>
		<template #header>
			<h2 class="text-xl font-semibold leading-tight text-slate-900 dark:text-slate-100">Messages</h2>
		</template>

		<section class="mx-auto max-w-7xl p-4 md:p-6 space-y-4 animate-rise">
			<div class="glass-panel rounded-2xl p-5">
				<p class="text-sm text-slate-600 dark:text-slate-300">Talk to sellers, negotiate offers, and manage your conversations in one inbox.</p>
			</div>

			<ChatWindow
				:conversations="normalizedConversations"
				:current-user-id="props.currentUserId"
				:initial-conversation-id="props.initialConversationId"
				:typing-by-conversation="typingByConversation"
				:error-message="props.errors.text || ''"
				@send="handleSend"
				@select-conversation="handleSelectConversation"
				@delete-conversation="handleDeleteConversation"
				@typing-start="handleTypingStart"
				@typing-stop="handleTypingStop"
			/>

			<UiModal
				:show="Boolean(confirmingDeleteConversationId)"
				title="Delete conversation"
				size="small"
				@close="closeDeleteConversationModal"
			>
				<template #icon>
					<div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-rose-500/70 bg-rose-500/10">
						<svg class="h-6 w-6 text-rose-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M9 3h6m-9 4h12m-1 0-.7 11.1A2 2 0 0 1 14.3 20H9.7a2 2 0 0 1-1.99-1.9L7 7m3 4v5m4-5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>
				</template>

				<p>Delete this conversation and all its messages?</p>

				<template #footer>
					<SecondaryButton @click="closeDeleteConversationModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700"
						@click="confirmDeleteConversation"
					>
						Delete conversation
					</button>
				</template>
			</UiModal>
		</section>
	</AuthenticatedLayout>
</template>
