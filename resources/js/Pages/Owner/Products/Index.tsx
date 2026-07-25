import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useMemo, useState } from 'react';

type ProductRow = {
    id: number;
    name: string;
    slug: string;
    sku: string | null;
    status: string;
    is_active: boolean;
    is_archived: boolean;
    category_name: string | null;
    base_price: number;
    compare_at_price: number | null;
    currency: string;
    stock_mode: string;
    stock_quantity: number | null;
    primary_image_url: string | null;
    can_update: boolean;
    can_publish: boolean;
    can_hide: boolean;
    can_toggle: boolean;
    can_archive: boolean;
};

type Category = { id: number; name: string };

type Pagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

type Filters = {
    search: string;
    status: string;
    category_id: string;
    sort: string;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    products: ProductRow[];
    pagination: Pagination;
    filters: Filters;
    categories: Category[];
    statusOptions: string[];
    canCreate: boolean;
    canManageCategories: boolean;
    status?: string | null;
};

export default function OwnerProductsIndex({
    store,
    owner,
    products,
    pagination,
    filters,
    categories,
    statusOptions,
    canCreate,
    canManageCategories,
    status,
}: Props) {
    const { t, formatCurrency, enumLabel } = useI18n();
    const [priceTarget, setPriceTarget] = useState<ProductRow | null>(null);
    const [stockTarget, setStockTarget] = useState<ProductRow | null>(null);
    const [archiveTarget, setArchiveTarget] = useState<ProductRow | null>(null);
    const [flash, setFlash] = useState<string | null>(null);
    const [localFilters, setLocalFilters] = useState<Filters>(filters);

    useEffect(() => {
        setLocalFilters(filters);
    }, [filters]);

    useEffect(() => {
        if (!status) {
            return;
        }
        const map: Record<string, string> = {
            product_created: t('owner.products.flash.created'),
            product_updated: t('owner.products.flash.updated'),
            price_updated: t('owner.products.flash.price'),
            stock_updated: t('owner.products.flash.stock'),
            product_published: t('owner.products.flash.published'),
            product_hidden: t('owner.products.flash.hidden'),
            product_archived: t('owner.products.flash.archived'),
            product_activated: t('owner.products.flash.published'),
            product_deactivated: t('owner.products.flash.hidden'),
        };
        setFlash(map[status] ?? null);
    }, [status, t]);

    const queryBase = useMemo(
        () => ({
            search: localFilters.search || undefined,
            status: localFilters.status || undefined,
            category_id: localFilters.category_id || undefined,
            sort: localFilters.sort || 'newest',
        }),
        [localFilters],
    );

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();
        router.get(route('owner.products.index'), queryBase, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const goToPage = (page: number) => {
        router.get(
            route('owner.products.index'),
            { ...queryBase, page },
            { preserveState: true, preserveScroll: true },
        );
    };

    const stockLabel = (product: ProductRow) => {
        if (product.stock_mode === 'unlimited') {
            return t('enums.unlimited');
        }
        return String(product.stock_quantity ?? 0);
    };

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.products.title')} />

            <div className="space-y-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                            {t('owner.products.title')}
                        </h1>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.products.subtitle')}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canManageCategories && (
                            <Link
                                href={route('owner.categories.index')}
                                className="inline-flex min-h-10 items-center rounded-public border border-public-border bg-public-elevated px-4 py-2 text-sm font-semibold text-public-fg hover:bg-public-overlay"
                            >
                                {t('owner.categories.title')}
                            </Link>
                        )}
                        {canCreate && (
                            <Link
                                href={route('owner.products.create')}
                                className="inline-flex min-h-10 items-center rounded-public bg-public-primary px-4 py-2 text-sm font-semibold text-public-primary-fg shadow-public-sm hover:bg-public-primary-hover"
                            >
                                {t('owner.products.add')}
                            </Link>
                        )}
                    </div>
                </div>

                {flash && (
                    <div className="rounded-xl border border-public-success/20 bg-public-success-soft px-4 py-3 text-sm text-public-success">
                        {flash}
                    </div>
                )}

                <form
                    onSubmit={applyFilters}
                    className="grid gap-3 rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:grid-cols-2 lg:grid-cols-5"
                >
                    <label className="block space-y-1 lg:col-span-2">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.products.filters.search')}
                        </span>
                        <input
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm text-public-fg"
                            value={localFilters.search}
                            onChange={(e) =>
                                setLocalFilters((current) => ({
                                    ...current,
                                    search: e.target.value,
                                }))
                            }
                            placeholder={t('owner.products.filters.searchHint')}
                        />
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.products.filters.status')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm text-public-fg"
                            value={localFilters.status}
                            onChange={(e) =>
                                setLocalFilters((current) => ({
                                    ...current,
                                    status: e.target.value,
                                }))
                            }
                        >
                            <option value="">{t('common.all')}</option>
                            {statusOptions.map((value) => (
                                <option key={value} value={value}>
                                    {enumLabel(value)}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.products.filters.category')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm text-public-fg"
                            value={localFilters.category_id}
                            onChange={(e) =>
                                setLocalFilters((current) => ({
                                    ...current,
                                    category_id: e.target.value,
                                }))
                            }
                        >
                            <option value="">{t('common.all')}</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.products.filters.sort')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm text-public-fg"
                            value={localFilters.sort}
                            onChange={(e) =>
                                setLocalFilters((current) => ({
                                    ...current,
                                    sort: e.target.value,
                                }))
                            }
                        >
                            <option value="newest">
                                {t('owner.products.sort.newest')}
                            </option>
                            <option value="oldest">
                                {t('owner.products.sort.oldest')}
                            </option>
                            <option value="name">
                                {t('owner.products.sort.name')}
                            </option>
                            <option value="price">
                                {t('owner.products.sort.price')}
                            </option>
                            <option value="stock">
                                {t('owner.products.sort.stock')}
                            </option>
                        </select>
                    </label>
                    <div className="flex items-end sm:col-span-2 lg:col-span-5">
                        <button
                            type="submit"
                            className="rounded-public bg-public-soft px-4 py-2 text-sm font-semibold text-public-soft-fg"
                        >
                            {t('owner.products.filters.apply')}
                        </button>
                    </div>
                </form>

                {products.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-public-border bg-public-elevated px-6 py-12 text-center shadow-public-sm">
                        <p className="text-base font-semibold text-public-fg">
                            {t('owner.products.emptyTitle')}
                        </p>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.products.emptyHint')}
                        </p>
                        {canCreate && (
                            <Link
                                href={route('owner.products.create')}
                                className="mt-4 inline-flex rounded-public bg-public-primary px-4 py-2 text-sm font-semibold text-public-primary-fg"
                            >
                                {t('owner.products.add')}
                            </Link>
                        )}
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm lg:block">
                            <div className="overflow-x-auto">
                                <table className="min-w-full text-sm">
                                    <thead className="bg-public-overlay/60 text-public-muted">
                                        <tr>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.products.columns.product')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.products.columns.category')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.products.columns.price')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.products.columns.stock')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.products.columns.status')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.products.columns.actions')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-public-border">
                                        {products.map((product) => (
                                            <tr
                                                key={product.id}
                                                className="hover:bg-public-overlay/40"
                                            >
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-3">
                                                        <ProductAvatar
                                                            url={product.primary_image_url}
                                                            name={product.name}
                                                        />
                                                        <div>
                                                            <span className="font-medium text-public-fg">
                                                                {product.name}
                                                            </span>
                                                            {product.sku && (
                                                                <p className="text-xs text-public-muted">
                                                                    {product.sku}
                                                                </p>
                                                            )}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-public-muted">
                                                    {product.category_name ??
                                                        t('owner.products.fields.noCategory')}
                                                </td>
                                                <td className="px-4 py-3 text-public-fg">
                                                    {formatCurrency(
                                                        product.base_price,
                                                        product.currency,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-public-fg">
                                                    {stockLabel(product)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <StatusPill status={product.status} />
                                                </td>
                                                <td className="px-4 py-3">
                                                    <ActionButtons
                                                        product={product}
                                                        query={queryBase}
                                                        onPrice={() => setPriceTarget(product)}
                                                        onStock={() => setStockTarget(product)}
                                                        onArchive={() =>
                                                            setArchiveTarget(product)
                                                        }
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div className="space-y-3 lg:hidden">
                            {products.map((product) => (
                                <article
                                    key={product.id}
                                    className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm"
                                >
                                    <div className="flex items-start gap-3">
                                        <ProductAvatar
                                            url={product.primary_image_url}
                                            name={product.name}
                                        />
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-start justify-between gap-2">
                                                <h2 className="truncate font-semibold text-public-fg">
                                                    {product.name}
                                                </h2>
                                                <StatusPill status={product.status} />
                                            </div>
                                            <p className="mt-1 text-xs text-public-muted">
                                                {product.category_name ??
                                                    t('owner.products.fields.noCategory')}
                                            </p>
                                            <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-public-fg">
                                                <span>
                                                    {formatCurrency(
                                                        product.base_price,
                                                        product.currency,
                                                    )}
                                                </span>
                                                <span className="text-public-muted">
                                                    {t('owner.products.columns.stock')}:{' '}
                                                    {stockLabel(product)}
                                                </span>
                                            </div>
                                            <div className="mt-3">
                                                <ActionButtons
                                                    product={product}
                                                    query={queryBase}
                                                    onPrice={() => setPriceTarget(product)}
                                                    onStock={() => setStockTarget(product)}
                                                    onArchive={() =>
                                                        setArchiveTarget(product)
                                                    }
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            ))}
                        </div>

                        <PaginationBar
                            pagination={pagination}
                            onPage={goToPage}
                        />
                    </>
                )}
            </div>

            {priceTarget && (
                <PriceModal
                    product={priceTarget}
                    query={queryBase}
                    onClose={() => setPriceTarget(null)}
                />
            )}
            {stockTarget && (
                <StockModal
                    product={stockTarget}
                    query={queryBase}
                    onClose={() => setStockTarget(null)}
                />
            )}
            {archiveTarget && (
                <ConfirmModal
                    title={t('owner.products.archiveConfirmTitle')}
                    body={t('owner.products.archiveConfirmBody', {
                        name: archiveTarget.name,
                    })}
                    confirmLabel={t('owner.products.actions.archive')}
                    onClose={() => setArchiveTarget(null)}
                    onConfirm={() => {
                        router.post(
                            route('owner.products.archive', archiveTarget.id),
                            queryBase,
                            {
                                preserveScroll: true,
                                onFinish: () => setArchiveTarget(null),
                            },
                        );
                    }}
                />
            )}
        </OwnerLayout>
    );
}

function ProductAvatar({ url, name }: { url: string | null; name: string }) {
    return (
        <div className="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-public-border bg-public-bg">
            {url ? (
                <img src={url} alt={name} className="h-full w-full object-cover" />
            ) : (
                <span className="text-xs font-bold text-public-muted">
                    {name.slice(0, 1)}
                </span>
            )}
        </div>
    );
}

function StatusPill({ status }: { status: string }) {
    const { enumLabel } = useI18n();
    const active = status === 'published';
    const archived = status === 'archived';

    return (
        <span
            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${
                archived
                    ? 'bg-public-danger-soft text-public-danger'
                    : active
                      ? 'bg-public-success-soft text-public-success'
                      : 'bg-public-overlay text-public-muted'
            }`}
        >
            {enumLabel(status)}
        </span>
    );
}

function ActionButtons({
    product,
    query,
    onPrice,
    onStock,
    onArchive,
}: {
    product: ProductRow;
    query: Record<string, string | undefined>;
    onPrice: () => void;
    onStock: () => void;
    onArchive: () => void;
}) {
    const { t } = useI18n();

    const postAction = (routeName: string) => {
        router.post(route(routeName, product.id), query, { preserveScroll: true });
    };

    return (
        <div className="flex flex-wrap gap-1.5">
            {product.can_update && (
                <Link
                    href={route('owner.products.edit', product.id)}
                    className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                >
                    {t('owner.products.actions.edit')}
                </Link>
            )}
            {product.can_update && (
                <button
                    type="button"
                    onClick={onPrice}
                    className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                >
                    {t('owner.products.actions.price')}
                </button>
            )}
            {product.can_update && (
                <button
                    type="button"
                    onClick={onStock}
                    className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                >
                    {t('owner.products.actions.stock')}
                </button>
            )}
            {product.can_publish && product.status !== 'published' && (
                <button
                    type="button"
                    onClick={() => postAction('owner.products.publish')}
                    className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                >
                    {t('owner.products.actions.publish')}
                </button>
            )}
            {product.can_hide && product.status === 'published' && (
                <button
                    type="button"
                    onClick={() => postAction('owner.products.hide')}
                    className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                >
                    {t('owner.products.actions.hide')}
                </button>
            )}
            {product.can_archive && (
                <button
                    type="button"
                    onClick={onArchive}
                    className="rounded-lg border border-public-danger/30 px-2.5 py-1.5 text-xs font-medium text-public-danger hover:bg-public-danger-soft"
                >
                    {t('owner.products.actions.archive')}
                </button>
            )}
        </div>
    );
}

function PaginationBar({
    pagination,
    onPage,
}: {
    pagination: Pagination;
    onPage: (page: number) => void;
}) {
    const { t } = useI18n();
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-public-border bg-public-elevated px-4 py-3 text-sm shadow-public-sm">
            <p className="text-public-muted">
                {t('owner.products.pagination.summary', {
                    from: pagination.from ?? 0,
                    to: pagination.to ?? 0,
                    total: pagination.total,
                })}
            </p>
            <div className="flex gap-2">
                <button
                    type="button"
                    disabled={pagination.current_page <= 1}
                    onClick={() => onPage(pagination.current_page - 1)}
                    className="rounded-public border border-public-border px-3 py-1.5 disabled:opacity-40"
                >
                    {t('common.prev')}
                </button>
                <button
                    type="button"
                    disabled={pagination.current_page >= pagination.last_page}
                    onClick={() => onPage(pagination.current_page + 1)}
                    className="rounded-public border border-public-border px-3 py-1.5 disabled:opacity-40"
                >
                    {t('common.next')}
                </button>
            </div>
        </div>
    );
}

function PriceModal({
    product,
    query,
    onClose,
}: {
    product: ProductRow;
    query: Record<string, string | undefined>;
    onClose: () => void;
}) {
    const { t, errorMessage } = useI18n();
    const form = useForm({
        base_price: product.base_price,
        compare_at_price: product.compare_at_price ?? '',
        ...query,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            base_price: Number(data.base_price) || 0,
            compare_at_price:
                data.compare_at_price === '' || data.compare_at_price === null
                    ? null
                    : Number(data.compare_at_price) || 0,
            search: query.search,
            status: query.status,
            category_id: query.category_id,
            sort: query.sort,
        }));
        form.post(route('owner.products.price', product.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Modal title={t('owner.products.modals.priceTitle')} onClose={onClose}>
            <form onSubmit={submit} className="space-y-3">
                <label className="block space-y-1">
                    <span className="text-sm font-medium">{t('owner.products.fields.price')}</span>
                    <input
                        type="number"
                        min={0}
                        className="w-full rounded-xl border-public-border"
                        value={form.data.base_price}
                        onChange={(e) =>
                            form.setData('base_price', Number(e.target.value) || 0)
                        }
                    />
                    {form.errors.base_price && (
                        <span className="text-xs text-public-danger">
                            {errorMessage(form.errors.base_price)}
                        </span>
                    )}
                </label>
                <label className="block space-y-1">
                    <span className="text-sm font-medium">
                        {t('owner.products.fields.compareAt')}
                    </span>
                    <input
                        type="number"
                        min={0}
                        className="w-full rounded-xl border-public-border"
                        value={form.data.compare_at_price}
                        onChange={(e) =>
                            form.setData(
                                'compare_at_price',
                                e.target.value === '' ? '' : Number(e.target.value),
                            )
                        }
                    />
                </label>
                <ModalActions
                    onClose={onClose}
                    processing={form.processing}
                    submitLabel={t('common.save')}
                />
            </form>
        </Modal>
    );
}

function StockModal({
    product,
    query,
    onClose,
}: {
    product: ProductRow;
    query: Record<string, string | undefined>;
    onClose: () => void;
}) {
    const { t, errorMessage } = useI18n();
    const form = useForm({
        stock_mode: product.stock_mode || 'finite',
        stock_quantity: product.stock_quantity ?? 0,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            stock_mode: data.stock_mode,
            stock_quantity:
                data.stock_mode === 'unlimited' ? null : Number(data.stock_quantity) || 0,
            search: query.search,
            status: query.status,
            category_id: query.category_id,
            sort: query.sort,
        }));
        form.post(route('owner.products.stock', product.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Modal title={t('owner.products.modals.stockTitle')} onClose={onClose}>
            <form onSubmit={submit} className="space-y-3">
                <label className="block space-y-1">
                    <span className="text-sm font-medium">
                        {t('owner.products.fields.stockMode')}
                    </span>
                    <select
                        className="w-full rounded-xl border-public-border"
                        value={form.data.stock_mode}
                        onChange={(e) => form.setData('stock_mode', e.target.value)}
                    >
                        <option value="finite">{t('enums.finite')}</option>
                        <option value="unlimited">{t('enums.unlimited')}</option>
                        <option value="manual">{t('enums.manual')}</option>
                    </select>
                </label>
                <label className="block space-y-1">
                    <span className="text-sm font-medium">
                        {t('owner.products.fields.stock')}
                    </span>
                    <input
                        type="number"
                        min={0}
                        disabled={form.data.stock_mode === 'unlimited'}
                        className="w-full rounded-xl border-public-border disabled:opacity-50"
                        value={form.data.stock_quantity ?? 0}
                        onChange={(e) =>
                            form.setData('stock_quantity', Number(e.target.value) || 0)
                        }
                    />
                    {form.errors.stock_quantity && (
                        <span className="text-xs text-public-danger">
                            {errorMessage(form.errors.stock_quantity)}
                        </span>
                    )}
                </label>
                <ModalActions
                    onClose={onClose}
                    processing={form.processing}
                    submitLabel={t('common.save')}
                />
            </form>
        </Modal>
    );
}

function ConfirmModal({
    title,
    body,
    confirmLabel,
    onClose,
    onConfirm,
}: {
    title: string;
    body: string;
    confirmLabel: string;
    onClose: () => void;
    onConfirm: () => void;
}) {
    const { t } = useI18n();
    const [busy, setBusy] = useState(false);

    return (
        <Modal title={title} onClose={onClose}>
            <p className="text-sm text-public-muted">{body}</p>
            <div className="mt-4 flex justify-end gap-2">
                <button
                    type="button"
                    onClick={onClose}
                    className="rounded-public border border-public-border px-3 py-2 text-sm"
                >
                    {t('common.back')}
                </button>
                <button
                    type="button"
                    disabled={busy}
                    onClick={() => {
                        setBusy(true);
                        onConfirm();
                    }}
                    className="rounded-public bg-public-danger px-3 py-2 text-sm font-semibold text-white disabled:opacity-60"
                >
                    {confirmLabel}
                </button>
            </div>
        </Modal>
    );
}

function ModalActions({
    onClose,
    processing,
    submitLabel,
}: {
    onClose: () => void;
    processing: boolean;
    submitLabel: string;
}) {
    const { t } = useI18n();
    return (
        <div className="flex justify-end gap-2 pt-2">
            <button
                type="button"
                onClick={onClose}
                className="rounded-public border border-public-border px-3 py-2 text-sm"
            >
                {t('common.back')}
            </button>
            <button
                type="submit"
                disabled={processing}
                className="rounded-public bg-public-primary px-3 py-2 text-sm font-semibold text-public-primary-fg disabled:opacity-60"
            >
                {submitLabel}
            </button>
        </div>
    );
}

function Modal({
    title,
    onClose,
    children,
}: {
    title: string;
    onClose: () => void;
    children: React.ReactNode;
}) {
    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button
                type="button"
                className="absolute inset-0 bg-slate-900/40"
                aria-label="close"
                onClick={onClose}
            />
            <div className="relative z-10 w-full max-w-md rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public">
                <h3 className="mb-4 text-base font-bold text-public-fg">{title}</h3>
                {children}
            </div>
        </div>
    );
}
