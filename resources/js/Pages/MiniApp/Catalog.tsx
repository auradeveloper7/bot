import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppProductCard from '@/Components/MiniApp/MiniAppProductCard';
import { useI18n } from '@/i18n';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Product = {
    slug: string;
    name: string;
    base_price: number;
    compare_at_price?: number | null;
    currency: string;
    short_description: string | null;
    product_type: string;
    primary_image_url?: string | null;
    in_stock?: boolean;
    category?: { id?: number; name: string; slug: string } | null;
};

type Category = {
    id: number;
    name: string;
    slug: string;
};

type Filters = {
    q: string;
    category: string | null;
    sort: string;
};

type Pagination = {
    page: number;
    per_page: number;
    total: number;
    last_page: number;
    has_more: boolean;
};

const SORT_OPTIONS = [
    { value: 'default', labelKey: 'miniapp.sortDefault' },
    { value: 'newest', labelKey: 'miniapp.sortNewest' },
    { value: 'name', labelKey: 'miniapp.sortName' },
    { value: 'price_asc', labelKey: 'miniapp.sortPriceAsc' },
    { value: 'price_desc', labelKey: 'miniapp.sortPriceDesc' },
] as const;

function catalogHref(
    storeSlug: string,
    filters: Filters,
    overrides: Partial<Filters & { page?: number }> = {},
): string {
    const q = overrides.q !== undefined ? overrides.q : filters.q;
    const category =
        overrides.category !== undefined ? overrides.category : filters.category;
    const sort = overrides.sort !== undefined ? overrides.sort : filters.sort;
    const page = overrides.page;

    const params: Record<string, string> = {};
    if (q) params.q = q;
    if (category) params.category = category;
    if (sort && sort !== 'default') params.sort = sort;
    if (page && page > 1) params.page = String(page);

    const base = route('miniapp.catalog', storeSlug);
    const qs = new URLSearchParams(params).toString();

    return qs ? `${base}?${qs}` : base;
}

export default function Catalog({
    store,
    appearance,
    products,
    categories,
    filters,
    pagination,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    products: Product[];
    categories: Category[];
    filters: Filters;
    pagination: Pagination;
}) {
    const { t } = useI18n();
    const [query, setQuery] = useState(filters.q ?? '');
    const accent = appearance.theme.primary_color;

    const submitSearch = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            catalogHref(store.slug, filters, { q: query.trim(), page: 1 }),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.products')} · ${store.name}`} />
            <MiniAppPageTitle
                title={t('miniapp.products')}
                subtitle={
                    pagination.total > 0 ? String(pagination.total) : undefined
                }
            />

            <form onSubmit={submitSearch} className="mb-3">
                <div className="flex gap-2">
                    <input
                        className="public-input flex-1"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder={t('miniapp.searchPlaceholder')}
                        aria-label={t('miniapp.searchPlaceholder')}
                    />
                    <button
                        type="submit"
                        className="rounded-xl px-3.5 text-sm font-bold text-white"
                        style={{ backgroundColor: accent }}
                    >
                        {t('miniapp.search')}
                    </button>
                </div>
            </form>

            <div className="mb-3 -mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <Link
                    href={catalogHref(store.slug, filters, {
                        category: null,
                        page: 1,
                    })}
                    className={`shrink-0 rounded-full border px-3 py-1.5 text-[12px] font-semibold transition ${
                        !filters.category
                            ? 'border-transparent text-white'
                            : 'border-public-border bg-public-elevated text-public-fg'
                    }`}
                    style={
                        !filters.category
                            ? { backgroundColor: accent }
                            : undefined
                    }
                    preserveState
                >
                    {t('miniapp.allCategories')}
                </Link>
                {categories.map((cat) => {
                    const active = filters.category === cat.slug;
                    return (
                        <Link
                            key={cat.slug}
                            href={catalogHref(store.slug, filters, {
                                category: cat.slug,
                                page: 1,
                            })}
                            className={`shrink-0 rounded-full border px-3 py-1.5 text-[12px] font-semibold transition ${
                                active
                                    ? 'border-transparent text-white'
                                    : 'border-public-border bg-public-elevated text-public-fg'
                            }`}
                            style={active ? { backgroundColor: accent } : undefined}
                            preserveState
                        >
                            {cat.name}
                        </Link>
                    );
                })}
            </div>

            <div className="mb-4">
                <label className="public-label" htmlFor="catalog-sort">
                    {t('miniapp.sort')}
                </label>
                <select
                    id="catalog-sort"
                    className="public-input mt-1"
                    value={filters.sort || 'default'}
                    onChange={(e) =>
                        router.get(
                            catalogHref(store.slug, filters, {
                                sort: e.target.value,
                                page: 1,
                            }),
                            {},
                            { preserveState: true, replace: true },
                        )
                    }
                >
                    {SORT_OPTIONS.map((opt) => (
                        <option key={opt.value} value={opt.value}>
                            {t(opt.labelKey)}
                        </option>
                    ))}
                </select>
            </div>

            {products.length === 0 ? (
                <MiniAppEmptyState
                    title={t('miniapp.noPublishedProducts')}
                    actionLabel={t('miniapp.browseAllProducts')}
                    actionHref={route('miniapp.home', store.slug)}
                />
            ) : (
                <>
                    <div className="grid grid-cols-2 gap-2.5">
                        {products.map((p) => (
                            <MiniAppProductCard
                                key={p.slug}
                                product={p}
                                storeSlug={store.slug}
                                appearance={appearance}
                                showType
                                showAvailability={p.in_stock !== undefined}
                            />
                        ))}
                    </div>

                    {(pagination.page > 1 || pagination.has_more) && (
                        <div className="mt-4 flex gap-2">
                            {pagination.page > 1 && (
                                <Link
                                    href={catalogHref(store.slug, filters, {
                                        page: pagination.page - 1,
                                    })}
                                    className="flex min-h-11 flex-1 items-center justify-center rounded-xl border border-public-border bg-public-elevated text-sm font-semibold text-public-fg"
                                    preserveState
                                >
                                    {t('miniapp.prevPage')}
                                </Link>
                            )}
                            {pagination.has_more && (
                                <Link
                                    href={catalogHref(store.slug, filters, {
                                        page: pagination.page + 1,
                                    })}
                                    className="flex min-h-11 flex-1 items-center justify-center rounded-xl border border-public-border bg-public-elevated text-sm font-semibold text-public-fg"
                                    preserveState
                                >
                                    {t('miniapp.nextPage')}
                                </Link>
                            )}
                        </div>
                    )}
                </>
            )}
        </MiniAppStorefrontLayout>
    );
}
