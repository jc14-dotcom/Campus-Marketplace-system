<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ChatWindow from '@/Components/Chat/ChatWindow.vue';
import { normalizeConversation } from '@/types/contracts';

const props = defineProps({
	currentUserId: {
		type: Number,
		required: true,
	},
	conversations: {
		type: Array,
		default: () => [],
	},
	errors: {
		type: Object,
		default: () => ({}),
	},
});

const localConversations = ref(props.conversations.map((item) => normalizeConversation(item)));
const normalizedConversations = computed(() => localConversations.value.map((item) => normalizeConversation(item)));

const handleSend = ({ conversationId, text }) => {
	const conversation = localConversations.value.find((item) => item.id === conversationId);
	if (!conversation) {
		return;
	}

	conversation.messages.push({
		id: Date.now(),
		senderId: props.currentUserId,
		senderName: 'You',
		text,
		status: 'Sent',
		createdAt: new Date().toISOString(),
		avatar: '/images/avatar-default.svg',
	});

	conversation.lastMessage = text;

	router.post('/chat/messages', {
		conversationId,
		text,
	}, {
		preserveScroll: true,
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
				<h1 class="text-2xl font-semibold text-slate-900 dark:text-slate-100">Messages</h1>
				<p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Talk to sellers, negotiate offers, and track updates in one place.</p>
			</div>

			<ChatWindow
				:conversations="normalizedConversations"
				:current-user-id="props.currentUserId"
				:error-message="props.errors.text || ''"
				@send="handleSend"
			/>
		</section>
	</AuthenticatedLayout>
</template>
