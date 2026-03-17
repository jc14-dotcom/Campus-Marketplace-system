<template>
    <aside class="glass-panel w-full rounded-2xl p-6">
        <div class="flex flex-col items-center">
            <img class="w-20 h-20 mb-4 rounded-full object-cover ring-4 ring-emerald-100" :src="seller.avatar" :alt="seller.name">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.name }}</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ seller.role }}</p>

            <div class="mt-4 flex items-center gap-2 rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                <span class="h-2 w-2 rounded-full bg-emerald-500" />
                Usually replies in under 1 hour
            </div>

            <div v-if="showActions" class="flex mt-4 gap-3 w-full">
                <button
                    type="button"
                    class="flex-1 inline-flex justify-center items-center text-white bg-emerald-600 hover:bg-emerald-700 focus:ring-4 focus:ring-emerald-300 shadow-xs font-medium leading-5 rounded-xl text-sm px-4 py-2.5 focus:outline-none"
                    @click="$emit('follow', seller)"
                >
                    Follow
                </button>
                <button
                    type="button"
                    class="flex-1 inline-flex justify-center items-center text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700 focus:ring-4 focus:ring-slate-300 dark:focus:ring-slate-600 shadow-xs font-medium leading-5 rounded-xl text-sm px-4 py-2.5 focus:outline-none"
                    @click="$emit('message', seller)"
                >
                    Message
                </button>
            </div>
        </div>
    </aside>
</template>

<script setup>
defineProps({
    seller: {
        type: Object,
        required: true,
    },
    showActions: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['follow', 'message']);
</script>

