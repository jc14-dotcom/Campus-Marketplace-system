import { computed, onBeforeUnmount, ref, watch } from 'vue';

const normalizeInput = (value) => String(value ?? '').trim();

export const useDebouncedSearchSync = ({
    initialValue = '',
    delay = 350,
    minLength = 2,
    minimumDelay = 800,
    onApply,
} = {}) => {
    const value = ref(String(initialValue || ''));
    const lastApplied = ref(normalizeInput(initialValue));
    const suppressNextApply = ref(false);
    const normalizedMinimumDelay = Math.max(0, Number(minimumDelay) || 0);
    const normalizedDelay = Math.max(normalizedMinimumDelay, Number(delay) || 0);
    const normalizedMinLength = Math.max(0, Number(minLength) || 0);
    let debounceHandle = null;

    const shouldAutoApply = (nextRaw) => {
        const normalized = normalizeInput(nextRaw);

        if (normalized === '') {
            return true;
        }

        return normalized.length >= normalizedMinLength;
    };

    const cancelPending = () => {
        clearTimeout(debounceHandle);
        debounceHandle = null;
    };

    const apply = (nextRaw, { force = false } = {}) => {
        if (typeof onApply !== 'function') {
            return;
        }

        const normalized = normalizeInput(nextRaw);
        if (!force && normalized === lastApplied.value) {
            return;
        }

        lastApplied.value = normalized;
        onApply(normalized);
    };

    const applyNow = ({ force = false } = {}) => {
        cancelPending();
        apply(value.value, { force });
    };

    const syncFromServer = (nextValue) => {
        cancelPending();
        suppressNextApply.value = true;
        value.value = String(nextValue || '');
        lastApplied.value = normalizeInput(nextValue);
    };

    const clearAndApply = () => {
        const next = '';
        const hasChanged = normalizeInput(value.value) !== next;

        cancelPending();
        suppressNextApply.value = true;
        value.value = next;
        apply(next, { force: hasChanged });

        return hasChanged;
    };

    const normalizedValue = () => normalizeInput(value.value);
    const hasValue = computed(() => normalizedValue() !== '');

    watch(value, (nextValue) => {
        if (suppressNextApply.value) {
            suppressNextApply.value = false;
            return;
        }

        cancelPending();
        debounceHandle = setTimeout(() => {
            if (!shouldAutoApply(nextValue)) {
                return;
            }

            apply(nextValue);
        }, normalizedDelay);
    });

    onBeforeUnmount(() => {
        cancelPending();
    });

    return {
        value,
        applyNow,
        syncFromServer,
        clearAndApply,
        cancelPending,
        normalizedValue,
        hasValue,
    };
};
