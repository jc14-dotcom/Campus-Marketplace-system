<template>
    <aside class="glass-panel w-full rounded-2xl p-6">
        <div class="flex flex-col items-center">
            <img class="w-20 h-20 mb-4 rounded-full object-cover ring-4 ring-emerald-100" :src="seller.avatar" :alt="seller.name">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.name }}</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ seller.role }}</p>
            <StarRating
                class="mt-2"
                :rating="Number(seller.averageRating || 0)"
                :count="Number(seller.reviewsCount || 0)"
                size="sm"
            />

            <div class="mt-3 grid w-full grid-cols-2 gap-2 text-center">
                <div class="rounded-xl bg-slate-100 px-3 py-2 dark:bg-slate-800">
                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.followersCount }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Followers</p>
                </div>
                <div class="rounded-xl bg-slate-100 px-3 py-2 dark:bg-slate-800">
                    <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ seller.productsCount }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Listings</p>
                </div>
            </div>

            <div class="mt-4 flex items-center gap-2 rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                <span class="h-2 w-2 rounded-full bg-emerald-500" />
                Usually replies in under 1 hour
            </div>

            <div v-if="showActions" class="flex mt-4 gap-3 w-full">
                <button
                    type="button"
                    class="flex-1 inline-flex justify-center items-center focus:ring-4 focus:ring-emerald-300 shadow-xs font-medium leading-5 rounded-xl text-sm px-4 py-2.5 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="seller.isFollowing
                        ? 'text-emerald-800 bg-emerald-100 hover:bg-emerald-200'
                        : 'text-white bg-emerald-600 hover:bg-emerald-700'"
                    :disabled="followPending || !seller.canFollow || seller.isOwnProfile"
                    @click="$emit('follow', seller)"
                >
                    <span v-if="followPending">Saving...</span>
                    <span v-else>{{ seller.isFollowing ? 'Following' : 'Follow' }}</span>
                </button>
                <button
                    type="button"
                    class="flex-1 inline-flex justify-center items-center text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700 focus:ring-4 focus:ring-slate-300 dark:focus:ring-slate-600 shadow-xs font-medium leading-5 rounded-xl text-sm px-4 py-2.5 focus:outline-none"
                    :disabled="!seller.canMessage"
                    @click="$emit('message', seller)"
                >
                    Message
                </button>
            </div>

            <Link
                v-if="seller.profileUrl"
                :href="seller.profileUrl"
                class="mt-3 inline-flex w-full items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            >
                View profile
            </Link>

            <p
                v-if="seller.blockedByMe || seller.blockedBySeller"
                class="mt-3 text-xs text-center text-rose-500"
            >
                Some actions are disabled because one of you has blocked the other.
            </p>
        </div>
    </aside>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import StarRating from '@/Components/Shared/StarRating.vue';

defineProps({
    seller: {
        type: Object,
        required: true,
    },
    showActions: {
        type: Boolean,
        default: true,
    },
    followPending: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['follow', 'message']);
</script>

