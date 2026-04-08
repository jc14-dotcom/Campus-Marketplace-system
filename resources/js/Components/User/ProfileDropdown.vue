<script setup>
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import { submitNativeLogout } from '@/utils/nativeLogout';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const open = ref(false);
const root = ref(null);
const confirmingSignOut = ref(false);
const page = usePage();
const currentBrandTheme = ref('logo');

const themeLabels = {
    logo: 'Logo Theme',
    green: 'Classic Green',
};

const user = computed(() => page.props.auth?.user ?? {});
const savedCount = computed(() => Number(page.props.savedCount ?? 0));
const unreadMessagesCount = computed(() => Number(page.props.unreadMessagesCount ?? 0));
const unreadBadgeLabel = computed(() => (unreadMessagesCount.value > 99 ? '99+' : String(unreadMessagesCount.value)));
const currentBrandThemeLabel = computed(() => themeLabels[currentBrandTheme.value] ?? themeLabels.logo);

const close = () => {
    open.value = false;
};

const toggle = () => {
    if (open.value) {
        close();
        return;
    }

    open.value = true;
    window.dispatchEvent(new CustomEvent('app:profile-dropdown-opened'));
};

const openSignOutConfirmation = () => {
    close();
    confirmingSignOut.value = true;
};

const closeSignOutConfirmation = () => {
    confirmingSignOut.value = false;
};

const confirmSignOut = () => {
    confirmingSignOut.value = false;
    submitNativeLogout(route('logout'));
};

const syncBrandTheme = () => {
    const savedTheme = localStorage.getItem('brand-theme');
    currentBrandTheme.value = savedTheme === 'green' ? 'green' : 'logo';
};

const setBrandTheme = (theme) => {
    const normalizedTheme = theme === 'green' ? 'green' : 'logo';

    if (window.__marketplaceTheme?.setBrandTheme) {
        window.__marketplaceTheme.setBrandTheme(normalizedTheme, true);
    } else {
        document.documentElement.setAttribute('data-brand-theme', normalizedTheme);
        localStorage.setItem('brand-theme', normalizedTheme);
    }

    currentBrandTheme.value = normalizedTheme;
};

const onClickOutside = (event) => {
    if (!root.value) {
        return;
    }

    if (!root.value.contains(event.target)) {
        close();
    }
};

const onMobileNavOpened = () => {
    close();
};

onMounted(() => {
    syncBrandTheme();
    document.addEventListener('click', onClickOutside);
    window.addEventListener('app:mobile-nav-opened', onMobileNavOpened);
});

onUnmounted(() => {
    document.removeEventListener('click', onClickOutside);
    window.removeEventListener('app:mobile-nav-opened', onMobileNavOpened);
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
            <img class="me-2 h-8 w-8 rounded-full object-cover" :src="user.avatar_url || '/images/avatar-default.svg'" alt="User avatar">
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

                <div class="mt-1 space-y-1 sm:hidden">
                    <Link
                        :href="route('chat.index')"
                        class="flex w-full items-center rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="close"
                    >
                        Messages
                        <span v-if="unreadMessagesCount > 0" class="ms-auto rounded-full bg-rose-600 px-2 py-0.5 text-xs font-semibold text-white">{{ unreadBadgeLabel }}</span>
                    </Link>

                    <Link
                        :href="route('saved-items.index')"
                        class="flex w-full items-center rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="close"
                    >
                        Saved
                        <span v-if="savedCount > 0" class="ms-auto rounded-full bg-amber-500 px-2 py-0.5 text-xs font-semibold text-white">{{ savedCount }}</span>
                    </Link>
                </div>

                <div class="mt-2 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">Theme options</p>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                        Active: <span class="font-semibold text-slate-800 dark:text-slate-100">{{ currentBrandThemeLabel }}</span>
                    </p>

                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            class="rounded-lg px-2 py-1.5 text-xs font-semibold transition"
                            :class="currentBrandTheme === 'logo'
                                ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                : 'border border-slate-300 text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800'"
                            @click="setBrandTheme('logo')"
                        >
                            Logo theme
                        </button>

                        <button
                            type="button"
                            class="rounded-lg px-2 py-1.5 text-xs font-semibold transition"
                            :class="currentBrandTheme === 'green'
                                ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                : 'border border-slate-300 text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800'"
                            @click="setBrandTheme('green')"
                        >
                            Classic green
                        </button>
                    </div>

                    <p class="mt-2 text-[11px] leading-4 text-slate-500 dark:text-slate-400">
                        Ready for future super admin theme controls.
                    </p>
                </div>

                <button
                    type="button"
                    class="mt-1 flex w-full items-center rounded-xl px-3 py-2 text-left text-sm font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/30"
                    @click="openSignOutConfirmation"
                >
                    Sign out
                </button>
            </div>
        </div>

        <UiModal
            :show="confirmingSignOut"
            size="medium"
            title="Sign out"
            @close="closeSignOutConfirmation"
        >
            <template #icon>
                <div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-rose-500/70 bg-rose-500/10">
                    <svg class="h-6 w-6 text-rose-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M15 3h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M10 17l5-5-5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M15 12H4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </template>

            <p>Are you sure you want to sign out of your account?</p>

            <template #footer>
                <SecondaryButton @click="closeSignOutConfirmation">No, cancel</SecondaryButton>
                <button
                    type="button"
                    class="inline-flex items-center rounded-xl bg-rose-600 px-6 py-3 text-base font-semibold text-white transition hover:bg-rose-700"
                    @click="confirmSignOut"
                >
                    Yes, I'm sure
                </button>
            </template>
        </UiModal>
    </div>
</template>
