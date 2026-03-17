<template>
	<form class="flex flex-col gap-2 border-t border-slate-200 bg-white/80 p-3 dark:border-slate-700 dark:bg-slate-900/80" @submit.prevent="submitMessage">
		<div v-if="selectedFiles.length" class="flex flex-wrap gap-2">
			<span v-for="(file, index) in selectedFiles" :key="`${file.name}-${index}`" class="inline-flex items-center gap-2 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
				{{ file.name }}
				<button type="button" class="text-slate-400 hover:text-rose-500" @click="removeFile(index)">x</button>
			</span>
		</div>

		<div class="flex flex-col items-stretch gap-2 sm:flex-row sm:items-center">
			<input
				v-model="localValue"
				type="text"
				class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
				:placeholder="placeholder"
				:disabled="disabled"
				@input="onInput"
			>

			<label class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
				Attach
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
				class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 sm:w-auto"
				:disabled="disabled || (!localValue.trim() && !selectedFiles.length)"
			>
				{{ sendLabel }}
			</button>
		</div>
	</form>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';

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
});

const emit = defineEmits(['update:modelValue', 'send', 'typing-start', 'typing-stop']);
const localValue = ref(props.modelValue);
const selectedFiles = ref([]);
const fileInput = ref(null);
let typingTimer = null;
const isTyping = ref(false);

watch(() => props.modelValue, (nextValue) => {
	localValue.value = nextValue;
});

const onInput = () => {
	emit('update:modelValue', localValue.value);

	if (!isTyping.value && localValue.value.trim() !== '') {
		isTyping.value = true;
		emit('typing-start');
	}

	clearTimeout(typingTimer);
	typingTimer = setTimeout(() => {
		if (isTyping.value) {
			isTyping.value = false;
			emit('typing-stop');
		}
	}, 1200);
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
};
</script>
