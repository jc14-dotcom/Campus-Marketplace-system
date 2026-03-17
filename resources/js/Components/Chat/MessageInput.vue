<template>
	<form class="flex flex-col items-stretch gap-2 border-t border-slate-200 bg-white/80 p-3 dark:border-slate-700 dark:bg-slate-900/80 sm:flex-row sm:items-center" @submit.prevent="submitMessage">
		<input
			v-model="localValue"
			type="text"
			class="w-full rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2.5 text-sm text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 focus:ring-2 focus:ring-emerald-300 focus:border-emerald-400"
			:placeholder="placeholder"
			:disabled="disabled"
			@input="emit('update:modelValue', localValue)"
		>
		<button
			type="submit"
			class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 sm:w-auto"
			:disabled="disabled"
		>
			{{ sendLabel }}
		</button>
	</form>
</template>

<script setup>
import { ref, watch } from 'vue';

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

const emit = defineEmits(['update:modelValue', 'send']);
const localValue = ref(props.modelValue);

watch(() => props.modelValue, (nextValue) => {
	localValue.value = nextValue;
});

const submitMessage = () => {
	const payload = localValue.value.trim();

	if (!payload) {
		return;
	}

	emit('send', payload);
	localValue.value = '';
	emit('update:modelValue', '');
};
</script>
