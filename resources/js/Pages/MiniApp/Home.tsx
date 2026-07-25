import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppProductCard from '@/Components/MiniApp/MiniAppProductCard';
import MiniAppSection from '@/Components/MiniApp/MiniAppSection';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import {
    IconChevronRight,
    IconSearch,
    IconShop,
} from '@/Components/MiniApp/MiniAppIcons';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

type Product = {
    slug: string;
    name: string;
    base_price: number;
    compare_at_price?: number | null;
    currency: string;
    short_description: string | null;
    primary_image_url?: string | null;
    product_type?: string;
    category?: { id?: number; name: string; slug: string } | null;
};

type Category = {
    id: number;
    name: string;
    slug: string;
};

type Account = {
    name: string;
    mobile: string | null;
    photo_url: string | null;
};

function catalogWithCategory(storeSlug: string, categorySlug?: string | null): string {
    const base = route('miniapp.catalog', storeSlug);
    if (!categorySlug) {
        return base;
    }

    return `${base}?category=${encodeURIComponent(categorySlug)}`;
}

export default function Home({
    store,
    appearance,
    featured,
    categories,
    account,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    featured: Product[];
    categories: Category[];
    account: Account;
}) {
    const { t } = useI18n();
    const hasFeatured = featured.length > 0;
    const accent = appearance.theme.primary_color;

    const chips = [
        {
            key: 'all',
            label: t('miniapp.allCategories'),
            href: catalogWithCategory(store.slug),
        },
        ...categories.map((cat) => ({
            key: cat.slug,
            label: cat.name,
            href: catalogWithCategory(store.slug, cat.slug),
        })),
    ];

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={store.name} />

            <section className="mb-4">
                <div
                    className="relative overflow-hidden rounded-2xl px-4 py-4 text-white shadow-[0_12px_28px_-18px_rgba(15,23,42,0.45)]"
                    style={{
                        background: `linear-gradient(135deg, ${accent} 0%, ${accent}cc 55%, ${appearance.theme.secondary_color || accent} 100%)`,
                    }}
                >
                    <div className="relative z-10 max-w-[85%]">
                        <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/80">
                            {t('app.shell.miniappTitle')}
                        </p>
                        <h1 className="mt-1 text-[1.35rem] font-bold leading-tight tracking-tight">
                            {store.name}
                        </h1>
                        <p className="mt-1.5 line-clamp-2 text-[13px] leading-relaxed text-white/90">
                            {store.description ??
                                t('miniapp.welcomeToStore', { store: store.name })}
                        </p>
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="mt-3 inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-white px-3.5 text-[13px] font-bold text-slate-900 shadow-sm transition active:scale-[0.98]"
                        >
                            {t('miniapp.startShopping')}
                            <IconChevronRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>
                    <div
                        className="pointer-events-none absolute -end-6 -top-8 h-32 w-32 rounded-full bg-white/15"
                        aria-hidden
                    />
                    <div
                        className="pointer-events-none absolute -bottom-10 end-8 h-28 w-28 rounded-full bg-white/10"
                        aria-hidden
                    />
                </div>
            </section>

            <MiniAppSurface className="mb-4 flex items-center gap-3 !p-3">
                {account.photo_url ? (
                    <img
                        src={account.photo_url}
                        alt=""
                        className="h-11 w-11 rounded-full object-cover ring-1 ring-public-border"
                    />
                ) : (
                    <div
                        className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white"
                        style={{ backgroundColor: accent }}
                        aria-hidden
                    >
                        {(account.name || store.name).slice(0, 1)}
                    </div>
                )}
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-bold text-public-fg">
                        {account.name}
                    </p>
                    {account.mobile && (
                        <p className="mt-0.5 text-xs tabular-nums text-public-muted" dir="ltr">
                            {account.mobile}
                        </p>
                    )}
                </div>
                <div className="flex shrink-0 flex-col items-end gap-1">
                    <Link
                        href={route('miniapp.settings.show', store.slug)}
                        className="text-[12px] font-semibold"
                        style={{ color: accent }}
                    >
                        {t('miniapp.settings')}
                    </Link>
                    <Link
                        href={route('miniapp.orders.index', store.slug)}
                        className="text-[12px] font-semibold"
                        style={{ color: accent }}
                    >
                        {t('miniapp.myOrders')}
                    </Link>
                </div>
            </MiniAppSurface>

            <section className="mb-4">
                <Link
                    href={route('miniapp.catalog', store.slug)}
                    className="flex min-h-11 items-center gap-3 rounded-2xl border border-public-border bg-public-elevated px-3.5 text-sm text-public-muted shadow-public-sm transition hover:border-public-border-strong hover:text-public-fg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                >
                    <IconSearch className="h-4 w-4 shrink-0" />
                    <span className="flex-1 font-medium">{t('miniapp.searchPlaceholder')}</span>
                    <IconChevronRight className="h-4 w-4 shrink-0 opacity-50" />
                </Link>
            </section>

            {chips.length > 0 && (
                <MiniAppSection title={t('common.category')} className="mb-4">
                    <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        {chips.map((cat) => (
                            <Link
                                key={cat.key}
                                href={cat.href}
                                className="flex min-w-[4.75rem] shrink-0 flex-col items-center gap-2 rounded-2xl border border-public-border bg-public-elevated px-3 py-3 text-center shadow-public-sm transition hover:border-public-border-strong active:scale-[0.98]"
                            >
                                <span
                                    className="flex h-10 w-10 items-center justify-center rounded-xl text-white"
                                    style={{ backgroundColor: accent }}
                                >
                                    <IconShop className="h-4 w-4" />
                                </span>
                                <span className="max-w-[4.5rem] truncate text-[11px] font-semibold text-public-fg">
                                    {cat.label}
                                </span>
                            </Link>
                        ))}
                    </div>
                </MiniAppSection>
            )}

            {hasFeatured && (
                <MiniAppSection
                    title={t('miniapp.featured')}
                    className="mb-3"
                    action={
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="text-[12px] font-semibold"
                            style={{ color: accent }}
                        >
                            {t('miniapp.openProducts')}
                        </Link>
                    }
                >
                    <div className="grid grid-cols-2 gap-2.5">
                        {featured.map((p) => (
                            <MiniAppProductCard
                                key={p.slug}
                                product={p}
                                storeSlug={store.slug}
                                appearance={appearance}
                            />
                        ))}
                    </div>
                </MiniAppSection>
            )}

            {!hasFeatured && (
                <MiniAppEmptyState
                    title={t('miniapp.noFeatured')}
                    actionLabel={t('miniapp.openProducts')}
                    actionHref={route('miniapp.catalog', store.slug)}
                />
            )}
        </MiniAppStorefrontLayout>
    );
}
