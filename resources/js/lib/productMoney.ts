export type PriceUnit = 'rial' | 'toman';

export function toRial(displayAmount: number, unit: PriceUnit): number {
    const n = Number(displayAmount);
    if (! Number.isFinite(n) || n < 0) {
        return 0;
    }

    return unit === 'toman' ? Math.round(n * 10) : Math.round(n);
}

export function fromRial(rialAmount: number, unit: PriceUnit): number {
    const n = Number(rialAmount);
    if (! Number.isFinite(n) || n < 0) {
        return 0;
    }

    return unit === 'toman' ? Math.round(n / 10) : Math.round(n);
}

export function convertDisplayAmount(
    amount: number | string,
    from: PriceUnit,
    to: PriceUnit,
): number | '' {
    if (amount === '' || amount === null || amount === undefined) {
        return '';
    }

    const n = Number(amount);
    if (! Number.isFinite(n)) {
        return '';
    }

    return fromRial(toRial(n, from), to);
}

export type ProductDiscount = {
    amountRial: number;
    percent: number;
};

/** Frontend-only: compare_at_price > base_price (both in Rial). */
export function calcProductDiscount(
    basePriceRial: number | null | undefined,
    compareAtPriceRial: number | null | undefined,
): ProductDiscount | null {
    const base = Number(basePriceRial);
    const compare = Number(compareAtPriceRial);

    if (
        ! Number.isFinite(base) ||
        ! Number.isFinite(compare) ||
        compare <= base ||
        compare <= 0
    ) {
        return null;
    }

    const amountRial = Math.round(compare - base);
    const percent = Math.round((amountRial / compare) * 100);

    if (amountRial <= 0 || percent <= 0) {
        return null;
    }

    return { amountRial, percent };
}
