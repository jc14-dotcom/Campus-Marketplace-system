<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showPasswordConfirmation = ref(false);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const hasCurrentPassword = computed(() => String(form.current_password || '').length > 0);
const hasNewPassword = computed(() => String(form.password || '').length > 0);
const hasPasswordConfirmation = computed(() => String(form.password_confirmation || '').length > 0);
const passwordLengthValid = computed(() => String(form.password || '').length >= 8);
const passwordsMatch = computed(() => form.password === form.password_confirmation);
const canSubmitPassword = computed(() => (
    !form.processing
    && hasCurrentPassword.value
    && hasNewPassword.value
    && hasPasswordConfirmation.value
    && passwordLengthValid.value
    && passwordsMatch.value
));

const updatePassword = () => {
    if (form.processing) {
        return;
    }

    if (!hasCurrentPassword.value || !hasNewPassword.value || !hasPasswordConfirmation.value) {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'Please fill in all password fields.',
                timeout: 4500,
            },
        }));
        return;
    }

    if (!passwordLengthValid.value) {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'New password must be at least 8 characters long.',
                timeout: 4500,
            },
        }));
        return;
    }

    if (!passwordsMatch.value) {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'New password and confirmation do not match.',
                timeout: 4500,
            },
        }));
        return;
    }

    form.put(route('password.update'), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.reset();
            window.dispatchEvent(new CustomEvent('app:toast', {
                detail: {
                    type: 'success',
                    message: 'Password changed successfully.',
                },
            }));
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }

            window.dispatchEvent(new CustomEvent('app:toast', {
                detail: {
                    type: 'error',
                    message: 'Password update failed. Please verify your current password.',
                    timeout: 5000,
                },
            }));
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-slate-100">
                Update Password
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">
                Ensure your account is using a long, random password to stay
                secure.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            <div>
                <InputLabel for="current_password" value="Current Password" />

                <div class="relative mt-1">
                    <TextInput
                        id="current_password"
                        ref="currentPasswordInput"
                        v-model="form.current_password"
                        :type="showCurrentPassword ? 'text' : 'password'"
                        class="block w-full pr-11"
                        autocomplete="current-password"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-slate-400 transition hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300"
                        :aria-label="showCurrentPassword ? 'Hide current password' : 'Show current password'"
                        @click="showCurrentPassword = !showCurrentPassword"
                    >
                        <svg v-if="showCurrentPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 4l16 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M10.58 10.58A2 2 0 0 0 13.4 13.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M9.88 5.09A9.77 9.77 0 0 1 12 4.8c4.8 0 8.8 4.2 9.8 7.2a10.76 10.76 0 0 1-3.36 4.83M6.1 6.11A10.88 10.88 0 0 0 2.2 12c1 3 5 7.2 9.8 7.2a9.9 9.9 0 0 0 4.06-.85" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.2 12c1-3 5-7.2 9.8-7.2s8.8 4.2 9.8 7.2c-1 3-5 7.2-9.8 7.2S3.2 15 2.2 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                    </button>
                </div>

                <InputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div>
                <InputLabel for="password" value="New Password" />

                <div class="relative mt-1">
                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        :type="showNewPassword ? 'text' : 'password'"
                        class="block w-full pr-11"
                        autocomplete="new-password"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-slate-400 transition hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300"
                        :aria-label="showNewPassword ? 'Hide new password' : 'Show new password'"
                        @click="showNewPassword = !showNewPassword"
                    >
                        <svg v-if="showNewPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 4l16 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M10.58 10.58A2 2 0 0 0 13.4 13.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M9.88 5.09A9.77 9.77 0 0 1 12 4.8c4.8 0 8.8 4.2 9.8 7.2a10.76 10.76 0 0 1-3.36 4.83M6.1 6.11A10.88 10.88 0 0 0 2.2 12c1 3 5 7.2 9.8 7.2a9.9 9.9 0 0 0 4.06-.85" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.2 12c1-3 5-7.2 9.8-7.2s8.8 4.2 9.8 7.2c-1 3-5 7.2-9.8 7.2S3.2 15 2.2 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                    </button>
                </div>

                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Password"
                />

                <div class="relative mt-1">
                    <TextInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPasswordConfirmation ? 'text' : 'password'"
                        class="block w-full pr-11"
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

                <InputError
                    :message="form.errors.password_confirmation"
                    class="mt-2"
                />

                <p v-if="form.password && !passwordLengthValid" class="mt-2 text-xs text-amber-600 dark:text-amber-400">
                    Password should be at least 8 characters.
                </p>
                <p v-else-if="form.password_confirmation && !passwordsMatch" class="mt-2 text-xs text-rose-600 dark:text-rose-400">
                    Password confirmation does not match.
                </p>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="!canSubmitPassword">
                    <span v-if="form.processing" class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" opacity="0.35" />
                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                        Saving...
                    </span>
                    <span v-else>Save</span>
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm font-medium text-emerald-600 dark:text-emerald-400"
                    >
                        Password updated.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
