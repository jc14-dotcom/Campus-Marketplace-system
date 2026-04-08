<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const props = defineProps({
    unreadMessagesCount: {
        type: Number,
        default: 0,
    },
});

const currentPath = computed(() => page.url || '/');
const unreadBadgeLabel = computed(() => (props.unreadMessagesCount > 99 ? '99+' : String(props.unreadMessagesCount)));

const isActive = (paths = []) => {
    return paths.some((path) => currentPath.value.startsWith(path));
};
</script>

<template>
    <nav class="fixed inset-x-3 bottom-3 z-40 md:hidden" aria-label="Mobile quick navigation">
        <div class="glass-panel rounded-2xl px-2 py-2">
            <ul class="grid grid-cols-5 gap-1">
                <li>
                    <Link
                        :href="route('marketplace.index')"
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/marketplace']) ? 'mobile-tab-active' : 'mobile-tab-idle'"
                    >
                        <span>Home</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('products.mine')"
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/my-listings']) ? 'mobile-tab-active' : 'mobile-tab-idle'"
                    >
                        <span>Listings</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('sellers.index')"
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/sellers']) ? 'mobile-tab-active' : 'mobile-tab-idle'"
                    >
                        <span>Sellers</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('chat.index')"
                        class="relative inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/chat']) ? 'mobile-tab-active' : 'mobile-tab-idle'"
                    >
                        <span>Messages</span>
                        <span v-if="props.unreadMessagesCount > 0" class="absolute right-1.5 top-1.5 rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">{{ unreadBadgeLabel }}</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="route('products.create')"
                        class="inline-flex w-full flex-col items-center justify-center rounded-xl px-2 py-2.5 text-xs font-medium transition"
                        :class="isActive(['/products/create']) ? 'mobile-tab-active' : 'mobile-tab-idle'"
                    >
                        <span>Sell</span>
                    </Link>
                </li>
            </ul>
        </div>
    </nav>
</template>
