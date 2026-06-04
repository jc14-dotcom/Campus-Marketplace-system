<script setup>
import SecondaryButton from '@/Components/SecondaryButton.vue';
import UiModal from '@/Components/UI/Modal.vue';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    productName: {
        type: String,
        default: 'this listing',
    },
    submitting: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'confirm']);

const plans = [
    { id: '3d', days: 3, price: 20 },
    { id: '7d', days: 7, price: 50 },
    { id: '15d', days: 15, price: 100 },
];

const paymentMethods = [
    'GCash',
    'Maya',
    'Debit/Credit Card',
];

const selectedPlanId = ref(plans[0].id);
const selectedPaymentMethod = ref(paymentMethods[0]);

watch(() => props.show, (visible) => {
    if (!visible) {
        return;
    }

    selectedPlanId.value = plans[0].id;
    selectedPaymentMethod.value = paymentMethods[0];
});

const selectedPlan = computed(() => {
    return plans.find((plan) => plan.id === selectedPlanId.value) || plans[0];
});

const formatPeso = (amount) => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(Number(amount || 0));
};

const requestClose = () => {
    if (props.submitting) {
        return;
    }

    emit('close');
};

const confirmBoost = () => {
    if (props.submitting) {
        return;
    }

    emit('confirm', {
        plan: selectedPlan.value,
        paymentMethod: selectedPaymentMethod.value,
    });
};
</script>

<template>
    <UiModal
        :show="show"
        title="Boost Listing"
        size="medium"
        :closeable="!submitting"
        :show-close-button="!submitting"
        @close="requestClose"
    >
        <template #icon>
            <div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-indigo-500/70 bg-indigo-500/10">
                <svg class="h-6 w-6 text-indigo-300" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L7 11h4l-1 11 7-12h-4l2-8Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </template>

        <div class="space-y-4 text-left">
            <p class="text-sm text-slate-300">
                Choose a paid boost package for
                <span class="font-semibold text-white">{{ productName }}</span>.
            </p>

            <div class="grid gap-2 sm:grid-cols-3">
                <button
                    v-for="plan in plans"
                    :key="plan.id"
                    type="button"
                    class="rounded-xl border px-3 py-3 text-left transition"
                    :class="selectedPlanId === plan.id
                        ? 'border-indigo-400 bg-indigo-500/15 text-indigo-100'
                        : 'border-slate-700 bg-slate-800/60 text-slate-200 hover:border-slate-500'"
                    @click="selectedPlanId = plan.id"
                >
                    <p class="text-sm font-semibold">{{ formatPeso(plan.price) }}</p>
                    <p class="text-xs opacity-90">{{ plan.days }}-day boost</p>
                </button>
            </div>

            <div>
                <p class="mb-2 text-sm font-medium text-slate-200">Where seller will pay (presentation only)</p>
                <div class="grid gap-2 sm:grid-cols-3">
                    <button
                        v-for="method in paymentMethods"
                        :key="method"
                        type="button"
                        class="rounded-xl border px-3 py-2 text-sm transition"
                        :class="selectedPaymentMethod === method
                            ? 'border-emerald-400 bg-emerald-500/15 text-emerald-100'
                            : 'border-slate-700 bg-slate-800/60 text-slate-200 hover:border-slate-500'"
                        @click="selectedPaymentMethod = method"
                    >
                        {{ method }}
                    </button>
                </div>
            </div>

            <p class="rounded-xl border border-amber-400/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-100">
                Demo mode: this does not charge real money. It only shows a successful paid boost flow for your presentation.
            </p>
        </div>

        <template #footer>
            <SecondaryButton :disabled="submitting" @click="requestClose">Cancel</SecondaryButton>
            <button
                type="button"
                class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="submitting"
                @click="confirmBoost"
            >
                {{ submitting ? 'Processing...' : `Pay ${formatPeso(selectedPlan.price)} & Boost` }}
            </button>
        </template>
    </UiModal>
</template>
