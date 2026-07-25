import StatusBadge from '@/Components/App/StatusBadge';
import { useI18n } from '@/i18n';
import { fromRial, PriceUnit, toRial } from '@/lib/productMoney';
import { router, useForm } from '@inertiajs/react';
import { FormEvent, useMemo, useState } from 'react';

export type VariantOptionValue = {
    id: number;
    product_option_id: number;
    value: string;
    sort_order: number;
};

export type VariantOption = {
    id: number;
    product_id: number;
    name: string;
    sort_order: number;
    values: VariantOptionValue[];
};

export type VariantRow = {
    id: number;
    product_id: number;
    sku: string | null;
    price: number;
    compare_at_price: number | null;
    currency: string;
    stock_mode: string;
    stock_quantity: number | null;
    status: string;
    sort_order: number;
    option_value_ids: number[];
    options: Array<{
        option_id: number;
        option_name: string | null;
        value_id: number;
        value: string;
    }>;
};

export type VariantConfiguration = {
    product_id: number;
    product_structure: string;
    options: VariantOption[];
    variants: VariantRow[];
};

type Props = {
    productId: number;
    configuration: VariantConfiguration;
    priceDisplayUnit: PriceUnit;
    canEdit: boolean;
};

const MAX_OPTIONS = 3;

export default function OwnerVariantManager({
    productId,
    configuration,
    priceDisplayUnit,
    canEdit,
}: Props) {
    const { t, enumLabel, errorMessage } = useI18n();
    const priceUnit: PriceUnit =
        priceDisplayUnit === 'rial' ? 'rial' : 'toman';

    const options = useMemo(
        () =>
            [...configuration.options].sort(
                (a, b) => a.sort_order - b.sort_order || a.id - b.id,
            ),
        [configuration.options],
    );

    const variants = useMemo(
        () =>
            [...configuration.variants].sort(
                (a, b) => a.sort_order - b.sort_order || a.id - b.id,
            ),
        [configuration.variants],
    );

    const activeCount = variants.filter((v) => v.status === 'active').length;
    const [editingVariant, setEditingVariant] = useState<VariantRow | null>(
        null,
    );
    const [creatingVariant, setCreatingVariant] = useState(false);
    const [confirmDelete, setConfirmDelete] = useState<
        | { type: 'option'; option: VariantOption }
        | { type: 'value'; option: VariantOption; value: VariantOptionValue }
        | { type: 'variant'; variant: VariantRow }
        | null
    >(null);

    const optionForm = useForm({ name: '', sort_order: options.length });
    const [renamingOptionId, setRenamingOptionId] = useState<number | null>(
        null,
    );
    const renameOptionForm = useForm({ name: '', sort_order: 0 });
    const [addingValueOptionId, setAddingValueOptionId] = useState<
        number | null
    >(null);
    const valueForm = useForm({ value: '', sort_order: 0 });
    const [renamingValueId, setRenamingValueId] = useState<number | null>(null);
    const renameValueForm = useForm({ value: '', sort_order: 0 });

    const submitOption = (event: FormEvent) => {
        event.preventDefault();
        optionForm.post(route('owner.products.options.store', productId), {
            preserveScroll: true,
            onSuccess: () => optionForm.reset('name'),
        });
    };

    const moveOption = (option: VariantOption, direction: -1 | 1) => {
        const sorted = options;
        const index = sorted.findIndex((item) => item.id === option.id);
        const swapWith = sorted[index + direction];
        if (!swapWith) {
            return;
        }
        router.post(
            route('owner.products.options.update', {
                product: productId,
                option: option.id,
            }),
            { name: option.name, sort_order: swapWith.sort_order },
            {
                preserveScroll: true,
                onSuccess: () => {
                    router.post(
                        route('owner.products.options.update', {
                            product: productId,
                            option: swapWith.id,
                        }),
                        {
                            name: swapWith.name,
                            sort_order: option.sort_order,
                        },
                        { preserveScroll: true },
                    );
                },
            },
        );
    };

    const moveValue = (
        option: VariantOption,
        value: VariantOptionValue,
        direction: -1 | 1,
    ) => {
        const sorted = [...option.values].sort(
            (a, b) => a.sort_order - b.sort_order || a.id - b.id,
        );
        const index = sorted.findIndex((item) => item.id === value.id);
        const swapWith = sorted[index + direction];
        if (!swapWith) {
            return;
        }
        router.post(
            route('owner.products.options.values.update', {
                product: productId,
                option: option.id,
                value: value.id,
            }),
            { value: value.value, sort_order: swapWith.sort_order },
            {
                preserveScroll: true,
                onSuccess: () => {
                    router.post(
                        route('owner.products.options.values.update', {
                            product: productId,
                            option: option.id,
                            value: swapWith.id,
                        }),
                        {
                            value: swapWith.value,
                            sort_order: value.sort_order,
                        },
                        { preserveScroll: true },
                    );
                },
            },
        );
    };

    const runDelete = () => {
        if (!confirmDelete) {
            return;
        }
        if (confirmDelete.type === 'option') {
            router.delete(
                route('owner.products.options.destroy', [
                    productId,
                    confirmDelete.option.id,
                ]),
                { preserveScroll: true, onFinish: () => setConfirmDelete(null) },
            );
            return;
        }
        if (confirmDelete.type === 'value') {
            router.delete(
                route('owner.products.options.values.destroy', [
                    productId,
                    confirmDelete.option.id,
                    confirmDelete.value.id,
                ]),
                { preserveScroll: true, onFinish: () => setConfirmDelete(null) },
            );
            return;
        }
        router.delete(
            route('owner.products.variants.destroy', [
                productId,
                confirmDelete.variant.id,
            ]),
            { preserveScroll: true, onFinish: () => setConfirmDelete(null) },
        );
    };

    return (
        <div className="space-y-6">
            {activeCount < 1 && (
                <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
                    {t('owner.products.variants.publishWarning')}
                </div>
            )}

            <section className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 className="text-base font-bold text-public-fg">
                            {t('owner.products.variants.optionsTitle')}
                        </h2>
                        <p className="text-sm text-public-muted">
                            {t('owner.products.variants.optionsHint', {
                                max: MAX_OPTIONS,
                            })}
                        </p>
                    </div>
                </div>

                {canEdit && options.length < MAX_OPTIONS && (
                    <form
                        onSubmit={submitOption}
                        className="flex flex-wrap items-end gap-2 rounded-xl border border-public-border bg-public-overlay/40 p-3"
                    >
                        <label className="min-w-[12rem] flex-1 space-y-1">
                            <span className="text-xs font-medium text-public-muted">
                                {t('owner.products.variants.optionName')}
                            </span>
                            <input
                                className="w-full rounded-xl border-public-border"
                                value={optionForm.data.name}
                                onChange={(e) =>
                                    optionForm.setData('name', e.target.value)
                                }
                                placeholder={t(
                                    'owner.products.variants.optionNamePlaceholder',
                                )}
                            />
                            {optionForm.errors.name && (
                                <span className="text-xs text-public-danger">
                                    {errorMessage(optionForm.errors.name)}
                                </span>
                            )}
                        </label>
                        <button
                            type="submit"
                            disabled={optionForm.processing}
                            className="rounded-xl bg-public-accent px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
                        >
                            {t('owner.products.variants.addOption')}
                        </button>
                    </form>
                )}

                {options.length === 0 ? (
                    <p className="text-sm text-public-muted">
                        {t('owner.products.variants.noOptions')}
                    </p>
                ) : (
                    <ul className="space-y-4">
                        {options.map((option, optionIndex) => {
                            const values = [...option.values].sort(
                                (a, b) =>
                                    a.sort_order - b.sort_order || a.id - b.id,
                            );

                            return (
                                <li
                                    key={option.id}
                                    className="rounded-xl border border-public-border bg-public-elevated p-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        {renamingOptionId === option.id ? (
                                            <form
                                                className="flex flex-wrap items-center gap-2"
                                                onSubmit={(event) => {
                                                    event.preventDefault();
                                                    renameOptionForm.post(
                                                        route(
                                                            'owner.products.options.update',
                                                            [
                                                                productId,
                                                                option.id,
                                                            ],
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                            onSuccess: () =>
                                                                setRenamingOptionId(
                                                                    null,
                                                                ),
                                                        },
                                                    );
                                                }}
                                            >
                                                <input
                                                    className="rounded-xl border-public-border"
                                                    value={
                                                        renameOptionForm.data
                                                            .name
                                                    }
                                                    onChange={(e) =>
                                                        renameOptionForm.setData(
                                                            'name',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <button
                                                    type="submit"
                                                    className="text-sm font-semibold text-public-accent"
                                                >
                                                    {t('common.save')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-sm text-public-muted"
                                                    onClick={() =>
                                                        setRenamingOptionId(
                                                            null,
                                                        )
                                                    }
                                                >
                                                    {t('common.cancel')}
                                                </button>
                                            </form>
                                        ) : (
                                            <h3 className="font-semibold text-public-fg">
                                                {option.name}
                                            </h3>
                                        )}
                                        {canEdit && (
                                            <div className="flex flex-wrap gap-2 text-xs">
                                                <button
                                                    type="button"
                                                    className="text-public-muted hover:underline"
                                                    disabled={optionIndex === 0}
                                                    onClick={() =>
                                                        moveOption(option, -1)
                                                    }
                                                >
                                                    {t('products.moveEarlier')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-public-muted hover:underline"
                                                    disabled={
                                                        optionIndex ===
                                                        options.length - 1
                                                    }
                                                    onClick={() =>
                                                        moveOption(option, 1)
                                                    }
                                                >
                                                    {t('products.moveLater')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-public-accent hover:underline"
                                                    onClick={() => {
                                                        setRenamingOptionId(
                                                            option.id,
                                                        );
                                                        renameOptionForm.setData(
                                                            {
                                                                name: option.name,
                                                                sort_order:
                                                                    option.sort_order,
                                                            },
                                                        );
                                                    }}
                                                >
                                                    {t('common.edit')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-public-danger hover:underline"
                                                    onClick={() =>
                                                        setConfirmDelete({
                                                            type: 'option',
                                                            option,
                                                        })
                                                    }
                                                >
                                                    {t('common.delete')}
                                                </button>
                                            </div>
                                        )}
                                    </div>

                                    <ul className="mt-3 flex flex-wrap gap-2">
                                        {values.map((value, valueIndex) => (
                                            <li
                                                key={value.id}
                                                className="inline-flex items-center gap-2 rounded-full border border-public-border bg-public-overlay px-3 py-1 text-sm"
                                            >
                                                {renamingValueId ===
                                                value.id ? (
                                                    <form
                                                        className="flex items-center gap-1"
                                                        onSubmit={(event) => {
                                                            event.preventDefault();
                                                            renameValueForm.post(
                                                                route(
                                                                    'owner.products.options.values.update',
                                                                    [
                                                                        productId,
                                                                        option.id,
                                                                        value.id,
                                                                    ],
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                    onSuccess:
                                                                        () =>
                                                                            setRenamingValueId(
                                                                                null,
                                                                            ),
                                                                },
                                                            );
                                                        }}
                                                    >
                                                        <input
                                                            className="w-24 rounded-lg border-public-border text-sm"
                                                            value={
                                                                renameValueForm
                                                                    .data.value
                                                            }
                                                            onChange={(e) =>
                                                                renameValueForm.setData(
                                                                    'value',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                        <button
                                                            type="submit"
                                                            className="text-xs font-semibold text-public-accent"
                                                        >
                                                            {t('common.save')}
                                                        </button>
                                                    </form>
                                                ) : (
                                                    <span>{value.value}</span>
                                                )}
                                                {canEdit && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            className="text-xs text-public-muted"
                                                            disabled={
                                                                valueIndex === 0
                                                            }
                                                            onClick={() =>
                                                                moveValue(
                                                                    option,
                                                                    value,
                                                                    -1,
                                                                )
                                                            }
                                                        >
                                                            ↑
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="text-xs text-public-muted"
                                                            disabled={
                                                                valueIndex ===
                                                                values.length -
                                                                    1
                                                            }
                                                            onClick={() =>
                                                                moveValue(
                                                                    option,
                                                                    value,
                                                                    1,
                                                                )
                                                            }
                                                        >
                                                            ↓
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="text-xs text-public-accent"
                                                            onClick={() => {
                                                                setRenamingValueId(
                                                                    value.id,
                                                                );
                                                                renameValueForm.setData(
                                                                    {
                                                                        value: value.value,
                                                                        sort_order:
                                                                            value.sort_order,
                                                                    },
                                                                );
                                                            }}
                                                        >
                                                            {t('common.edit')}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="text-xs text-public-danger"
                                                            onClick={() =>
                                                                setConfirmDelete(
                                                                    {
                                                                        type: 'value',
                                                                        option,
                                                                        value,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            {t(
                                                                'common.delete',
                                                            )}
                                                        </button>
                                                    </>
                                                )}
                                            </li>
                                        ))}
                                    </ul>

                                    {canEdit && (
                                        <div className="mt-3">
                                            {addingValueOptionId ===
                                            option.id ? (
                                                <form
                                                    className="flex flex-wrap items-end gap-2"
                                                    onSubmit={(event) => {
                                                        event.preventDefault();
                                                        valueForm.post(
                                                            route(
                                                                'owner.products.options.values.store',
                                                                [
                                                                    productId,
                                                                    option.id,
                                                                ],
                                                            ),
                                                            {
                                                                preserveScroll: true,
                                                                onSuccess:
                                                                    () => {
                                                                        valueForm.reset(
                                                                            'value',
                                                                        );
                                                                        setAddingValueOptionId(
                                                                            null,
                                                                        );
                                                                    },
                                                            },
                                                        );
                                                    }}
                                                >
                                                    <input
                                                        className="rounded-xl border-public-border"
                                                        value={
                                                            valueForm.data.value
                                                        }
                                                        onChange={(e) =>
                                                            valueForm.setData(
                                                                'value',
                                                                e.target.value,
                                                            )
                                                        }
                                                        placeholder={t(
                                                            'owner.products.variants.valuePlaceholder',
                                                        )}
                                                    />
                                                    {valueForm.errors.value && (
                                                        <span className="w-full text-xs text-public-danger">
                                                            {errorMessage(
                                                                valueForm.errors
                                                                    .value,
                                                            )}
                                                        </span>
                                                    )}
                                                    <button
                                                        type="submit"
                                                        className="rounded-xl bg-public-accent px-3 py-2 text-sm font-semibold text-white"
                                                    >
                                                        {t(
                                                            'owner.products.variants.addValue',
                                                        )}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="text-sm text-public-muted"
                                                        onClick={() =>
                                                            setAddingValueOptionId(
                                                                null,
                                                            )
                                                        }
                                                    >
                                                        {t('common.cancel')}
                                                    </button>
                                                </form>
                                            ) : (
                                                <button
                                                    type="button"
                                                    className="text-sm font-medium text-public-accent hover:underline"
                                                    onClick={() => {
                                                        setAddingValueOptionId(
                                                            option.id,
                                                        );
                                                        valueForm.setData({
                                                            value: '',
                                                            sort_order:
                                                                values.length,
                                                        });
                                                    }}
                                                >
                                                    {t(
                                                        'owner.products.variants.addValue',
                                                    )}
                                                </button>
                                            )}
                                        </div>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                )}
            </section>

            <section className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 className="text-base font-bold text-public-fg">
                            {t('owner.products.variants.listTitle')}
                        </h2>
                        <p className="text-sm text-public-muted">
                            {t('owner.products.variants.listHint')}
                        </p>
                    </div>
                    {canEdit && (
                        <button
                            type="button"
                            disabled={options.length === 0}
                            onClick={() => setCreatingVariant(true)}
                            className="rounded-xl bg-public-accent px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
                        >
                            {t('owner.products.variants.addVariant')}
                        </button>
                    )}
                </div>

                {variants.length === 0 ? (
                    <p className="text-sm text-public-muted">
                        {t('owner.products.variants.noVariants')}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-public-border">
                        <table className="min-w-full divide-y divide-public-border text-sm">
                            <thead className="bg-public-overlay/60 text-start text-xs font-semibold uppercase tracking-wide text-public-muted">
                                <tr>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.status',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.sku',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.combination',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.price',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.compareAt',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.stockMode',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.variants.columns.stock',
                                        )}
                                    </th>
                                    <th className="px-3 py-2">
                                        {t(
                                            'owner.products.columns.actions',
                                        )}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-public-border">
                                {variants.map((variant) => (
                                    <tr key={variant.id}>
                                        <td className="px-3 py-2">
                                            <StatusBadge
                                                tone={
                                                    variant.status === 'active'
                                                        ? 'success'
                                                        : 'neutral'
                                                }
                                            >
                                                {enumLabel(variant.status)}
                                            </StatusBadge>
                                        </td>
                                        <td className="px-3 py-2 font-mono text-xs">
                                            {variant.sku || '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {variant.options
                                                .map(
                                                    (item) =>
                                                        `${item.option_name}: ${item.value}`,
                                                )
                                                .join(' / ') || '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fromRial(
                                                variant.price,
                                                priceUnit,
                                            ).toLocaleString()}
                                        </td>
                                        <td className="px-3 py-2">
                                            {variant.compare_at_price == null
                                                ? '—'
                                                : fromRial(
                                                      variant.compare_at_price,
                                                      priceUnit,
                                                  ).toLocaleString()}
                                        </td>
                                        <td className="px-3 py-2">
                                            {enumLabel(variant.stock_mode)}
                                        </td>
                                        <td className="px-3 py-2">
                                            {variant.stock_mode === 'unlimited'
                                                ? '∞'
                                                : (variant.stock_quantity ??
                                                  0)}
                                        </td>
                                        <td className="px-3 py-2">
                                            {canEdit && (
                                                <div className="flex flex-wrap gap-2 text-xs">
                                                    <button
                                                        type="button"
                                                        className="font-medium text-public-accent hover:underline"
                                                        onClick={() =>
                                                            setEditingVariant(
                                                                variant,
                                                            )
                                                        }
                                                    >
                                                        {t('common.edit')}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="font-medium text-public-danger hover:underline"
                                                        onClick={() =>
                                                            setConfirmDelete({
                                                                type: 'variant',
                                                                variant,
                                                            })
                                                        }
                                                    >
                                                        {t('common.delete')}
                                                    </button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            {(creatingVariant || editingVariant) && (
                <VariantEditorModal
                    productId={productId}
                    options={options}
                    priceUnit={priceUnit}
                    variant={editingVariant}
                    onClose={() => {
                        setCreatingVariant(false);
                        setEditingVariant(null);
                    }}
                />
            )}

            {confirmDelete && (
                <Modal
                    title={t('owner.products.variants.deleteTitle')}
                    onClose={() => setConfirmDelete(null)}
                >
                    <p className="mb-4 text-sm text-public-muted">
                        {confirmDelete.type === 'option'
                            ? t('owner.products.variants.deleteOptionBody', {
                                  name: confirmDelete.option.name,
                              })
                            : confirmDelete.type === 'value'
                              ? t('owner.products.variants.deleteValueBody', {
                                    name: confirmDelete.value.value,
                                })
                              : t(
                                    'owner.products.variants.deleteVariantBody',
                                    {
                                        sku:
                                            confirmDelete.variant.sku ||
                                            `#${confirmDelete.variant.id}`,
                                    },
                                )}
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            className="rounded-xl border border-public-border px-3 py-2 text-sm"
                            onClick={() => setConfirmDelete(null)}
                        >
                            {t('common.cancel')}
                        </button>
                        <button
                            type="button"
                            className="rounded-xl bg-public-danger px-3 py-2 text-sm font-semibold text-white"
                            onClick={runDelete}
                        >
                            {t('common.delete')}
                        </button>
                    </div>
                </Modal>
            )}
        </div>
    );
}

function VariantEditorModal({
    productId,
    options,
    priceUnit,
    variant,
    onClose,
}: {
    productId: number;
    options: VariantOption[];
    priceUnit: PriceUnit;
    variant: VariantRow | null;
    onClose: () => void;
}) {
    const { t, errorMessage } = useI18n();
    const isEdit = variant !== null;

    const initialSelections: Record<number, number | ''> = {};
    options.forEach((option) => {
        const selected = variant?.options.find(
            (item) => item.option_id === option.id,
        );
        initialSelections[option.id] = selected?.value_id ?? '';
    });

    const form = useForm({
        sku: variant?.sku ?? '',
        price: variant
            ? fromRial(variant.price, priceUnit)
            : 0,
        compare_at_price:
            variant?.compare_at_price == null
                ? ('' as const)
                : fromRial(variant.compare_at_price, priceUnit),
        stock_mode: variant?.stock_mode ?? 'finite',
        stock_quantity: variant?.stock_quantity ?? 0,
        status: variant?.status ?? 'active',
        sort_order: variant?.sort_order ?? 0,
        selections: initialSelections,
        option_value_ids: [] as number[],
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const optionValueIds = options.map((option) => {
            const selected = form.data.selections[option.id];
            return Number(selected);
        });

        if (optionValueIds.some((id) => !id || Number.isNaN(id))) {
            form.setError(
                'option_value_ids',
                t('owner.products.variants.partialCombination'),
            );
            return;
        }

        form.clearErrors('option_value_ids');
        form.transform((data) => ({
            sku: data.sku === '' ? null : data.sku,
            price: toRial(Number(data.price) || 0, priceUnit),
            compare_at_price:
                data.compare_at_price === '' || data.compare_at_price === null
                    ? null
                    : toRial(Number(data.compare_at_price), priceUnit),
            stock_mode: data.stock_mode,
            stock_quantity:
                data.stock_mode === 'unlimited'
                    ? null
                    : Number(data.stock_quantity) || 0,
            status: data.status,
            sort_order: Number(data.sort_order) || 0,
            option_value_ids: optionValueIds,
        }));

        const url = isEdit
            ? route('owner.products.variants.update', [productId, variant.id])
            : route('owner.products.variants.store', productId);

        form.post(url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Modal
            title={
                isEdit
                    ? t('owner.products.variants.editTitle')
                    : t('owner.products.variants.createTitle')
            }
            onClose={onClose}
            wide
        >
            <form onSubmit={submit} className="space-y-3">
                <label className="block space-y-1">
                    <span className="text-sm font-medium">
                        {t('owner.products.variants.columns.status')}
                    </span>
                    <select
                        className="w-full rounded-xl border-public-border"
                        value={form.data.status}
                        onChange={(e) => form.setData('status', e.target.value)}
                    >
                        <option value="active">{t('enums.active')}</option>
                        <option value="disabled">{t('enums.disabled')}</option>
                    </select>
                </label>

                <label className="block space-y-1">
                    <span className="text-sm font-medium">
                        {t('owner.products.variants.columns.sku')}
                    </span>
                    <input
                        className="w-full rounded-xl border-public-border"
                        value={form.data.sku}
                        onChange={(e) => form.setData('sku', e.target.value)}
                    />
                    {form.errors.sku && (
                        <span className="text-xs text-public-danger">
                            {errorMessage(form.errors.sku)}
                        </span>
                    )}
                </label>

                <div className="grid gap-3 sm:grid-cols-2">
                    <label className="block space-y-1">
                        <span className="text-sm font-medium">
                            {t('owner.products.variants.columns.price')}
                        </span>
                        <input
                            type="number"
                            min={0}
                            className="w-full rounded-xl border-public-border"
                            value={form.data.price}
                            onChange={(e) =>
                                form.setData(
                                    'price',
                                    Number(e.target.value) || 0,
                                )
                            }
                        />
                        {form.errors.price && (
                            <span className="text-xs text-public-danger">
                                {errorMessage(form.errors.price)}
                            </span>
                        )}
                    </label>
                    <label className="block space-y-1">
                        <span className="text-sm font-medium">
                            {t('owner.products.variants.columns.compareAt')}
                        </span>
                        <input
                            type="number"
                            min={0}
                            className="w-full rounded-xl border-public-border"
                            value={form.data.compare_at_price}
                            onChange={(e) =>
                                form.setData(
                                    'compare_at_price',
                                    e.target.value === ''
                                        ? ''
                                        : Number(e.target.value),
                                )
                            }
                        />
                        {form.errors.compare_at_price && (
                            <span className="text-xs text-public-danger">
                                {errorMessage(form.errors.compare_at_price)}
                            </span>
                        )}
                    </label>
                </div>

                <div className="grid gap-3 sm:grid-cols-2">
                    <label className="block space-y-1">
                        <span className="text-sm font-medium">
                            {t('owner.products.variants.columns.stockMode')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border"
                            value={form.data.stock_mode}
                            onChange={(e) =>
                                form.setData('stock_mode', e.target.value)
                            }
                        >
                            <option value="finite">{t('enums.finite')}</option>
                            <option value="unlimited">
                                {t('enums.unlimited')}
                            </option>
                            <option value="manual">{t('enums.manual')}</option>
                        </select>
                    </label>
                    <label className="block space-y-1">
                        <span className="text-sm font-medium">
                            {t('owner.products.variants.columns.stock')}
                        </span>
                        <input
                            type="number"
                            min={0}
                            disabled={form.data.stock_mode === 'unlimited'}
                            className="w-full rounded-xl border-public-border disabled:opacity-50"
                            value={form.data.stock_quantity ?? 0}
                            onChange={(e) =>
                                form.setData(
                                    'stock_quantity',
                                    Number(e.target.value) || 0,
                                )
                            }
                        />
                        {form.errors.stock_quantity && (
                            <span className="text-xs text-public-danger">
                                {errorMessage(form.errors.stock_quantity)}
                            </span>
                        )}
                    </label>
                </div>

                <div className="space-y-2 rounded-xl border border-public-border p-3">
                    <p className="text-sm font-medium text-public-fg">
                        {t('owner.products.variants.combination')}
                    </p>
                    {options.map((option) => (
                        <label key={option.id} className="block space-y-1">
                            <span className="text-xs text-public-muted">
                                {option.name}
                            </span>
                            <select
                                className="w-full rounded-xl border-public-border"
                                value={form.data.selections[option.id] ?? ''}
                                onChange={(e) =>
                                    form.setData('selections', {
                                        ...form.data.selections,
                                        [option.id]:
                                            e.target.value === ''
                                                ? ''
                                                : Number(e.target.value),
                                    })
                                }
                            >
                                <option value="">
                                    {t('owner.products.variants.selectValue')}
                                </option>
                                {[...option.values]
                                    .sort(
                                        (a, b) =>
                                            a.sort_order - b.sort_order ||
                                            a.id - b.id,
                                    )
                                    .map((value) => (
                                        <option key={value.id} value={value.id}>
                                            {value.value}
                                        </option>
                                    ))}
                            </select>
                        </label>
                    ))}
                    {(form.errors.option_value_ids ||
                        (form.errors as Record<string, string>)[
                            'option_value_ids.0'
                        ]) && (
                        <span className="text-xs text-public-danger">
                            {errorMessage(
                                form.errors.option_value_ids ||
                                    (form.errors as Record<string, string>)[
                                        'option_value_ids.0'
                                    ],
                            )}
                        </span>
                    )}
                </div>

                <div className="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        className="rounded-xl border border-public-border px-3 py-2 text-sm"
                        onClick={onClose}
                    >
                        {t('common.cancel')}
                    </button>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="rounded-xl bg-public-accent px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
                    >
                        {t('common.save')}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

function Modal({
    title,
    onClose,
    children,
    wide = false,
}: {
    title: string;
    onClose: () => void;
    children: React.ReactNode;
    wide?: boolean;
}) {
    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button
                type="button"
                className="absolute inset-0 bg-slate-900/40"
                aria-label="close"
                onClick={onClose}
            />
            <div
                className={`relative z-10 max-h-[90vh] w-full overflow-y-auto rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public ${
                    wide ? 'max-w-lg' : 'max-w-md'
                }`}
            >
                <h3 className="mb-4 text-base font-bold text-public-fg">
                    {title}
                </h3>
                {children}
            </div>
        </div>
    );
}
