<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import { Head } from '@inertiajs/vue3';
import { useDebouncedSearchSync } from '@/composables/useDebouncedSearchSync';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    blockedUsers: {
        type: Object,
        default: () => ({
            data: [],
            current_page: 1,
            last_page: 1,
            total: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            q: '',
        }),
    },
});

const localBlockedUsers = ref(Array.isArray(props.blockedUsers?.data) ? [...props.blockedUsers.data] : []);
const localTotal = ref(Number(props.blockedUsers?.total || 0));
const confirmingUnblockUser = ref(null);
const isSubmitting = ref(false);
const isListLoading = ref(false);
const localCurrentPage = ref(Number(props.blockedUsers?.current_page || 1));
const localLastPage = ref(Number(props.blockedUsers?.last_page || 1));
const searchInputRef = ref(null);
let listRequestToken = 0;
let activeListAbortController = null;
let blockingRequestCount = 0;

const fetchBlockedUsers = (params = {}, { showLoading = false } = {}) => {
    if (showLoading) {
        blockingRequestCount += 1;
        isListLoading.value = true;
    }

    const currentToken = ++listRequestToken;

    if (activeListAbortController) {
        activeListAbortController.abort();
    }

    const controller = new AbortController();
    activeListAbortController = controller;

    window.axios.get(route('blocked-users.list'), {
        params,
        signal: controller.signal,
    }).then(({ data }) => {
        if (currentToken !== listRequestToken) {
            return;
        }

        const payload = data?.blockedUsers || {};
        localBlockedUsers.value = Array.isArray(payload.data) ? payload.data : [];
        localTotal.value = Number(payload.total || 0);
        localCurrentPage.value = Number(payload.current_page || 1);
        localLastPage.value = Number(payload.last_page || 1);
    }).catch((error) => {
        if (currentToken !== listRequestToken) {
            return;
        }

        if (error?.code === 'ERR_CANCELED' || error?.name === 'CanceledError') {
            return;
        }

        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'Unable to refresh blocked users right now.',
                timeout: 2400,
            },
        }));
    }).finally(() => {
        if (showLoading) {
            blockingRequestCount = Math.max(0, blockingRequestCount - 1);
            isListLoading.value = blockingRequestCount > 0;
        }

        if (currentToken === listRequestToken && activeListAbortController === controller) {
            activeListAbortController = null;
        }
    });
};

const {
    value: searchTerm,
    applyNow,
    syncFromServer,
    clearAndApply,
    normalizedValue,
    hasValue,
} = useDebouncedSearchSync({
    initialValue: props.filters?.q || '',
    delay: 300,
    minimumDelay: 0,
    minLength: 1,
    onApply: (query) => {
        fetchBlockedUsers({
            q: query || undefined,
        });
    },
});

const blockedCountLabel = computed(() => {
    const count = localTotal.value;
    return count === 1 ? '1 blocked user' : `${count} blocked users`;
});

const currentPage = computed(() => Number(localCurrentPage.value || 1));
const lastPage = computed(() => Number(localLastPage.value || 1));
const hasPreviousPage = computed(() => currentPage.value > 1);
const hasNextPage = computed(() => currentPage.value < lastPage.value);

watch(() => props.blockedUsers, (next) => {
    localBlockedUsers.value = Array.isArray(next?.data) ? [...next.data] : [];
    localTotal.value = Number(next?.total || 0);
    localCurrentPage.value = Number(next?.current_page || 1);
    localLastPage.value = Number(next?.last_page || 1);
}, { deep: true });

watch(() => props.filters?.q, (next) => {
    syncFromServer(next);
});

const syncRestoredSearchValue = () => {
    const restored = String(searchInputRef.value?.value || '').trim();
    const current = normalizedValue();

    if (restored === current) {
        return;
    }

    searchTerm.value = restored;
    applyNow({ force: true });
};

onMounted(() => {
    window.setTimeout(syncRestoredSearchValue, 0);
});

onBeforeUnmount(() => {
    if (activeListAbortController) {
        activeListAbortController.abort();
        activeListAbortController = null;
    }
});

const runSearch = () => {
    applyNow({ force: true });
};

const handleSearchFieldSearch = () => {
    runSearch();
};

const handleSearchFieldInput = (event) => {
    const nextValue = String(event?.target?.value || '').trim();
    if (nextValue === '') {
        runSearch();
    }
};

const clearSearch = () => {
    if (!hasValue.value || isListLoading.value) {
        return;
    }

    clearAndApply();
};

const goToPage = (page) => {
    const targetPage = Number(page || 1);
    if (targetPage < 1 || targetPage > lastPage.value || targetPage === currentPage.value) {
        return;
    }

    fetchBlockedUsers({
        q: normalizedValue() || undefined,
        page: targetPage,
    }, { showLoading: true });
};

const openUnblockModal = (user) => {
    confirmingUnblockUser.value = user;
};

const closeUnblockModal = () => {
    if (isSubmitting.value) {
        return;
    }

    confirmingUnblockUser.value = null;
};

const confirmUnblock = () => {
    const target = confirmingUnblockUser.value;
    if (!target || !target.id) {
        return;
    }

    isSubmitting.value = true;

    window.axios.delete(route('blocked-users.destroy', target.id)).then(() => {
        localBlockedUsers.value = localBlockedUsers.value.filter((item) => Number(item.id) !== Number(target.id));
        localTotal.value = Math.max(0, localTotal.value - 1);

        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'success',
                message: `${target.name || 'User'} has been unblocked.`,
                timeout: 2600,
            },
        }));

        confirmingUnblockUser.value = null;
    }).catch(() => {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'Unable to unblock this user right now.',
                timeout: 3200,
            },
        }));
    }).finally(() => {
        isSubmitting.value = false;
    });
};
</script>

<template>
    <Head title="Blocked Users" />

    <AuthenticatedLayout :show-page-header="false">
        <section class="mx-auto mt-6 max-w-[92rem] space-y-6 px-4 pb-12 sm:px-6 lg:px-8 animate-rise">
            <div class="glass-panel relative overflow-hidden rounded-2xl p-5 md:p-6">
                <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-emerald-200/35 blur-2xl" />
                <div class="absolute -bottom-10 -left-10 h-28 w-28 rounded-full bg-amber-200/30 blur-2xl" />

                <div class="relative z-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">Safety</p>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100 md:text-3xl">Blocked users</h1>
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        People you block are hidden from your conversation list and cannot send you new chat messages.
                    </p>
                    <p class="mt-3 text-xs font-medium uppercase tracking-[0.16em] text-slate-500 dark:text-slate-400">
                        {{ blockedCountLabel }}
                    </p>
                </div>

                <div class="relative z-10 mt-4 flex flex-wrap items-center gap-2">
                    <input
                        ref="searchInputRef"
                        v-model="searchTerm"
                        type="search"
                        placeholder="Search by name or email"
                        class="h-10 min-w-[220px] flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-emerald-900/40"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        @input="handleSearchFieldInput"
                        @search="handleSearchFieldSearch"
                        @keydown.enter.prevent="runSearch"
                    >

                    <SecondaryButton type="button" @click="runSearch">
                        Search
                    </SecondaryButton>
                    <SecondaryButton type="button" :disabled="!hasValue || isListLoading" @click="clearSearch">
                        Clear
                    </SecondaryButton>
                </div>

            </div>

            <div class="relative">
                <div
                    v-if="isListLoading"
                    class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center rounded-2xl bg-white/60 dark:bg-slate-950/40"
                >
                    <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm dark:bg-slate-900/90 dark:text-slate-200">
                        Refreshing list...
                    </span>
                </div>

                <div
                    v-if="localBlockedUsers.length"
                    class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700"
                >
                    <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                        <li
                            v-for="user in localBlockedUsers"
                            :key="user.id"
                            class="flex flex-wrap items-center justify-between gap-3 p-4"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <img
                                    :src="user.avatar || '/images/avatar-default.svg'"
                                    :alt="user.name"
                                    class="h-11 w-11 rounded-full object-cover ring-2 ring-slate-200 dark:ring-slate-700"
                                >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ user.name || 'User' }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ user.email || 'No email available' }}</p>
                                </div>
                            </div>

                            <DangerButton type="button" @click="openUnblockModal(user)">
                                Unblock
                            </DangerButton>
                        </li>
                    </ul>
                </div>

                <div
                    v-else
                    class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center dark:border-slate-700 dark:bg-slate-900"
                >
                    <p class="text-sm text-slate-600 dark:text-slate-300">No blocked users yet.</p>
                </div>
            </div>

            <div
                v-if="lastPage > 1"
                class="flex items-center justify-between rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700"
            >
                <SecondaryButton type="button" :disabled="!hasPreviousPage" @click="goToPage(currentPage - 1)">
                    Previous
                </SecondaryButton>
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    Page {{ currentPage }} of {{ lastPage }}
                </p>
                <SecondaryButton type="button" :disabled="!hasNextPage" @click="goToPage(currentPage + 1)">
                    Next
                </SecondaryButton>
            </div>

            <UiModal
                :show="Boolean(confirmingUnblockUser)"
                title="Unblock user"
                size="small"
                @close="closeUnblockModal"
            >
                <p>
                    Unblock <span class="font-semibold">{{ confirmingUnblockUser?.name || 'this user' }}</span>?
                    They will appear in your chat list again.
                </p>

                <template #footer>
                    <div class="flex justify-end gap-2">
                        <SecondaryButton type="button" :disabled="isSubmitting" @click="closeUnblockModal">
                            Cancel
                        </SecondaryButton>
                        <DangerButton type="button" :disabled="isSubmitting" @click="confirmUnblock">
                            {{ isSubmitting ? 'Unblocking...' : 'Unblock' }}
                        </DangerButton>
                    </div>
                </template>
            </UiModal>
        </section>
    </AuthenticatedLayout>
</template>
