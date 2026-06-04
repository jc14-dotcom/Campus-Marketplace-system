<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import StarRating from '@/Components/Shared/StarRating.vue';
import { normalizeSeller } from '@/types/contracts';
import { computed, ref, watch } from 'vue';
import { useDebouncedSearchSync } from '@/composables/useDebouncedSearchSync';

const props = defineProps({
    sellers: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ q: '' }),
    },
});

const items = ref((props.sellers.data || []).map((item) => normalizeSeller(item)));
const followPendingById = ref({});
const isListLoading = ref(false);

watch(() => props.sellers.data, (nextItems) => {
    items.value = (nextItems || []).map((item) => normalizeSeller(item));
});

watch(() => props.filters.q, (nextValue) => {
    syncFromServer(nextValue);
});

const fetchSellers = (nextQuery) => {
    const normalizedQuery = String(nextQuery || '').trim();

    isListLoading.value = true;

    router.get(route('sellers.index'), {
        q: normalizedQuery || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        showProgress: false,
        only: ['sellers', 'filters'],
        onFinish: () => {
            isListLoading.value = false;
        },
    });
};

const {
    value: query,
    applyNow,
    syncFromServer,
} = useDebouncedSearchSync({
    initialValue: props.filters.q || '',
    delay: 350,
    onApply: (nextQuery) => {
        fetchSellers(nextQuery);
    },
});

const paginationLinks = () => props.sellers.links || [];

const submitSearch = () => {
    applyNow({ force: true });
};

const handleSearchFieldSearch = () => {
    submitSearch();
};

const handleSearchFieldInput = (event) => {
    const nextValue = String(event?.target?.value || '').trim();
    if (nextValue === '') {
        submitSearch();
    }
};

const setFollowPending = (sellerId, value) => {
    const key = String(sellerId);
    if (value) {
        followPendingById.value = {
            ...followPendingById.value,
            [key]: true,
        };
        return;
    }

    const next = { ...followPendingById.value };
    delete next[key];
    followPendingById.value = next;
};

const isFollowPending = (sellerId) => {
    return Boolean(followPendingById.value[String(sellerId)]);
};

const toggleFollow = async (seller) => {
    if (!seller || isFollowPending(seller.id) || seller.isOwnProfile || !seller.canFollow) {
        return;
    }

    setFollowPending(seller.id, true);

    try {
        if (seller.isFollowing) {
            const { data } = await window.axios.delete(route('sellers.unfollow', seller.id));
            seller.isFollowing = Boolean(data?.isFollowing || false);
            seller.followersCount = Number(data?.followersCount || 0);
        } else {
            const { data } = await window.axios.post(route('sellers.follow', seller.id));
            seller.isFollowing = Boolean(data?.isFollowing || false);
            seller.followersCount = Number(data?.followersCount || 0);
        }
    } catch {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'Unable to update follow status right now.',
                timeout: 3200,
            },
        }));
    } finally {
        setFollowPending(seller.id, false);
    }
};

const startChat = (seller) => {
    if (!seller?.canMessage) {
        return;
    }

    const payload = {
        seller_id: seller.id,
    };

    if (seller.defaultInquiryProductId) {
        payload.inquiry_product_id = seller.defaultInquiryProductId;
    }

    router.post(route('chat.conversations.store'), payload, {
        preserveScroll: true,
    });
};

const openSellerProfile = (seller) => {
    if (!seller?.profileUrl) {
        return;
    }

    router.visit(seller.profileUrl);
};
</script>

<template>
    <Head title="Sellers" />

    <AuthenticatedLayout :show-page-header="false">

        <section class="space-y-6 p-4 md:p-6 animate-rise">
            <div class="glass-panel relative overflow-hidden rounded-2xl p-5 md:p-6">
                <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-emerald-200/35 blur-2xl" />
                <div class="absolute -left-8 -bottom-10 h-28 w-28 rounded-full bg-amber-200/30 blur-2xl" />

                <div class="relative z-10 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Seller Directory</p>
                        <h1 class="mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">Discover trusted sellers</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Search sellers, follow their profiles, and start conversations quickly.</p>
                    </div>
                    <div class="w-full sm:w-80">
                        <input
                            v-model="query"
                            type="search"
                            placeholder="Search seller by name"
                            class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                            @input="handleSearchFieldInput"
                            @search="handleSearchFieldSearch"
                            @keydown.enter.prevent="submitSearch"
                        >
                    </div>
                </div>

            </div>

            <div class="relative">
                <div
                    v-if="isListLoading"
                    class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center rounded-2xl bg-white/60 dark:bg-slate-950/40"
                >
                    <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm dark:bg-slate-900/90 dark:text-slate-200">
                        Refreshing sellers...
                    </span>
                </div>

                <div v-if="!items.length" class="glass-panel rounded-2xl p-10 text-center">
                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">No sellers found</p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Try a different search keyword.</p>
                </div>

                <div v-else>
                    <div class="space-y-2 sm:hidden">
                        <article
                            v-for="seller in items"
                            :key="`mobile-${seller.id}`"
                            class="glass-panel brand-interactive-shadow cursor-pointer rounded-xl px-3 py-2.5 transition-all duration-200 hover:-translate-y-0.5"
                            role="button"
                            tabindex="0"
                            @click="openSellerProfile(seller)"
                            @keydown.enter.prevent="openSellerProfile(seller)"
                            @keydown.space.prevent="openSellerProfile(seller)"
                        >
                            <div class="flex items-center gap-2.5">
                                <img
                                    :src="seller.avatar"
                                    :alt="seller.name"
                                    class="h-11 w-11 rounded-full object-cover ring-2 ring-emerald-300/50"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="min-w-0 flex-1">
                                    <h3 class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ seller.name }}</h3>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ seller.productsCount }} listings • {{ seller.followersCount }} followers</p>
                                    <StarRating class="mt-1" :rating="Number(seller.averageRating || 0)" :count="Number(seller.reviewsCount || 0)" size="xs" />
                                    <p v-if="seller.blockedByMe || seller.blockedBySeller" class="mt-0.5 truncate text-[11px] text-rose-500">
                                        Some actions are disabled.
                                    </p>
                                </div>

                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        class="min-w-[66px] rounded-lg px-2 py-1.5 text-[11px] font-semibold transition disabled:cursor-not-allowed disabled:opacity-60"
                                        :class="seller.isFollowing
                                            ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                                            : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                                        :disabled="isFollowPending(seller.id) || !seller.canFollow || seller.isOwnProfile"
                                        @click.stop="toggleFollow(seller)"
                                    >
                                        <span v-if="isFollowPending(seller.id)">...</span>
                                        <span v-else>{{ seller.isFollowing ? 'Following' : 'Follow' }}</span>
                                    </button>

                                    <button
                                        type="button"
                                        class="min-w-[56px] rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                        :disabled="!seller.canMessage"
                                        @click.stop="startChat(seller)"
                                    >
                                        Message
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="hidden gap-4 sm:grid sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        <article v-for="seller in items" :key="seller.id" class="glass-panel brand-interactive-shadow rounded-2xl p-5 transition-all duration-300 hover:-translate-y-1">
                            <div class="flex items-center gap-3">
                                <img :src="seller.avatar" :alt="seller.name" class="h-14 w-14 rounded-full object-cover ring-2 ring-emerald-300/50" loading="lazy" decoding="async">
                                <div class="min-w-0">
                                    <h3 class="truncate text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.name }}</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ seller.role }}</p>
                                    <StarRating class="mt-1" :rating="Number(seller.averageRating || 0)" :count="Number(seller.reviewsCount || 0)" size="xs" />
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-2 text-center">
                                <div class="rounded-xl bg-slate-100 px-3 py-2 dark:bg-slate-800">
                                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.followersCount }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Followers</p>
                                </div>
                                <div class="rounded-xl bg-slate-100 px-3 py-2 dark:bg-slate-800">
                                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.productsCount }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Active listings</p>
                                </div>
                            </div>

                            <p v-if="seller.blockedByMe || seller.blockedBySeller" class="mt-3 text-xs text-rose-500">
                                Some actions are disabled because one of you has blocked the other.
                            </p>

                            <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                                <button
                                    type="button"
                                    class="rounded-lg px-3 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-60"
                                    :class="seller.isFollowing
                                        ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                                        : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                                    :disabled="isFollowPending(seller.id) || !seller.canFollow || seller.isOwnProfile"
                                    @click="toggleFollow(seller)"
                                >
                                    <span v-if="isFollowPending(seller.id)">...</span>
                                    <span v-else>{{ seller.isFollowing ? 'Following' : 'Follow' }}</span>
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                    :disabled="!seller.canMessage"
                                    @click="startChat(seller)"
                                >
                                    Chat
                                </button>
                                <Link
                                    :href="seller.profileUrl"
                                    class="rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Profile
                                </Link>
                            </div>
                        </article>
                    </div>
                </div>

                <div v-if="paginationLinks().length > 3" class="mt-6 flex flex-wrap items-center gap-2">
                    <template v-for="(link, index) in paginationLinks()" :key="`${link.url}-${index}`">
                        <span
                            v-if="!link.url"
                            class="page-indicator page-indicator-muted"
                            v-html="link.label"
                        />
                        <Link
                            v-else
                            :href="link.url"
                            preserve-state
                            preserve-scroll
                            :only="['sellers', 'filters']"
                            class="page-indicator"
                            :class="link.active
                                ? 'page-indicator-active'
                                : 'page-indicator-idle'"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
