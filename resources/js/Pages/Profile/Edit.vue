<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout :show-page-header="false">

        <section class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 animate-rise">
            <div class="glass-panel relative overflow-hidden rounded-3xl p-6 md:p-8">
                <div class="absolute -right-12 -top-12 h-36 w-36 rounded-full bg-emerald-200/35 blur-2xl" />
                <div class="absolute -left-10 -bottom-12 h-32 w-32 rounded-full bg-amber-200/30 blur-2xl" />

                <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <img
                            class="h-16 w-16 rounded-2xl object-cover ring-2 ring-emerald-400/60"
                            :src="user.avatar_url || '/images/avatar-default.svg'"
                            alt="Profile avatar"
                        >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Account Settings</p>
                            <h1 class="mt-1 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ user.name || 'Your Profile' }}</h1>
                            <p class="text-sm text-slate-600 dark:text-slate-300">Manage your profile, security, and account preferences.</p>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-emerald-100/70 px-4 py-2 text-sm font-medium text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
                        {{ user.email || 'No email set' }}
                    </div>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1.2fr_1fr]">
                <div class="glass-panel rounded-2xl p-5 md:p-7">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-2xl"
                    />
                </div>

                <div class="space-y-6">
                    <div class="glass-panel rounded-2xl p-5 md:p-7">
                        <UpdatePasswordForm />
                    </div>

                    <div class="glass-panel rounded-2xl p-5 md:p-7">
                        <DeleteUserForm />
                    </div>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
