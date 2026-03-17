<template>
	<button
		type="button"
		class="inline-flex w-full items-center justify-center text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 focus:ring-4 focus:ring-emerald-200 font-semibold leading-5 rounded-xl text-sm px-4 py-2.5 focus:outline-none transition-colors"
		@click="$emit('chat')"
	>
		{{ label }}
	</button>
</template>

<script setup>
defineProps({
	label: {
		type: String,
		default: 'Chat Seller',
	},
});

defineEmits(['chat']);
</script>

