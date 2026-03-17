<template>
	<aside class="h-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white/85 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-900/80">
		<div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
			<p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Conversations</p>
			<p class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">Messages</p>
		</div>

		<div v-if="!conversations.length" class="p-5 text-sm text-slate-500 dark:text-slate-400">
			No conversations yet. Start chatting from a product page.
		</div>

		<ul v-else class="max-h-[68vh] overflow-auto divide-y divide-slate-100 dark:divide-slate-800 md:max-h-[70vh]">
			<li v-for="conversation in conversations" :key="conversation.id" class="group relative">
				<button
					type="button"
					class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/70"
					:class="selectedId === conversation.id ? 'bg-emerald-50 dark:bg-emerald-900/20' : ''"
					@click="selectConversation(conversation.id)"
				>
					<img class="h-10 w-10 shrink-0 rounded-full object-cover ring-2 ring-slate-200 dark:ring-slate-700" :src="conversation.avatar" :alt="conversation.title">

					<div class="min-w-0 flex-1">
						<div class="flex items-start justify-between gap-2">
							<div class="min-w-0">
								<p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ conversation.title }}</p>
								<p v-if="conversation.subtitle" class="truncate text-[11px] text-slate-400 dark:text-slate-500">{{ conversation.subtitle }}</p>
							</div>
							<span class="shrink-0 text-[11px] text-slate-400 dark:text-slate-500">{{ formatTime(conversation.lastMessageAt) }}</span>
						</div>
						<div class="mt-1 flex items-center gap-2">
							<p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ conversation.lastMessage || 'No messages yet.' }}</p>
							<span
								v-if="conversation.unreadCount > 0"
								class="inline-flex shrink-0 items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold text-white"
							>
								{{ conversation.unreadCount > 99 ? '99+' : conversation.unreadCount }}
							</span>
						</div>
					</div>
				</button>

				<button
					type="button"
					class="absolute right-3 top-2.5 rounded-lg p-1.5 text-slate-400 opacity-0 transition hover:bg-rose-50 hover:text-rose-600 group-hover:opacity-100 dark:hover:bg-rose-950/30"
					@click.stop="emit('delete', conversation.id)"
				>
					<span class="sr-only">Delete conversation</span>
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M9 3h6m-9 4h12m-1 0-.7 11.1A2 2 0 0 1 14.3 20H9.7a2 2 0 0 1-1.99-1.9L7 7m3 4v5m4-5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
			</li>
		</ul>
	</aside>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
	conversations: {
		type: Array,
		default: () => [],
	},
	modelValue: {
		type: [Number, String, null],
		default: null,
	},
});
const emit = defineEmits(['update:modelValue', 'select', 'delete']);
const selectedId = computed(() => props.modelValue);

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

	return new Intl.DateTimeFormat('en-US', {
		month: 'short',
		day: 'numeric',
		hour: '2-digit',
		minute: '2-digit',
	}).format(date);
};
</script>
