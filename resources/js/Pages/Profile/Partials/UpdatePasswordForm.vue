<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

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

                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="mt-1 block w-full"
                    autocomplete="current-password"
                />

                <InputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div>
                <InputLabel for="password" value="New Password" />

                <TextInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                />

                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Password"
                />

                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                />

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
