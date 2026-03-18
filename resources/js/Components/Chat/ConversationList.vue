<template>
	<aside class="h-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white/85 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-900/80">
		<div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
			<p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Conversations</p>
			<p class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">Messages</p>
			<div class="mt-3">
				<label class="sr-only" for="chat-conversation-search">Search conversations</label>
				<input
					id="chat-conversation-search"
					v-model="searchText"
					type="search"
					placeholder="Search"
					class="w-full rounded-xl border border-slate-300/80 bg-white px-3 py-2 text-sm text-slate-700 outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-emerald-500 dark:focus:ring-emerald-900/40"
				>
			</div>
		</div>

		<div v-if="!filteredConversations.length" class="p-5 text-sm text-slate-500 dark:text-slate-400">
			No conversations yet. Start chatting from a product page.
		</div>

		<ul v-else class="max-h-[68vh] overflow-auto divide-y divide-slate-100 dark:divide-slate-800 md:max-h-[70vh]">
			<li v-for="conversation in filteredConversations" :key="conversation.id" class="group relative">
				<button
					type="button"
					class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/70"
					:class="selectedId === conversation.id ? 'bg-emerald-50 dark:bg-emerald-900/20' : ''"
					@click="selectConversation(conversation.id)"
				>
					<UserAvatar
						size="md"
						:src="conversation.avatar"
						:alt="conversation.title"
						:show-dot="presenceStatus(conversation.id) !== 'unknown'"
						:status="presenceStatus(conversation.id)"
						dot-position="top-right"
					/>

					<div class="min-w-0 flex-1">
						<div class="flex items-start justify-between gap-3">
							<div class="min-w-0">
								<p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ conversation.title }}</p>
								<p class="mt-1 truncate text-xs" :class="typingByConversation[String(conversation.id)] ? 'font-medium text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
									{{ typingByConversation[String(conversation.id)] || conversation.lastMessage || 'No messages yet.' }}
								</p>
							</div>

							<div class="flex shrink-0 flex-col items-end gap-1">
								<span class="text-[11px] text-slate-400 dark:text-slate-500">{{ formatTime(conversation.lastMessageAt) }}</span>
								<span
									v-if="conversation.unreadCount > 0"
									class="inline-flex items-center justify-center rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300"
								>
									{{ conversation.unreadCount > 99 ? '99+' : conversation.unreadCount }}
								</span>
							</div>
						</div>
					</div>
				</button>
			</li>
		</ul>
	</aside>
</template>

<script setup>
import { computed, ref } from 'vue';
import UserAvatar from '@/Components/User/UserAvatar.vue';

const props = defineProps({
	conversations: {
		type: Array,
		default: () => [],
	},
	modelValue: {
		type: [Number, String, null],
		default: null,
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
const emit = defineEmits(['update:modelValue', 'select']);
const selectedId = computed(() => props.modelValue);
const searchText = ref('');

const filteredConversations = computed(() => {
	const query = searchText.value.trim().toLowerCase();
	if (!query) {
		return props.conversations;
	}

	return props.conversations.filter((conversation) => {
		return [conversation.title, conversation.lastMessage]
			.some((value) => String(value || '').toLowerCase().includes(query));
	});
});

const selectConversation = (id) => {
	emit('update:modelValue', id);
	emit('select', id);
};

const formatTime = (value) => {
	if (!value) {
		return '';
	}

	const date = new Date(value);
	if (Number.isNaN(date.getTime())) {
		return '';
	}

	const now = Date.now();
	const delta = now - date.getTime();
	const minute = 60 * 1000;
	const hour = 60 * minute;
	const day = 24 * hour;

	if (delta < hour) {
		return `${Math.max(1, Math.floor(delta / minute))}m`;
	}

	if (delta < day) {
		return `${Math.floor(delta / hour)}h`;
	}

	if (delta < 2 * day) {
		return 'Yesterday';
	}

	if (delta < 7 * day) {
		return `${Math.floor(delta / day)}d`;
	}

	if (delta < 28 * day) {
		return `${Math.max(1, Math.floor(delta / (7 * day)))}w`;
	}

	return new Intl.DateTimeFormat('en-US', {
		month: 'short',
		day: 'numeric',
	}).format(date);
};

const presenceStatus = (conversationId) => {
	const key = String(conversationId);
	if (!(key in (props.onlineByConversation || {}))) {
		return 'unknown';
	}

	return props.onlineByConversation[key] ? 'online' : 'offline';
};
</script>
