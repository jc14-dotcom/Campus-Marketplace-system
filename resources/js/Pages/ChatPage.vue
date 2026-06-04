<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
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
	composerContext: {
		type: Object,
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
const confirmingBlockConversationId = ref(null);
const confirmingUnblockConversation = ref(null);
const subscribedConversationIds = ref([]);
const activeConversationId = ref(props.initialConversationId ? Number(props.initialConversationId) : (localConversations.value[0]?.id || null));
const typingByConversation = ref({});
const onlineByConversation = ref({});
const loadingOlderByConversation = ref({});
const composerAction = ref(null);
const forwardingPayload = ref(null);
const selectedForwardConversationIds = ref([]);
const forwardSearchQuery = ref('');
const reportingPayload = ref(null);
const reportingReason = ref('');
const isSubmittingReport = ref(false);
const isSubmittingForward = ref(false);
const ratingPayload = ref(null);
const selectedSellerRating = ref(0);
const sellerRatingComment = ref('');
const isSubmittingSellerRating = ref(false);
const onlineUserIds = ref([]);
const hasPresenceSnapshot = ref(false);
const PRESENCE_OFFLINE_GRACE_MS = 60000;
const pendingOfflineTimers = new Map();
let initialPresenceSettleTimer = null;
const typingTimers = new Map();
const pendingConversationSummaryRequests = new Map();
const page = usePage();
const currentUserName = computed(() => String(page.props.auth?.user?.name || 'User'));
const currentUserAvatar = computed(() => {
	return String(
		page.props.auth?.user?.avatar_url
			|| page.props.auth?.user?.avatar
			|| '/images/avatar-default.svg'
	);
});
let optimisticMessageId = -1;

const applyComposerContext = (context) => {
	const token = Number(context?.token || 0);
	const text = String(context?.text || '').trim();
	const type = String(context?.type || '');
	if (!token || !text || type !== 'prefill') {
		return;
	}

	composerAction.value = {
		token,
		type: 'prefill',
		conversationId: Number(context?.conversationId || activeConversationId.value || 0),
		text,
	};
};

watch(() => props.composerContext?.token, () => {
	applyComposerContext(props.composerContext);
}, { immediate: true });

const availableForwardConversations = computed(() => {
	const sourceConversationId = Number(forwardingPayload.value?.conversationId || 0);

	return localConversations.value.filter((conversation) => {
		if (conversation.id === sourceConversationId) {
			return false;
		}

		if (conversation.blockedByMe || conversation.blockedByOther) {
			return false;
		}

		return true;
	});
});

const filteredForwardConversations = computed(() => {
	const query = String(forwardSearchQuery.value || '').trim().toLowerCase();
	if (!query) {
		return availableForwardConversations.value;
	}

	return availableForwardConversations.value.filter((conversation) => {
		const title = String(conversation.title || '').toLowerCase();
		const email = String(conversation.partnerEmail || '').toLowerCase();
		const lastMessage = String(conversation.lastMessage || '').toLowerCase();
		return title.includes(query) || email.includes(query) || lastMessage.includes(query);
	});
});

const setLoadingOlder = (conversationId, value) => {
	loadingOlderByConversation.value = {
		...loadingOlderByConversation.value,
		[String(conversationId)]: Boolean(value),
	};
};

watch(() => props.conversations, (nextConversations) => {
	localConversations.value = nextConversations.map((item) => normalizeConversation(item));

	if (!localConversations.value.length) {
		activeConversationId.value = null;
		return;
	}

	if (!activeConversationId.value || !localConversations.value.some((item) => item.id === activeConversationId.value)) {
		activeConversationId.value = localConversations.value[0].id;
	}

	if (hasPresenceSnapshot.value) {
		syncOnlineByConversation();
	}
}, { deep: true });

const syncOnlineByConversation = () => {
	if (!hasPresenceSnapshot.value) {
		return;
	}

	reconcilePresenceState(new Set(onlineUserIds.value.map((id) => Number(id))), true);
};

const clearPendingOfflineTimer = (conversationId) => {
	const key = String(conversationId);
	if (!pendingOfflineTimers.has(key)) {
		return;
	}

	clearTimeout(pendingOfflineTimers.get(key));
	pendingOfflineTimers.delete(key);
};

const reconcilePresenceState = (onlineSet, forceOfflineNow = false) => {
	const nextState = { ...onlineByConversation.value };

	for (const conversation of localConversations.value) {
		const conversationKey = String(conversation.id);
		const partnerId = Number(conversation.partnerId || 0);
		if (partnerId <= 0) {
			continue;
		}

		if (onlineSet.has(partnerId)) {
			clearPendingOfflineTimer(conversationKey);
			nextState[conversationKey] = true;
			continue;
		}

		if (forceOfflineNow) {
			clearPendingOfflineTimer(conversationKey);
			nextState[conversationKey] = false;
			continue;
		}

		if (nextState[conversationKey] === true) {
			if (!pendingOfflineTimers.has(conversationKey)) {
				const timer = setTimeout(() => {
					onlineByConversation.value = {
						...onlineByConversation.value,
						[conversationKey]: false,
					};
					pendingOfflineTimers.delete(conversationKey);
				}, PRESENCE_OFFLINE_GRACE_MS);

				pendingOfflineTimers.set(conversationKey, timer);
			}
		} else if (!(conversationKey in nextState)) {
			nextState[conversationKey] = false;
		}
	}

	onlineByConversation.value = nextState;
};

const handlePresenceUsers = (event) => {
	const nextIds = Array.isArray(event?.detail?.userIds)
		? event.detail.userIds.map((id) => Number(id)).filter((id) => id > 0)
		: [];

	if (initialPresenceSettleTimer) {
		clearTimeout(initialPresenceSettleTimer);
		initialPresenceSettleTimer = null;
	}

	if (!hasPresenceSnapshot.value) {
		hasPresenceSnapshot.value = true;
		onlineUserIds.value = nextIds;

		// On first snapshot (especially after reload), render only confirmed-online users.
		// This avoids flashing offline while presence members are still joining.
		reconcilePresenceState(new Set(nextIds.map((id) => Number(id))), false);

		initialPresenceSettleTimer = setTimeout(() => {
			reconcilePresenceState(new Set(onlineUserIds.value.map((id) => Number(id))), true);
			initialPresenceSettleTimer = null;
		}, PRESENCE_OFFLINE_GRACE_MS);

		return;
	}

	hasPresenceSnapshot.value = true;
	onlineUserIds.value = nextIds;
	reconcilePresenceState(new Set(nextIds.map((id) => Number(id))), false);
};

const findConversation = (conversationId) => {
	return localConversations.value.find((item) => item.id === Number(conversationId)) || null;
};

const upsertConversationSummary = (rawConversation) => {
	const summary = normalizeConversation(rawConversation || {});
	if (!summary.id || summary.blockedByMe) {
		return null;
	}

	const existingIndex = localConversations.value.findIndex((item) => item.id === summary.id);
	if (existingIndex === -1) {
		localConversations.value = [summary, ...localConversations.value];
		if (!activeConversationId.value) {
			activeConversationId.value = summary.id;
		}
		return summary;
	}

	const existing = localConversations.value[existingIndex];
	const merged = {
		...summary,
		messages: existing.messagesLoaded ? existing.messages : summary.messages,
		messagesLoaded: existing.messagesLoaded || summary.messagesLoaded,
		hasMoreMessages: existing.messagesLoaded ? existing.hasMoreMessages : summary.hasMoreMessages,
		oldestLoadedMessageId: existing.messagesLoaded ? existing.oldestLoadedMessageId : summary.oldestLoadedMessageId,
	};

	localConversations.value.splice(existingIndex, 1, merged);
	return merged;
};

const fetchConversationSummary = async (conversationId) => {
	const id = Number(conversationId || 0);
	if (!id) {
		return null;
	}

	if (pendingConversationSummaryRequests.has(id)) {
		return pendingConversationSummaryRequests.get(id);
	}

	const requestPromise = window.axios
		.get(route('chat.conversations.summary', id))
		.then(({ data }) => {
			const merged = upsertConversationSummary(data?.conversation || null);
			if (!merged) {
				return null;
			}

			return findConversation(merged.id);
		})
		.catch(() => null)
		.finally(() => {
			pendingConversationSummaryRequests.delete(id);
		});

	pendingConversationSummaryRequests.set(id, requestPromise);
	return requestPromise;
};

const moveConversationToTop = (conversationId) => {
	const index = localConversations.value.findIndex((item) => item.id === Number(conversationId));
	if (index < 1) {
		return;
	}

	const [conversation] = localConversations.value.splice(index, 1);
	localConversations.value.unshift(conversation);
};

const summarizeForList = (message) => {
	if (!message) {
		return 'No messages yet.';
	}

	if (Array.isArray(message.attachments) && message.attachments.length) {
		const firstAttachment = message.attachments[0];
		const mimeType = String(firstAttachment?.mimeType || '');
		if (firstAttachment?.isAudio || mimeType.startsWith('audio/')) {
			return 'Voice message';
		}

		if (firstAttachment?.isImage || mimeType.startsWith('image/')) {
			return 'Sent a photo';
		}

		return 'Sent a file';
	}

	return message.text || 'No messages yet.';
};

const refreshConversationPreview = (conversation) => {
	const last = conversation.messages[conversation.messages.length - 1] || null;
	conversation.lastMessage = summarizeForList(last);
	conversation.lastMessageAt = last?.createdAt || '';
};

const mergeMessages = (existingMessages, incomingMessages, prepend = false) => {
	const existing = Array.isArray(existingMessages) ? existingMessages : [];
	const incoming = Array.isArray(incomingMessages) ? incomingMessages : [];
	if (!incoming.length) {
		return existing;
	}

	const normalizedIncoming = incoming.map((message) => normalizeMessage(message));
	const ordered = prepend
		? [...normalizedIncoming, ...existing]
		: [...existing, ...normalizedIncoming];
	const map = new Map();

	for (const message of ordered) {
		map.set(Number(message.id), message);
	}

	return Array.from(map.values()).sort((a, b) => new Date(a.createdAt).getTime() - new Date(b.createdAt).getTime());
};

const mergeServerMessage = (conversation, rawMessage) => {
	if (!conversation) {
		return null;
	}

	const normalized = normalizeMessage(rawMessage || {});
	conversation.messages = mergeMessages(conversation.messages || [], [normalized]);
	return normalized;
};

const summarizeReactionEmoji = (reactions = []) => {
	const list = Array.isArray(reactions) ? reactions : [];
	return String(list[0]?.emoji || '').trim();
};

const applyReactionsToMessage = (message, reactions = []) => {
	const normalizedReactions = (Array.isArray(reactions) ? reactions : [])
		.map((reaction) => ({
			emoji: String(reaction?.emoji || '').trim(),
			userId: Number(reaction?.userId || 0),
			userName: String(reaction?.userName || '').trim(),
			userAvatar: String(reaction?.userAvatar || '').trim(),
		}))
		.filter((reaction) => reaction.emoji !== '' && reaction.userId > 0);

	message.reactions = normalizedReactions;
	message.reactionEmoji = summarizeReactionEmoji(normalizedReactions);
	message.reaction = normalizedReactions[0]
		? {
			emoji: normalizedReactions[0].emoji,
			userId: normalizedReactions[0].userId,
		}
		: null;
};

const loadConversationMessages = async (conversationId, { beforeMessageId = null, prepend = false } = {}) => {
	const id = Number(conversationId || 0);
	if (!id || loadingOlderByConversation.value[String(id)]) {
		return;
	}

	const conversation = findConversation(id);
	if (!conversation) {
		return;
	}

	setLoadingOlder(id, true);

	try {
		const { data } = await window.axios.get(route('chat.conversations.messages', id), {
			params: beforeMessageId ? { beforeMessageId } : {},
		});

		conversation.messages = prepend
			? mergeMessages(conversation.messages, data?.messages || [], true)
			: mergeMessages([], data?.messages || [], false);
		conversation.messagesLoaded = true;
		conversation.hasMoreMessages = Boolean(data?.hasMoreMessages);
		conversation.oldestLoadedMessageId = Number(data?.oldestLoadedMessageId || 0);

		if (!prepend) {
			conversation.unreadCount = 0;
		}

		refreshConversationPreview(conversation);
	} catch {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Unable to load conversation messages right now.',
				timeout: 3200,
			},
		}));
	} finally {
		setLoadingOlder(id, false);
	}
};

const ensureConversationMessagesLoaded = async (conversationId) => {
	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	if (conversation.messagesLoaded) {
		return;
	}

	await loadConversationMessages(conversationId);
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
		const conversation = findConversation(data.conversationId || conversationId);
		if (conversation) {
			conversation.unreadCount = 0;
		}

		applyMessagesRead(data.conversationId, data.readMessageIds || []);
	});
};

const handleIncomingMessage = async (eventPayload) => {
	const conversationId = Number(eventPayload?.conversationId || 0);
	if (!conversationId) {
		return;
	}

	const message = normalizeMessage(eventPayload?.message || {});
	let conversation = findConversation(conversationId);

	if (!conversation) {
		conversation = await fetchConversationSummary(conversationId);

		if (!conversation) {
			router.reload({
				only: ['conversations', 'initialConversationId', 'unreadMessagesCount'],
				preserveState: true,
				preserveScroll: true,
			});
			return;
		}
	}

	conversation.messages = mergeMessages(conversation.messages || [], [message]);

	refreshConversationPreview(conversation);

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

const handleMessageDeleted = (eventPayload) => {
	const conversationId = Number(eventPayload?.conversationId || 0);
	const messageId = Number(eventPayload?.messageId || 0);
	if (!conversationId || !messageId) {
		return;
	}

	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	const before = conversation.messages.length;
	conversation.messages = conversation.messages.filter((item) => item.id !== messageId);
	if (conversation.messages.length === before) {
		return;
	}

	refreshConversationPreview(conversation);
};

const handleMessageReactionUpdated = (eventPayload) => {
	const conversationId = Number(eventPayload?.conversationId || 0);
	const messageId = Number(eventPayload?.messageId || 0);
	if (!conversationId || !messageId) {
		return;
	}

	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	const message = conversation.messages.find((item) => Number(item.id) === messageId);
	if (!message) {
		return;
	}

	if (Array.isArray(eventPayload?.reactions)) {
		applyReactionsToMessage(message, eventPayload.reactions);
		return;
	}

	const fallbackEmoji = String(eventPayload?.reactionEmoji || '').trim();
	const fallbackUserId = Number(eventPayload?.reactionUserId || 0);
	applyReactionsToMessage(message, fallbackEmoji && fallbackUserId
		? [{
			emoji: fallbackEmoji,
			userId: fallbackUserId,
		}]
		: []);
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
				.listen('.message.deleted', handleMessageDeleted)
				.listen('.message.reaction-updated', handleMessageReactionUpdated)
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
	window.removeEventListener('app:presence-online-users', handlePresenceUsers);

	if (initialPresenceSettleTimer) {
		clearTimeout(initialPresenceSettleTimer);
		initialPresenceSettleTimer = null;
	}

	for (const timer of pendingOfflineTimers.values()) {
		clearTimeout(timer);
	}
	pendingOfflineTimers.clear();

	if (window.Echo) {
		for (const id of subscribedConversationIds.value) {
			window.Echo.leave(`chat.${id}`);
		}
	}

	for (const timer of typingTimers.values()) {
		clearTimeout(timer);
	}
});

onMounted(() => {
	window.addEventListener('app:presence-online-users', handlePresenceUsers);

	if (Array.isArray(window.__appOnlineUserIds)) {
		handlePresenceUsers({
			detail: {
				userIds: window.__appOnlineUserIds,
			},
		});
	}
});

const invalidateConversationRatingEligibility = (conversation) => {
	if (!conversation?.rating || conversation.rating.alreadyRated) {
		return;
	}

	conversation.rating = {
		...conversation.rating,
		canRateSeller: false,
		reason: 'wait-for-inactive-window',
	};
};

const handleSend = ({ conversationId, text, attachments, replyToMessageId, replyToMessage }) => {
	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	invalidateConversationRatingEligibility(conversation);

	const attachmentPayload = (attachments || []).map((file, index) => ({
		id: Date.now() + index,
		name: file.name,
		url: URL.createObjectURL(file),
		mimeType: file.type || 'application/octet-stream',
		sizeKb: Math.max(1, Math.ceil((file.size || 0) / 1024)),
		isImage: String(file.type || '').startsWith('image/'),
		isAudio: String(file.type || '').startsWith('audio/'),
	}));

	const pendingId = optimisticMessageId;
	optimisticMessageId -= 1;

	conversation.messages.push({
		id: pendingId,
		senderId: props.currentUserId,
		senderName: 'You',
		text,
		replyToMessageId: replyToMessageId ? Number(replyToMessageId) : null,
		repliedMessage: replyToMessage
			? {
				id: Number(replyToMessage.id || 0),
				senderId: 0,
				senderName: String(replyToMessage.senderName || 'User'),
				text: String(replyToMessage.text || ''),
				hasAttachments: Boolean(replyToMessage.hasAttachments),
				attachmentPreview: replyToMessage.attachmentPreview
					? {
						name: String(replyToMessage.attachmentPreview.name || 'Attachment'),
						url: String(replyToMessage.attachmentPreview.url || '#'),
						isImage: Boolean(replyToMessage.attachmentPreview.isImage || false),
					}
					: null,
			}
			: null,
		status: 'Sending',
		createdAt: new Date().toISOString(),
		avatar: currentUserAvatar.value,
		attachments: attachmentPayload,
		pendingFiles: attachments || [],
	});

	refreshConversationPreview(conversation);
	moveConversationToTop(conversationId);

	const formData = new FormData();
	formData.append('conversationId', String(conversationId));
	formData.append('text', text || '');
	if (replyToMessageId) {
		formData.append('replyToMessageId', String(replyToMessageId));
	}

	for (const file of attachments || []) {
		formData.append('attachments[]', file);
	}

	window.axios.post(route('chat.send'), formData, {
		headers: {
			'Content-Type': 'multipart/form-data',
		},
	}).then(({ data }) => {
		const target = conversation.messages.find((item) => item.id === pendingId);
		if (!target) {
			return;
		}

		const persistedMessage = normalizeMessage(data?.message || {});
		Object.assign(target, {
			...persistedMessage,
			status: 'Sent',
			pendingFiles: [],
		});
		refreshConversationPreview(conversation);

		setTimeout(() => {
			const persisted = conversation.messages.find((item) => item.id === target.id);
			if (!persisted || persisted.status === 'Seen') {
				return;
			}

			persisted.status = String(data?.status || 'Delivered');
		}, 260);
	}).catch((error) => {
		const target = conversation.messages.find((item) => item.id === pendingId);
		if (target) {
			target.status = 'Failed';
		}

		const messageText = error?.response?.status === 403
			? String(error?.response?.data?.message || 'You cannot send a message in this conversation.')
			: 'Failed to send message. Please retry.';

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: messageText,
				timeout: 4200,
			},
		}));
	});
};

const handleRetryMessage = ({ conversationId, messageId }) => {
	const conversation = findConversation(conversationId);
	if (!conversation) {
		return;
	}

	const message = conversation.messages.find((item) => item.id === Number(messageId));
	if (!message || message.status !== 'Failed') {
		return;
	}

	message.status = 'Sending';

	const formData = new FormData();
	formData.append('conversationId', String(conversationId));
	formData.append('text', message.text || '');
	if (message.replyToMessageId) {
		formData.append('replyToMessageId', String(message.replyToMessageId));
	}

	for (const file of message.pendingFiles || []) {
		formData.append('attachments[]', file);
	}

	window.axios.post(route('chat.send'), formData, {
		headers: {
			'Content-Type': 'multipart/form-data',
		},
	}).then(({ data }) => {
		const persistedMessage = normalizeMessage(data?.message || {});
		Object.assign(message, {
			...persistedMessage,
			status: 'Sent',
			pendingFiles: [],
		});
		refreshConversationPreview(conversation);
		moveConversationToTop(conversationId);

		setTimeout(() => {
			const persisted = conversation.messages.find((item) => item.id === message.id);
			if (!persisted || persisted.status === 'Seen') {
				return;
			}

			persisted.status = String(data?.status || 'Delivered');
		}, 260);
	}).catch((error) => {
		message.status = 'Failed';

		if (error?.response?.status === 403) {
			window.dispatchEvent(new CustomEvent('app:toast', {
				detail: {
					type: 'error',
					message: String(error?.response?.data?.message || 'You cannot send a message in this conversation.'),
					timeout: 3600,
				},
			}));
		}
	});
};

const handleSelectConversation = async (conversationId) => {
	const nextId = Number(conversationId);
	if (!nextId) {
		return;
	}

	activeConversationId.value = nextId;

	const conversation = findConversation(nextId);
	if (!conversation) {
		return;
	}

	await ensureConversationMessagesLoaded(nextId);

	const latestConversation = findConversation(nextId);
	if (!latestConversation) {
		return;
	}

	latestConversation.unreadCount = 0;

	const unreadIds = latestConversation.messages
		.filter((message) => message.senderId !== props.currentUserId && message.status !== 'Seen')
		.map((message) => message.id);

	markMessagesRead(nextId, unreadIds);

	window.history.replaceState({}, '', `${route('chat.index')}?conversation=${nextId}`);
};

const handleLoadOlderMessages = ({ conversationId }) => {
	const id = Number(conversationId || 0);
	const conversation = findConversation(id);
	if (!conversation || !conversation.hasMoreMessages) {
		return;
	}

	loadConversationMessages(id, {
		beforeMessageId: Number(conversation.oldestLoadedMessageId || 0),
		prepend: true,
	});
};

const handleDeleteConversation = (conversationId) => {
	confirmingDeleteConversationId.value = conversationId;
};

const closeDeleteConversationModal = () => {
	confirmingDeleteConversationId.value = null;
};

const closeBlockUserModal = () => {
	confirmingBlockConversationId.value = null;
};

const closeUnblockUserModal = () => {
	confirmingUnblockConversation.value = null;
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

const confirmBlockUser = () => {
	const conversationId = confirmingBlockConversationId.value;
	if (!conversationId) {
		return;
	}

	confirmingBlockConversationId.value = null;

	window.axios.post(route('chat.conversations.block', conversationId)).then(({ data }) => {
		const removedConversationId = Number(data?.conversationId || conversationId);
		localConversations.value = localConversations.value.filter((item) => item.id !== removedConversationId);

		if (activeConversationId.value === removedConversationId) {
			activeConversationId.value = localConversations.value[0]?.id || null;
		}

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'success',
				message: 'User has been blocked and moved to your blocked users list.',
				timeout: 2600,
			},
		}));
	}).catch(() => {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Unable to block this user right now.',
				timeout: 3000,
			},
		}));
	});
};

const confirmUnblockUser = () => {
	const pending = confirmingUnblockConversation.value;
	if (!pending?.partnerId) {
		return;
	}

	window.axios.delete(route('blocked-users.destroy', pending.partnerId)).then(() => {
		const conversation = findConversation(pending.conversationId);
		if (conversation) {
			conversation.blockedByMe = false;
		}

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'success',
				message: `${pending.title || 'User'} has been unblocked.`,
				timeout: 2600,
			},
		}));
		confirmingUnblockConversation.value = null;
	}).catch(() => {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Unable to unblock this user right now.',
				timeout: 3200,
			},
		}));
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

const handleMessageAction = ({ action, conversationId, message, emoji }) => {
	if (!action || !message) {
		return;
	}

	if (action === 'reply') {
		composerAction.value = {
			token: Date.now(),
			type: 'reply',
			conversationId: Number(conversationId || 0),
			message: normalizeMessage(message),
		};
		return;
	}

	if (action === 'forward') {
		forwardingPayload.value = {
			conversationId: Number(conversationId || 0),
			message,
		};
		selectedForwardConversationIds.value = [];
		forwardSearchQuery.value = '';
		return;
	}

	if (action === 'copy') {
		navigator.clipboard?.writeText(String(message.text || '')).then(() => {
			window.dispatchEvent(new CustomEvent('app:toast', {
				detail: {
					type: 'success',
					message: 'Message copied to clipboard.',
					timeout: 2200,
				},
			}));
		});
		return;
	}

	if (action === 'react') {
		const targetConversation = findConversation(Number(conversationId || 0));
		if (!targetConversation) {
			return;
		}

		const reaction = String(emoji || '👍').trim();
		const targetMessageId = Number(message.id || 0);
		const targetMessage = targetConversation.messages.find((item) => Number(item.id) === targetMessageId);
		if (!targetMessage || !reaction) {
			return;
		}

		// Optimistic update scoped to this user only, preserving other users' reactions.
		const myUserId = Number(props.currentUserId || 0);
		const previousReactions = Array.isArray(targetMessage.reactions)
			? targetMessage.reactions.map((item) => ({ ...item }))
			: [];
		const previousMine = previousReactions.find((item) => Number(item?.userId || 0) === myUserId);
		const nextReactions = previousReactions.filter((item) => Number(item?.userId || 0) !== myUserId);

		if (String(previousMine?.emoji || '').trim() !== reaction) {
			nextReactions.push({
				emoji: reaction,
				userId: myUserId,
				userName: String(currentUserName.value || 'You'),
				userAvatar: String(currentUserAvatar.value || '/images/avatar-default.svg'),
			});
		}

		applyReactionsToMessage(targetMessage, nextReactions);

		window.axios.post(route('chat.messages.react', targetMessageId), {
			emoji: reaction,
		}).then(({ data }) => {
			const payloadMessage = normalizeMessage(data?.message || {});
			const index = targetConversation.messages.findIndex((item) => Number(item.id) === Number(payloadMessage.id));
			if (index >= 0) {
				targetConversation.messages[index] = {
					...targetConversation.messages[index],
					...payloadMessage,
				};
			}
		}).catch(() => {
			applyReactionsToMessage(targetMessage, previousReactions);
			window.dispatchEvent(new CustomEvent('app:toast', {
				detail: {
					type: 'error',
					message: 'Unable to update reaction right now.',
					timeout: 2200,
				},
			}));
		});
		return;
	}

	if (action === 'delete') {
		window.axios.delete(route('chat.messages.destroy', message.id)).then(() => {
			handleMessageDeleted({
				conversationId,
				messageId: message.id,
			});
		}).catch(() => {
			window.dispatchEvent(new CustomEvent('app:toast', {
				detail: {
					type: 'error',
					message: 'Unable to delete that message.',
					timeout: 3200,
				},
			}));
		});
		return;
	}

	if (action === 'report') {
		reportingPayload.value = {
			conversationId: Number(conversationId || 0),
			message,
		};
		reportingReason.value = '';
		return;
	}
};

const closeForwardModal = () => {
	if (isSubmittingForward.value) {
		return;
	}

	forwardingPayload.value = null;
	selectedForwardConversationIds.value = [];
	forwardSearchQuery.value = '';
};

const confirmForwardMessage = async () => {
	if (!forwardingPayload.value?.message || !selectedForwardConversationIds.value.length || isSubmittingForward.value) {
		return;
	}

	isSubmittingForward.value = true;

	try {
		const targetConversationIds = Array.from(new Set(selectedForwardConversationIds.value.map((id) => Number(id)).filter((id) => id > 0)));
		const results = await Promise.allSettled(targetConversationIds.map((targetConversationId) => {
			return window.axios.post(route('chat.messages.forward', forwardingPayload.value.message.id), {
				targetConversationId,
			});
		}));
		const fulfilled = results
			.filter((result) => result.status === 'fulfilled')
			.map((result) => result.value);

		for (const response of fulfilled) {
			const data = response?.data || {};
			const targetConversation = findConversation(data?.conversationId || 0);
			if (!targetConversation) {
				continue;
			}

			mergeServerMessage(targetConversation, data?.message || {});
			refreshConversationPreview(targetConversation);
			moveConversationToTop(targetConversation.id);
		}

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: fulfilled.length ? 'success' : 'error',
				message: fulfilled.length === targetConversationIds.length
					? (targetConversationIds.length > 1
						? `Message forwarded to ${targetConversationIds.length} chats.`
						: 'Message forwarded successfully.')
					: fulfilled.length
						? `Forwarded to ${fulfilled.length} of ${targetConversationIds.length} chats.`
						: 'Unable to forward this message right now.',
				timeout: 2200,
			},
		}));

		if (fulfilled.length) {
			closeForwardModal();
		}
	} catch {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Unable to forward this message right now.',
				timeout: 3000,
			},
		}));
	} finally {
		isSubmittingForward.value = false;
	}
};

const isForwardConversationSelected = (conversationId) => {
	return selectedForwardConversationIds.value.includes(Number(conversationId));
};

const toggleForwardConversationSelection = (conversationId) => {
	const id = Number(conversationId || 0);
	if (!id || isSubmittingForward.value) {
		return;
	}

	if (isForwardConversationSelected(id)) {
		selectedForwardConversationIds.value = selectedForwardConversationIds.value.filter((item) => Number(item) !== id);
		return;
	}

	selectedForwardConversationIds.value = [...selectedForwardConversationIds.value, id];
};

const closeReportModal = () => {
	if (isSubmittingReport.value) {
		return;
	}

	reportingPayload.value = null;
	reportingReason.value = '';
};

const confirmReportMessage = async () => {
	if (!reportingPayload.value?.message?.id || isSubmittingReport.value) {
		return;
	}

	isSubmittingReport.value = true;

	try {
		await window.axios.post(route('chat.messages.report', reportingPayload.value.message.id), {
			reason: String(reportingReason.value || '').trim(),
		});

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'success',
				message: 'Message reported. Thank you for the feedback.',
				timeout: 2400,
			},
		}));

		closeReportModal();
	} catch {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Unable to report this message right now.',
				timeout: 3200,
			},
		}));
	} finally {
		isSubmittingReport.value = false;
	}
};

const handleHeaderAction = ({ action }) => {
	window.dispatchEvent(new CustomEvent('app:toast', {
		detail: {
			type: 'info',
			message: `${action.charAt(0).toUpperCase()}${action.slice(1)} action is not wired yet.`,
			timeout: 2200,
		},
	}));
};

const ratingReasonMessage = (reason) => {
	if (reason === 'already-rated') {
		return 'You already rated this seller.';
	}

	if (reason === 'only-buyer-can-rate') {
		return 'Only the buyer can rate this seller.';
	}

	if (reason === 'more-exchange-needed') {
		return 'Keep chatting a bit more before rating this seller.';
	}

	if (reason === 'wait-for-inactive-window') {
		return 'Please wait for 48 hours of inactivity before rating this seller.';
	}

	return 'This conversation is not eligible for rating yet.';
};

const closeSellerRatingModal = () => {
	if (isSubmittingSellerRating.value) {
		return;
	}

	ratingPayload.value = null;
	selectedSellerRating.value = 0;
	sellerRatingComment.value = '';
};

const openSellerRatingModal = (conversationId, conversation) => {
	const id = Number(conversationId || 0);
	const targetConversation = conversation || findConversation(id);
	if (!id || !targetConversation) {
		return;
	}

	const rating = targetConversation.rating || {};
	if (!rating.canRateSeller) {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'info',
				message: ratingReasonMessage(String(rating.reason || 'not-eligible')),
				timeout: 2800,
			},
		}));
		return;
	}

	ratingPayload.value = {
		conversationId: id,
		sellerName: String(targetConversation.title || 'Seller'),
	};
	selectedSellerRating.value = 0;
	sellerRatingComment.value = '';
};

const submitSellerRating = async () => {
	if (!ratingPayload.value?.conversationId || isSubmittingSellerRating.value) {
		return;
	}

	let closeModalAfterSubmit = false;

	if (selectedSellerRating.value < 1 || selectedSellerRating.value > 5) {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: 'Please select a star rating from 1 to 5.',
				timeout: 2600,
			},
		}));
		return;
	}

	isSubmittingSellerRating.value = true;

	try {
		const latestConversation = await fetchConversationSummary(ratingPayload.value.conversationId);
		if (!latestConversation?.rating?.canRateSeller) {
			window.dispatchEvent(new CustomEvent('app:toast', {
				detail: {
					type: 'info',
					message: ratingReasonMessage(String(latestConversation?.rating?.reason || 'not-eligible')),
					timeout: 2800,
				},
			}));

			closeSellerRatingModal();
			return;
		}

		const { data } = await window.axios.post(
			route('chat.conversations.rate-seller', ratingPayload.value.conversationId),
			{
				rating: Number(selectedSellerRating.value),
				comment: String(sellerRatingComment.value || '').trim() || null,
			}
		);

		const conversation = findConversation(ratingPayload.value.conversationId);
		if (conversation) {
			conversation.rating = {
				...(conversation.rating || {}),
				canRateSeller: false,
				alreadyRated: true,
				reason: 'already-rated',
				userRating: {
					rating: Number(data?.review?.rating || selectedSellerRating.value),
					comment: String(data?.review?.comment || sellerRatingComment.value || ''),
					createdAt: String(data?.review?.createdAt || new Date().toISOString()),
				},
				sellerAverage: Number(data?.sellerRating?.average || conversation.rating?.sellerAverage || 0),
				sellerReviewsCount: Number(data?.sellerRating?.count || conversation.rating?.sellerReviewsCount || 0),
			};
		}

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'success',
				message: String(data?.message || 'Thanks for rating this seller.'),
				timeout: 2600,
			},
		}));

		closeModalAfterSubmit = true;
	} catch (error) {
		if (Number(error?.response?.status || 0) === 422 && ratingPayload.value?.conversationId) {
			await fetchConversationSummary(ratingPayload.value.conversationId);
		}

		const fallbackMessage = 'Unable to submit your rating right now.';
		const serverMessage = String(error?.response?.data?.errors?.conversation?.[0]
			|| error?.response?.data?.errors?.rating?.[0]
			|| error?.response?.data?.message
			|| fallbackMessage);

		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'error',
				message: serverMessage,
				timeout: 3200,
			},
		}));
	} finally {
		isSubmittingSellerRating.value = false;

		if (closeModalAfterSubmit) {
			closeSellerRatingModal();
		}
	}
};

const handlePanelAction = ({ action, conversationId, conversation }) => {
	if (action === 'rate-seller') {
		openSellerRatingModal(conversationId, conversation);
		return;
	}

	if (action === 'block-user') {
		confirmingBlockConversationId.value = Number(conversationId || 0);
		return;
	}

	if (action === 'unblock-user') {
		confirmingUnblockConversation.value = {
			conversationId: Number(conversationId || 0),
			partnerId: Number(conversation?.partnerId || 0),
			title: String(conversation?.title || 'User'),
		};
		return;
	}

	if (action === 'report-user') {
		window.dispatchEvent(new CustomEvent('app:toast', {
			detail: {
				type: 'info',
				message: 'User has been reported.',
				timeout: 2600,
			},
		}));
	}
};
</script>

<template>
	<Head title="Messages" />

	<AuthenticatedLayout :show-page-header="false">

		<section class="p-4 md:p-6 space-y-4 animate-rise">
			<div class="glass-panel rounded-2xl p-5">
				<div class="flex flex-wrap items-center justify-between gap-3">
					<p class="text-sm text-slate-600 dark:text-slate-300">Talk to sellers, negotiate offers, and manage your conversations in one inbox.</p>
					<Link
						:href="route('blocked-users.index')"
						class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
					>
						Manage blocked users
					</Link>
				</div>
			</div>

			<ChatWindow
				:conversations="normalizedConversations"
				:current-user-id="props.currentUserId"
				:current-user-name="currentUserName"
				:current-user-avatar="currentUserAvatar"
				:initial-conversation-id="props.initialConversationId"
				:typing-by-conversation="typingByConversation"
				:online-by-conversation="onlineByConversation"
				:loading-older-by-conversation="loadingOlderByConversation"
				:composer-action="composerAction"
				:error-message="props.errors.text || ''"
				@send="handleSend"
				@select-conversation="handleSelectConversation"
				@delete-conversation="handleDeleteConversation"
				@typing-start="handleTypingStart"
				@typing-stop="handleTypingStop"
				@retry-message="handleRetryMessage"
				@message-action="handleMessageAction"
				@header-action="handleHeaderAction"
				@panel-action="handlePanelAction"
				@load-older-messages="handleLoadOlderMessages"
			/>

			<UiModal
				:show="Boolean(ratingPayload)"
				title="Rate seller"
				size="small"
				@close="closeSellerRatingModal"
			>
				<p class="text-sm text-slate-600 dark:text-slate-300">
					How was your experience with {{ ratingPayload?.sellerName || 'this seller' }}?
				</p>

				<div class="mt-4 flex items-center justify-center gap-2">
					<button
						v-for="star in 5"
						:key="`seller-rating-${star}`"
						type="button"
						class="text-3xl leading-none transition"
						:class="star <= selectedSellerRating ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600'"
						@click="selectedSellerRating = star"
					>
						★
					</button>
				</div>

				<textarea
					v-model="sellerRatingComment"
					rows="3"
					maxlength="500"
					placeholder="Optional comment"
					class="mt-4 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
				/>

				<template #footer>
					<SecondaryButton @click="closeSellerRatingModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
						:disabled="isSubmittingSellerRating"
						@click="submitSellerRating"
					>
						{{ isSubmittingSellerRating ? 'Submitting...' : 'Submit rating' }}
					</button>
				</template>
			</UiModal>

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

			<UiModal
				:show="Boolean(confirmingBlockConversationId)"
				title="Block user"
				size="small"
				@close="closeBlockUserModal"
			>
				<template #icon>
					<div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-rose-500/70 bg-rose-500/10">
						<svg class="h-6 w-6 text-rose-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
							<path d="m8.5 8.5 7 7m0-7-7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
						</svg>
					</div>
				</template>

				<p>Block this user from messaging you?</p>

				<template #footer>
					<SecondaryButton @click="closeBlockUserModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700"
						@click="confirmBlockUser"
					>
						Block user
					</button>
				</template>
			</UiModal>

			<UiModal
				:show="Boolean(confirmingUnblockConversation)"
				title="Unblock user"
				size="small"
				@close="closeUnblockUserModal"
			>
				<p>
					Unblock <span class="font-semibold">{{ confirmingUnblockConversation?.title || 'this user' }}</span>?
					They will be able to message you again.
				</p>

				<template #footer>
					<SecondaryButton @click="closeUnblockUserModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
						@click="confirmUnblockUser"
					>
						Unblock user
					</button>
				</template>
			</UiModal>

			<UiModal
				:show="Boolean(forwardingPayload)"
				title="Forward message"
				size="small"
				@close="closeForwardModal"
			>
				<div class="space-y-4 text-left">
					<div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-800/70">
						<p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Forwarding</p>
						<p class="mt-1 line-clamp-2 text-sm text-slate-700 dark:text-slate-200">
							{{ forwardingPayload?.message?.text || (forwardingPayload?.message?.attachments?.length ? 'Attachment message' : 'Message') }}
						</p>
					</div>

					<div class="relative">
						<input
							v-model="forwardSearchQuery"
							type="text"
							placeholder="Search people"
							class="w-full rounded-xl border border-slate-300 bg-white px-10 py-2.5 text-sm text-slate-700 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
						>
						<svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/>
							<path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
						</svg>
					</div>

					<p v-if="selectedForwardConversationIds.length" class="text-xs text-slate-500 dark:text-slate-400">
						Selected: {{ selectedForwardConversationIds.length }}
					</p>

					<div class="max-h-72 space-y-1 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 dark:border-slate-700 dark:bg-slate-900">
						<button
							v-for="conversation in filteredForwardConversations"
							:key="conversation.id"
							type="button"
							class="flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left transition"
							:class="isForwardConversationSelected(conversation.id) ? 'bg-emerald-50 dark:bg-emerald-950/30' : 'hover:bg-slate-100 dark:hover:bg-slate-800'"
							@click="toggleForwardConversationSelection(conversation.id)"
						>
							<img :src="conversation.avatar" :alt="conversation.title" class="h-10 w-10 rounded-full object-cover">
							<div class="min-w-0 flex-1">
								<p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ conversation.title }}</p>
								<p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ conversation.lastMessage || conversation.partnerEmail || 'Conversation' }}</p>
							</div>
							<div class="flex h-5 w-5 items-center justify-center rounded-full border" :class="isForwardConversationSelected(conversation.id) ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 dark:border-slate-600'">
								<svg v-if="isForwardConversationSelected(conversation.id)" class="h-3 w-3" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
						</button>

						<p v-if="!filteredForwardConversations.length" class="px-2 py-6 text-center text-sm text-slate-500 dark:text-slate-400">
							No conversations found.
						</p>
					</div>
				</div>

				<template #footer>
					<SecondaryButton :disabled="isSubmittingForward" @click="closeForwardModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
						:disabled="!selectedForwardConversationIds.length || isSubmittingForward"
						@click="confirmForwardMessage"
					>
						{{ isSubmittingForward ? 'Forwarding...' : 'Forward' }}
					</button>
				</template>
			</UiModal>

			<UiModal
				:show="Boolean(reportingPayload)"
				title="Report message"
				size="small"
				@close="closeReportModal"
			>
				<div class="space-y-3">
					<p class="text-sm text-slate-600 dark:text-slate-300">Share what is wrong with this message (optional).</p>
					<textarea
						v-model="reportingReason"
						rows="3"
						maxlength="500"
						class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
						placeholder="Reason (optional)"
					/>
				</div>

				<template #footer>
					<SecondaryButton :disabled="isSubmittingReport" @click="closeReportModal">Cancel</SecondaryButton>
					<button
						type="button"
						class="inline-flex items-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
						:disabled="isSubmittingReport"
						@click="confirmReportMessage"
					>
						{{ isSubmittingReport ? 'Reporting...' : 'Submit report' }}
					</button>
				</template>
			</UiModal>
		</section>
	</AuthenticatedLayout>
</template>
