<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Register" />

    <section class="relative min-h-screen overflow-hidden p-4 sm:p-6 lg:p-10">
        <div class="pointer-events-none absolute -left-16 top-14 h-56 w-56 rounded-full bg-emerald-300/30 blur-3xl dark:bg-emerald-500/20" />
        <div class="pointer-events-none absolute -right-16 bottom-4 h-72 w-72 rounded-full bg-amber-300/30 blur-3xl dark:bg-amber-500/20" />

        <div class="relative mx-auto grid min-h-[calc(100vh-2rem)] max-w-6xl items-center gap-8 lg:grid-cols-[1.05fr_0.95fr]">
            <div class="hidden lg:block">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-300">Campus Marketplace</p>
                <h1 class="mt-4 text-4xl font-semibold leading-tight text-slate-900 dark:text-slate-100">
                    Join the community.
                    <span class="block text-slate-700 dark:text-slate-300">Start listing and discovering campus deals today.</span>
                </h1>
                <p class="mt-4 max-w-xl text-base text-slate-600 dark:text-slate-300">
                    Create your account to buy and sell pre-loved items, manage product listings, and build your trusted student marketplace profile.
                </p>

                <div class="mt-8 grid max-w-xl grid-cols-2 gap-4">
                    <div class="glass-panel rounded-2xl p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">List Faster</p>
                        <p class="mt-2 text-sm text-slate-700 dark:text-slate-200">Post your first product and reach campus buyers.</p>
                    </div>
                    <div class="glass-panel rounded-2xl p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Trusted Space</p>
                        <p class="mt-2 text-sm text-slate-700 dark:text-slate-200">Built for student interactions and safer deals.</p>
                    </div>
                </div>
            </div>

            <div class="glass-panel rounded-3xl p-6 sm:p-8 lg:p-10">
                <div class="mb-6 flex items-center gap-3">
                    <Link href="/" class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <ApplicationLogo class="h-6 w-6 fill-current" />
                    </Link>
                    <div>
                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Create your</p>
                        <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">Marketplace Account</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <InputLabel for="name" value="Full Name" />

                        <TextInput
                            id="name"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.name"
                            required
                            autofocus
                            autocomplete="name"
                        />

                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="email" value="Email" />

                        <TextInput
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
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
                                autocomplete="new-password"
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

                    <div>
                        <InputLabel for="password_confirmation" value="Confirm Password" />

                        <div class="relative mt-1">
                            <TextInput
                                id="password_confirmation"
                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                class="block w-full pr-11"
                                v-model="form.password_confirmation"
                                required
                                autocomplete="new-password"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-slate-400 transition hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300"
                                :aria-label="showPasswordConfirmation ? 'Hide password confirmation' : 'Show password confirmation'"
                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                            >
                                <svg v-if="showPasswordConfirmation" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 4l16 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M10.58 10.58A2 2 0 0 0 13.4 13.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M9.88 5.09A9.77 9.77 0 0 1 12 4.8c4.8 0 8.8 4.2 9.8 7.2a10.76 10.76 0 0 1-3.36 4.83M6.1 6.11A10.88 10.88 0 0 0 2.2 12c1 3 5 7.2 9.8 7.2a9.9 9.9 0 0 0 4.06-.85" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.2 12c1-3 5-7.2 9.8-7.2s8.8 4.2 9.8 7.2c-1 3-5 7.2-9.8 7.2S3.2 15 2.2 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                            </button>
                        </div>

                        <InputError class="mt-2" :message="form.errors.password_confirmation" />
                    </div>

                    <PrimaryButton
                        class="w-full justify-center !rounded-xl !bg-emerald-600 !py-3 !text-sm hover:!bg-emerald-700"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Creating account...' : 'Create account' }}
                    </PrimaryButton>

                    <p class="text-center text-sm text-slate-600 dark:text-slate-300">
                        Already have an account?
                        <Link :href="route('login')" class="font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200">
                            Sign in
                        </Link>
                    </p>
                </form>
            </div>
        </div>
    </section>
</template>
