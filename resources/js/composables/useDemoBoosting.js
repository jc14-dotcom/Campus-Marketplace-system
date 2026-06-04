const STORAGE_KEY = 'marketplace_demo_boosts_v1';
const DAY_IN_MS = 24 * 60 * 60 * 1000;

const canUseStorage = () => {
    return typeof window !== 'undefined' && typeof window.localStorage !== 'undefined';
};

const toNumber = (value) => {
    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed : 0;
};

const normalizeBoostEntry = (entry, nowMs) => {
    const expiresAt = toNumber(entry?.expiresAt);
    const days = toNumber(entry?.days);
    const price = toNumber(entry?.price);
    const paymentMethod = String(entry?.paymentMethod || 'GCash');

    if (expiresAt <= nowMs || days <= 0 || price <= 0) {
        return null;
    }

    return {
        expiresAt,
        days,
        price,
        paymentMethod,
    };
};

const sanitizeBoostMap = (input) => {
    const nowMs = Date.now();
    const cleaned = {};

    Object.entries(input || {}).forEach(([rawId, entry]) => {
        const productId = String(toNumber(rawId));
        if (productId === '0') {
            return;
        }

        const normalized = normalizeBoostEntry(entry, nowMs);
        if (!normalized) {
            return;
        }

        cleaned[productId] = normalized;
    });

    return cleaned;
};

const writeBoostMap = (map) => {
    if (!canUseStorage()) {
        return;
    }

    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(map || {}));
};

export const getDemoBoostMap = () => {
    if (!canUseStorage()) {
        return {};
    }

    let parsed = {};

    try {
        parsed = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '{}');
    } catch {
        parsed = {};
    }

    const cleaned = sanitizeBoostMap(parsed);
    const hasChanges = JSON.stringify(cleaned) !== JSON.stringify(parsed);

    if (hasChanges) {
        writeBoostMap(cleaned);
    }

    return cleaned;
};

export const notifyDemoBoostUpdated = () => {
    if (typeof window === 'undefined') {
        return;
    }

    window.dispatchEvent(new CustomEvent('app:demo-boost-updated'));
};

export const saveDemoBoost = ({ productId, days, price, paymentMethod }) => {
    const numericProductId = toNumber(productId);
    const numericDays = toNumber(days);
    const numericPrice = toNumber(price);

    if (!numericProductId || !numericDays || !numericPrice) {
        return null;
    }

    const map = getDemoBoostMap();
    const expiresAt = Date.now() + (numericDays * DAY_IN_MS);

    map[String(numericProductId)] = {
        expiresAt,
        days: numericDays,
        price: numericPrice,
        paymentMethod: String(paymentMethod || 'GCash'),
    };

    writeBoostMap(map);
    notifyDemoBoostUpdated();

    return map[String(numericProductId)];
};

const buildBoostBadgeText = (daysLeft) => {
    return `Sponsored - ${daysLeft}d left`;
};

export const decorateWithDemoBoost = (product, map) => {
    const source = map || getDemoBoostMap();
    const id = String(toNumber(product?.id));
    const boost = source[id];

    if (!boost) {
        return {
            ...product,
            isBoosted: false,
            boostDaysLeft: 0,
            boostBadgeText: '',
        };
    }

    const daysLeft = Math.max(1, Math.ceil((toNumber(boost.expiresAt) - Date.now()) / DAY_IN_MS));

    return {
        ...product,
        isBoosted: true,
        boostDaysLeft: daysLeft,
        boostBadgeText: buildBoostBadgeText(daysLeft),
    };
};

export const sortBoostedFirst = (products) => {
    return [...(products || [])]
        .map((item, index) => ({ item, index }))
        .sort((left, right) => {
            const boostedDelta = Number(Boolean(right.item.isBoosted)) - Number(Boolean(left.item.isBoosted));
            if (boostedDelta !== 0) {
                return boostedDelta;
            }

            return left.index - right.index;
        })
        .map(({ item }) => item);
};

export const hydrateDemoBoostProducts = (products, map) => {
    const source = map || getDemoBoostMap();
    const decorated = (products || []).map((product) => decorateWithDemoBoost(product, source));

    return sortBoostedFirst(decorated);
};
