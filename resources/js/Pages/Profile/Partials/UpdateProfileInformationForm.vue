<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const avatarInput = ref(null);
const avatarPreview = ref(null);

const avatarUrl = computed(() => avatarPreview.value || user.value.avatar_url || '/images/avatar-default.svg');

const form = useForm({
    name: user.value.name,
    email: user.value.email,
    avatar: null,
    remove_avatar: false,
});

const hasValidName = computed(() => String(form.name || '').trim().length > 0);
const hasChanges = computed(() => form.isDirty || Boolean(form.avatar) || Boolean(form.remove_avatar));
const canSubmitProfile = computed(() => !form.processing && hasValidName.value && hasChanges.value);

const chooseAvatar = () => {
    avatarInput.value?.click();
};

const handleAvatarChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.avatar = file;
    form.remove_avatar = false;

    if (!file) {
        avatarPreview.value = null;
        return;
    }

    avatarPreview.value = URL.createObjectURL(file);
};

const removeAvatar = () => {
    form.avatar = null;
    form.remove_avatar = true;
    avatarPreview.value = '/images/avatar-default.svg';

    if (avatarInput.value) {
        avatarInput.value.value = '';
    }
};

const submit = () => {
    if (form.processing) {
        return;
    }

    if (!hasValidName.value) {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'error',
                message: 'Name is required.',
                timeout: 4000,
            },
        }));
        return;
    }

    if (!hasChanges.value) {
        window.dispatchEvent(new CustomEvent('app:toast', {
            detail: {
                type: 'info',
                message: 'No profile changes to save.',
                timeout: 2600,
            },
        }));
        return;
    }

    form
        .transform((data) => ({
            ...data,
            name: String(data.name || '').trim(),
            _method: 'patch',
        }))
        .post(route('profile.update'), {
            forceFormData: true,
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                form.avatar = null;
                form.remove_avatar = false;
                avatarPreview.value = null;
                if (avatarInput.value) avatarInput.value.value = '';

                window.dispatchEvent(new CustomEvent('app:toast', {
                    detail: {
                        type: 'success',
                        message: 'Profile information updated successfully.',
                    },
                }));
            },
            onError: () => {
                window.dispatchEvent(new CustomEvent('app:toast', {
                    detail: {
                        type: 'error',
                        message: 'Unable to save profile changes. Please check the highlighted fields.',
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
                Profile Information
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">
                Update your account's profile information and email address.
            </p>
        </header>

        <form
            @submit.prevent="submit"
            class="mt-6 space-y-6"
        >
            <div>
                <InputLabel value="Profile Photo" />
                <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <img :src="avatarUrl" alt="Avatar preview" class="h-20 w-20 rounded-2xl object-cover ring-2 ring-emerald-400/50">
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            ref="avatarInput"
                            type="file"
                            class="hidden"
                            accept="image/png,image/jpeg,image/jpg,image/webp"
                            @change="handleAvatarChange"
                        >
                        <button
                            type="button"
                            class="rounded-xl bg-emerald-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
                            @click="chooseAvatar"
                        >
                            Change Photo
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="removeAvatar"
                        >
                            Remove
                        </button>
                    </div>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">PNG, JPG, or WEBP up to 5MB.</p>
                <InputError class="mt-2" :message="form.errors.avatar" />
            </div>

            <div>
                <InputLabel for="name" value="Name" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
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
                    disabled
                    autocomplete="username"
                />

                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Email is used as your login username and cannot be changed.
                </p>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800 dark:text-slate-200">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:text-slate-300 dark:hover:text-slate-100 dark:focus:ring-offset-slate-900"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600 dark:text-emerald-400"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="!canSubmitProfile">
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
                        class="text-sm text-gray-600 dark:text-slate-300"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
