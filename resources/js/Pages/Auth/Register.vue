<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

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
        <div class="pointer-events-none absolute -right-16 bottom-4 h-72 w-72 rounded-full bg-sky-300/30 blur-3xl dark:bg-sky-500/20" />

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

                        <TextInput
                            id="password"
                            type="password"
                            class="mt-1 block w-full"
                            v-model="form.password"
                            required
                            autocomplete="new-password"
                        />

                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div>
                        <InputLabel for="password_confirmation" value="Confirm Password" />

                        <TextInput
                            id="password_confirmation"
                            type="password"
                            class="mt-1 block w-full"
                            v-model="form.password_confirmation"
                            required
                            autocomplete="new-password"
                        />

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
