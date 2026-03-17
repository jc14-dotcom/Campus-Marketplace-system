<template>
	<aside class="glass-panel overflow-hidden rounded-2xl">
		<div class="border-b border-slate-200 dark:border-slate-700 px-4 py-3">
			<p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Conversations</p>
		</div>
		<ul class="max-h-56 overflow-auto divide-y divide-slate-100 dark:divide-slate-800 md:max-h-none">
			<li v-for="conversation in conversations" :key="conversation.id">
				<button
					type="button"
					class="w-full px-4 py-3 text-left hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
					:class="selectedId === conversation.id ? 'bg-emerald-50 dark:bg-emerald-900/20' : ''"
					@click="selectConversation(conversation.id)"
				>
					<p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ conversation.title }}</p>
					<p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ conversation.lastMessage }}</p>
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

const emit = defineEmits(['update:modelValue', 'select']);
const selectedId = computed(() => props.modelValue);

const selectConversation = (id) => {
	emit('update:modelValue', id);
	emit('select', id);
};
</script>
