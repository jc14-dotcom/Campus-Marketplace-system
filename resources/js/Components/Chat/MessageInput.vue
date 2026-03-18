<template>
	<form class="flex flex-col gap-2 border-t border-slate-200 bg-white/80 p-3 dark:border-slate-700 dark:bg-slate-900/80" @submit.prevent="submitMessage">
		<div
			v-if="replyPreview"
			class="rounded-xl border-l-4 border-emerald-500 bg-slate-100/90 px-3 py-2 text-left dark:bg-slate-800/90"
		>
			<div class="flex items-start justify-between gap-3">
				<div class="min-w-0">
					<p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Replying to {{ replyPreview.senderName }}</p>
					<p class="mt-0.5 truncate text-xs text-slate-600 dark:text-slate-300">{{ replyPreviewText }}</p>
				</div>
				<button
					type="button"
					class="shrink-0 rounded-md p-1 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600 dark:hover:bg-slate-700 dark:hover:text-slate-200"
					@click="emit('clear-reply')"
				>
					<span class="sr-only">Cancel reply</span>
					x
				</button>
			</div>
		</div>

		<div v-if="selectedFiles.length" class="flex flex-wrap gap-2">
			<span v-for="(file, index) in selectedFiles" :key="`${file.name}-${index}`" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
				{{ file.name }}
				<button type="button" class="text-slate-400 hover:text-rose-500" @click="removeFile(index)">x</button>
			</span>
		</div>

		<div class="flex items-center gap-2">
			<input
				ref="textInput"
				v-model="localValue"
				type="text"
				class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
				:placeholder="placeholder"
				:disabled="disabled"
				@input="onInput"
				@focus="onFocus"
				@blur="onBlur"
			>

			<label class="inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
				<span class="sr-only">Attach files</span>
				<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M16.5 6.5 9.1 13.9a3 3 0 1 0 4.24 4.24l7.07-7.08a5 5 0 1 0-7.07-7.07L5.93 11.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
				<input
					ref="fileInput"
					type="file"
					class="hidden"
					multiple
					:disabled="disabled"
					accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.doc,.docx"
					@change="onPickFiles"
				>
			</label>

			<button
				type="submit"
				class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-emerald-500 transition hover:bg-emerald-50 hover:text-emerald-600 disabled:cursor-not-allowed disabled:opacity-50 dark:text-emerald-400 dark:hover:bg-emerald-950/30"
				:disabled="disabled || (!localValue.trim() && !selectedFiles.length)"
			>
				<span class="sr-only">{{ sendLabel }}</span>
				<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M21 3 10 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
					<path d="m21 3-7 18-4-7-7-4 18-7Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</button>
		</div>
	</form>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
	modelValue: {
		type: String,
		default: '',
	},
	placeholder: {
		type: String,
		default: 'Type a message...',
	},
	sendLabel: {
		type: String,
		default: 'Send',
	},
	disabled: {
		type: Boolean,
		default: false,
	},
	replyPreview: {
		type: Object,
		default: null,
	},
});

const emit = defineEmits(['update:modelValue', 'send', 'typing-start', 'typing-stop', 'clear-reply']);
const localValue = ref(props.modelValue);
const selectedFiles = ref([]);
const fileInput = ref(null);
const textInput = ref(null);
let typingTimer = null;
let typingHeartbeat = null;
const isTyping = ref(false);
const isFocused = ref(false);

const replyPreviewText = computed(() => {
	if (!props.replyPreview) {
		return '';
	}

	const text = String(props.replyPreview.text || '').replace(/\s+/g, ' ').trim();
	if (text) {
		return text;
	}

	if (props.replyPreview.hasAttachments) {
		return 'Attachment';
	}

	return 'Message';
});

watch(() => props.modelValue, (nextValue) => {
	localValue.value = nextValue;
});

const onInput = () => {
	emit('update:modelValue', localValue.value);

	if (!isTyping.value) {
		isTyping.value = true;
		emit('typing-start');
	}

	clearTimeout(typingTimer);
	typingTimer = setTimeout(() => {
		if (isTyping.value && !isFocused.value) {
			isTyping.value = false;
			emit('typing-stop');
		}
	}, 1200);
};

const startTypingHeartbeat = () => {
	clearInterval(typingHeartbeat);
	typingHeartbeat = setInterval(() => {
		if (!isFocused.value) {
			return;
		}

		emit('typing-start');
	}, 1000);
};

const stopTypingHeartbeat = () => {
	clearInterval(typingHeartbeat);
	typingHeartbeat = null;
};

const onFocus = () => {
	isFocused.value = true;

	if (!isTyping.value) {
		isTyping.value = true;
		emit('typing-start');
	}

	startTypingHeartbeat();
};

const onBlur = () => {
	isFocused.value = false;
	stopTypingHeartbeat();

	if (isTyping.value) {
		isTyping.value = false;
		emit('typing-stop');
	}
};

const onPickFiles = (event) => {
	const files = Array.from(event.target.files || []);
	if (!files.length) {
		return;
	}

	selectedFiles.value = [...selectedFiles.value, ...files].slice(0, 4);

	if (fileInput.value) {
		fileInput.value.value = '';
	}
};

const removeFile = (index) => {
	selectedFiles.value.splice(index, 1);
};

onBeforeUnmount(() => {
	clearTimeout(typingTimer);
	stopTypingHeartbeat();
});

const submitMessage = () => {
	const payload = localValue.value.trim();

	if (!payload && !selectedFiles.value.length) {
		return;
	}

	emit('send', {
		text: payload,
		attachments: selectedFiles.value,
	});
	localValue.value = '';
	selectedFiles.value = [];
	emit('update:modelValue', '');

	if (isTyping.value) {
		isTyping.value = false;
		emit('typing-stop');
	}

	stopTypingHeartbeat();
};

const focusInput = () => {
	textInput.value?.focus();
};

defineExpose({
	focusInput,
});
</script>
