<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { clearLoggedOutMark } from '@/utils/nativeLogout';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const isDark = ref(true);
const showPassword = ref(false);
const brandThemeName = ref('Logo Theme');

const applyTheme = (dark) => {
    isDark.value = dark;
    const theme = dark ? 'dark' : 'light';
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
};

const toggleDarkMode = () => {
    applyTheme(!isDark.value);
};

onMounted(() => {
    const savedTheme = localStorage.getItem('theme');
    applyTheme(savedTheme ? savedTheme === 'dark' : true);

    const savedBrandTheme = localStorage.getItem('brand-theme');
    brandThemeName.value = savedBrandTheme === 'green' ? 'Classic Green' : 'Logo Theme';
});

const submit = () => {
    form.post(route('login'), {
        onSuccess: () => clearLoggedOutMark(),
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in" />

    <section class="relative min-h-screen overflow-hidden p-4 sm:p-6 lg:p-10">
        <div class="pointer-events-none absolute -left-20 top-10 h-56 w-56 rounded-full bg-emerald-300/30 blur-3xl dark:bg-emerald-500/20" />
        <div class="pointer-events-none absolute -right-20 bottom-0 h-72 w-72 rounded-full bg-amber-300/30 blur-3xl dark:bg-amber-500/20" />

        <div class="relative mx-auto grid min-h-[calc(100vh-2rem)] max-w-6xl items-center gap-8 lg:grid-cols-[1.05fr_0.95fr]">
            <div class="hidden lg:block">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-300">Campus Marketplace</p>
                <h1 class="mt-4 text-4xl font-semibold leading-tight text-slate-900 dark:text-slate-100">
                    Welcome back.
                    <span class="block text-slate-700 dark:text-slate-300">Sign in and continue your buying journey.</span>
                </h1>
                <p class="mt-4 max-w-xl text-base text-slate-600 dark:text-slate-300">
                    Browse student listings, manage your products, and connect with your campus community from one marketplace hub.
                </p>

                <div class="mt-8 grid max-w-xl grid-cols-2 gap-4">
                    <div class="glass-panel rounded-2xl p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Secure Access</p>
                        <p class="mt-2 text-sm text-slate-700 dark:text-slate-200">Your account settings and listings are protected.</p>
                    </div>
                    <div class="glass-panel rounded-2xl p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Campus Focus</p>
                        <p class="mt-2 text-sm text-slate-700 dark:text-slate-200">Built for student-to-student transactions.</p>
                    </div>
                </div>
            </div>

            <div class="glass-panel rounded-3xl p-6 sm:p-8 lg:p-10">
                <div class="mb-6 flex items-center gap-3">
                    <Link href="/" class="inline-flex items-center justify-center">
                        <img
                            src="/images/campus-cart-logo.svg"
                            alt="Campus Cart logo"
                            class="h-12 w-12 object-contain"
                        >
                    </Link>
                    <div>
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Sign in to</p>
                        <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">Campus Marketplace</p>
                    </div>
                </div>

                <div v-if="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-900/20 dark:text-emerald-300">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <InputLabel for="email" value="Email" />

                        <TextInput
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                            autofocus
                            autocomplete="username"
                        />

                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="password" value="Password" />

                        <div class="relative mt-1">
                            <TextInput
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                class="block w-full pr-11"
                                v-model="form.password"
                                required
                                autocomplete="current-password"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-slate-400 transition hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                @click="showPassword = !showPassword"
                            >
                                <svg v-if="showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 4l16 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M10.58 10.58A2 2 0 0 0 13.4 13.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M9.88 5.09A9.77 9.77 0 0 1 12 4.8c4.8 0 8.8 4.2 9.8 7.2a10.76 10.76 0 0 1-3.36 4.83M6.1 6.11A10.88 10.88 0 0 0 2.2 12c1 3 5 7.2 9.8 7.2a9.9 9.9 0 0 0 4.06-.85" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.2 12c1-3 5-7.2 9.8-7.2s8.8 4.2 9.8 7.2c-1 3-5 7.2-9.8 7.2S3.2 15 2.2 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                            </button>
                        </div>

                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span class="ms-2 text-sm text-slate-600 dark:text-slate-300">Remember me</span>
                        </label>

                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-sm font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200"
                        >
                            Forgot password?
                        </Link>
                    </div>

                    <PrimaryButton
                        class="w-full justify-center !rounded-xl !bg-emerald-600 !py-3 !text-sm hover:!bg-emerald-700"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Signing in...' : 'Sign in' }}
                    </PrimaryButton>

                    <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white/70 p-3 dark:border-slate-700 dark:bg-slate-900/70">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Theme</p>
                            <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ isDark ? 'Dark mode' : 'Light mode' }}</p>
                            <p class="text-xs text-emerald-700 dark:text-emerald-300">Brand: {{ brandThemeName }} (Classic Green available)</p>
                        </div>

                        <button
                            type="button"
                            class="inline-flex items-center rounded-xl justify-center p-2 hover:bg-slate-100 text-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="toggleDarkMode"
                        >
                            <svg v-if="!isDark" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364-1.414-1.414M7.05 7.05 5.636 5.636m12.728 0L16.95 7.05M7.05 16.95l-1.414 1.414M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20.354 15.354A9 9 0 0 1 8.646 3.646a9 9 0 1 0 11.708 11.708Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </div>

                    <p class="text-center text-sm text-slate-600 dark:text-slate-300">
                        New here?
                        <Link :href="route('register')" class="font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200">
                            Create an account
                        </Link>
                    </p>
                </form>
            </div>
        </div>
    </section>
</template>
