<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const open = ref(false);
const root = ref(null);
const page = usePage();

const user = computed(() => page.props.auth?.user ?? {});

const toggle = () => {
    open.value = !open.value;
};

const close = () => {
    open.value = false;
};

const onClickOutside = (event) => {
    if (!root.value) {
        return;
    }

    if (!root.value.contains(event.target)) {
        close();
    }
};

onMounted(() => {
    document.addEventListener('click', onClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', onClickOutside);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            type="button"
            class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="toggle"
        >
            <span class="sr-only">Open user menu</span>
            <img class="me-2 h-8 w-8 rounded-full" src="/images/avatar-default.svg" alt="User avatar">
            <span class="hidden sm:inline">{{ user.name || 'Account' }}</span>
            <svg class="ms-2 h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
        </button>

        <div
            v-if="open"
            class="absolute right-0 z-40 mt-2 w-64 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
        >
            <div class="border-b border-slate-200 p-3 dark:border-slate-700">
                <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ user.name }}</p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ user.email }}</p>
            </div>

            <div class="p-2">
                <Link
                    :href="route('profile.edit')"
                    class="flex w-full items-center rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                    @click="close"
                >
                    Profile
                </Link>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="mt-1 flex w-full items-center rounded-xl px-3 py-2 text-left text-sm font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/30"
                    @click="close"
                >
                    Sign out
                </Link>
            </div>
        </div>
    </div>
</template>
