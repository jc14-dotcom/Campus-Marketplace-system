<template>
	<section class="grid gap-4 md:grid-cols-[320px_1fr]">
		<ConversationList
			v-model="selectedConversationId"
			:conversations="conversations"
			@select="handleSelect"
			@delete="handleDeleteConversation"
		/>

		<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/85 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-900/80">
			<div class="border-b border-slate-200 bg-white/80 px-4 py-3 dark:border-slate-700 dark:bg-slate-900/80">
				<div>
					<h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ activeConversationTitle }}</h2>
					<p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ activeConversationSubtitle }}</p>
				</div>
			</div>

			<div v-if="loading" class="p-4 text-sm text-slate-500 dark:text-slate-400">Loading conversations...</div>
			<div v-else-if="errorMessage" class="m-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ errorMessage }}</div>
			<div v-else-if="!activeConversation" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
				Select a conversation to view messages.
			</div>
			<div v-else-if="!activeMessages.length" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ emptyMessage }}</div>

			<div v-else class="space-y-4 p-4 h-[56vh] overflow-auto bg-slate-50/60 dark:bg-slate-950/40 md:h-[62vh]">
				<ChatBubble
					v-for="message in activeMessages"
					:key="message.id"
					:message="message"
					:current-user-id="currentUserId"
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
	</section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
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
});

const emit = defineEmits(['send', 'select-conversation', 'delete-conversation', 'typing-start', 'typing-stop']);

const selectedConversationId = ref(props.initialConversationId ?? props.conversations[0]?.id ?? null);
const draft = ref('');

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
const activeConversationSubtitle = computed(() => {
	if (!activeConversation.value) {
		return 'Your secure marketplace chat';
	}

	return activeConversation.value.unreadCount > 0
		? `${activeConversation.value.unreadCount} unread`
		: 'All messages read';
});
const activeMessages = computed(() => activeConversation.value?.messages || []);
const typingLabel = computed(() => {
	if (!selectedConversationId.value) {
		return '';
	}

	return props.typingByConversation?.[String(selectedConversationId.value)] || '';
});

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
</script>
