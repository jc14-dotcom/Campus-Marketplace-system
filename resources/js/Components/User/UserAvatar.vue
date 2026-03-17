<template>
    <div class="relative inline-flex">
        <img
            :src="src"
            :alt="alt"
            :class="[sizeClass, roundedClass, 'object-cover', customClass]"
        >

        <span
            v-if="showDot"
            :class="['absolute h-3.5 w-3.5 rounded-full border-2', dotColorClass, dotBorderClass, dotPositionClass]"
        />
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: '/images/avatar-default.svg',
    },
    alt: {
        type: String,
        default: 'User avatar',
    },
    size: {
        type: String,
        default: 'md',
    },
    shape: {
        type: String,
        default: 'full',
    },
    showDot: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: 'online',
    },
    dotPosition: {
        type: String,
        default: 'bottom-right',
    },
    dark: {
        type: Boolean,
        default: false,
    },
    customClass: {
        type: String,
        default: '',
    },
});

const sizeClass = computed(() => {
    const map = {
        sm: 'h-8 w-8',
        md: 'h-10 w-10',
        lg: 'h-12 w-12',
    };

    return map[props.size] || map.md;
});

const roundedClass = computed(() => (props.shape === 'base' ? 'rounded-base' : 'rounded-full'));

const dotColorClass = computed(() => {
    if (props.status === 'offline') {
        return 'bg-rose-500';
    }

    if (props.status === 'away') {
        return 'bg-amber-400';
    }

    return 'bg-emerald-500';
});

const dotBorderClass = computed(() => (props.dark ? 'border-slate-900' : 'border-white dark:border-slate-900'));

const horizontalOffsetClass = computed(() => {
    const map = {
        sm: 'left-5',
        md: 'left-7',
        lg: 'left-8',
    };

    return map[props.size] || map.md;
});

const dotPositionClass = computed(() => {
    const map = {
        'top-left': `${horizontalOffsetClass.value} top-0`,
        'top-right': `${horizontalOffsetClass.value} top-0`,
        'bottom-left': `${horizontalOffsetClass.value} bottom-0 translate-y-1/4`,
        'bottom-right': `${horizontalOffsetClass.value} bottom-0 translate-y-1/4`,
    };

    return map[props.dotPosition] || map['bottom-right'];
});
</script>

