export type StorefrontOptionValue = {
    id: number;
    value: string;
    sort_order: number;
};

export type StorefrontOption = {
    id: number;
    name: string;
    sort_order: number;
    values: StorefrontOptionValue[];
};

export type StorefrontVariant = {
    id: number;
    option_value_ids: number[];
    price: number;
    compare_at_price?: number | null;
    stock_mode: string | null;
    stock_quantity?: number | null;
    in_stock: boolean;
    max_quantity: number;
    sku?: string | null;
};

export type SelectionMap = Record<number, number | ''>;

export function emptySelections(options: StorefrontOption[]): SelectionMap {
    const next: SelectionMap = {};
    options.forEach((option) => {
        next[option.id] = '';
    });
    return next;
}

export function selectionComplete(
    options: StorefrontOption[],
    selections: SelectionMap,
): boolean {
    return options.every((option) => {
        const selected = selections[option.id];
        return typeof selected === 'number' && selected > 0;
    });
}

export function selectedValueIds(
    options: StorefrontOption[],
    selections: SelectionMap,
): number[] {
    return options
        .map((option) => Number(selections[option.id]))
        .filter((id) => Number.isFinite(id) && id > 0)
        .sort((a, b) => a - b);
}

export function findMatchingVariant(
    variants: StorefrontVariant[],
    options: StorefrontOption[],
    selections: SelectionMap,
): StorefrontVariant | null {
    if (!selectionComplete(options, selections)) {
        return null;
    }

    const selected = selectedValueIds(options, selections);
    return (
        variants.find((variant) => {
            const ids = [...variant.option_value_ids].sort((a, b) => a - b);
            if (ids.length !== selected.length) {
                return false;
            }
            return ids.every((id, index) => id === selected[index]);
        }) ?? null
    );
}

/**
 * A value is available if some active variant includes it together with
 * the currently selected values from other options.
 */
export function isValuePossible(
    variants: StorefrontVariant[],
    options: StorefrontOption[],
    selections: SelectionMap,
    optionId: number,
    valueId: number,
): boolean {
    const hypothetical: SelectionMap = {
        ...selections,
        [optionId]: valueId,
    };

    const fixedIds = options
        .filter((option) => option.id !== optionId)
        .map((option) => Number(hypothetical[option.id]))
        .filter((id) => Number.isFinite(id) && id > 0);

    return variants.some((variant) => {
        const ids = variant.option_value_ids;
        if (!ids.includes(valueId)) {
            return false;
        }
        return fixedIds.every((id) => ids.includes(id));
    });
}

/**
 * Clears option values that no longer form any active variant with the rest
 * of the selection. When `preserveOptionId` is set (the option the user just
 * changed), that choice is kept and conflicting *other* selections are cleared.
 */
export function pruneImpossibleSelections(
    variants: StorefrontVariant[],
    options: StorefrontOption[],
    selections: SelectionMap,
    preserveOptionId?: number,
): SelectionMap {
    const next: SelectionMap = { ...selections };

    options.forEach((option) => {
        if (preserveOptionId !== undefined && option.id === preserveOptionId) {
            return;
        }
        const selected = next[option.id];
        if (typeof selected !== 'number' || selected < 1) {
            return;
        }
        if (!isValuePossible(variants, options, next, option.id, selected)) {
            next[option.id] = '';
        }
    });

    return next;
}
