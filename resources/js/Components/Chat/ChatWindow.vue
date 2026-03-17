<template>
	<section class="grid gap-4 md:grid-cols-[280px_1fr]">
		<ConversationList
			v-model="selectedConversationId"
			:conversations="conversations"
		/>

		<div class="glass-panel rounded-2xl overflow-hidden">
			<div class="border-b border-slate-200 dark:border-slate-700 px-4 py-3 bg-white/80 dark:bg-slate-900/80">
				<h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ activeConversationTitle }}</h2>
			</div>

			<div v-if="loading" class="p-4 text-sm text-slate-500 dark:text-slate-400">Loading conversations...</div>
			<div v-else-if="errorMessage" class="m-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ errorMessage }}</div>
			<div v-else-if="!activeMessages.length" class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">{{ emptyMessage }}</div>

			<div v-else class="space-y-4 p-4 max-h-[60vh] md:max-h-[480px] overflow-auto bg-slate-50/60 dark:bg-slate-950/40">
				<ChatBubble
					v-for="message in activeMessages"
					:key="message.id"
					:message="message"
					:current-user-id="currentUserId"
				/>
			</div>

			<MessageInput v-model="draft" :disabled="loading" @send="handleSend" />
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
});

const emit = defineEmits(['send']);

const selectedConversationId = ref(props.initialConversationId ?? props.conversations[0]?.id ?? null);
const draft = ref('');

watch(() => props.initialConversationId, (nextValue) => {
	if (nextValue != null) {
		selectedConversationId.value = nextValue;
	}
});

const activeConversation = computed(() => {
	return props.conversations.find((item) => item.id === selectedConversationId.value) || null;
});

const activeConversationTitle = computed(() => activeConversation.value?.title || 'Conversation');
const activeMessages = computed(() => activeConversation.value?.messages || []);

const handleSend = (text) => {
	if (!selectedConversationId.value) {
		return;
	}

	emit('send', {
		conversationId: selectedConversationId.value,
		text,
	});
};
</script>
