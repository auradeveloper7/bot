import EmptyState from '@/Components/App/EmptyState';
import PageHeader from '@/Components/App/PageHeader';
import StatusBadge from '@/Components/App/StatusBadge';
import { ProductThumb } from '@/Components/ProductThumb';
import PublicButton from '@/Components/Public/PublicButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type ProductItem = {
    id: number;
    name: string;
    slug: string;
    status: string;
    product_type: string;
    base_price: number;
    compare_at_price?: number | null;
    currency: string;
    primary_image_url?: string | null;
};

function statusTone(status: string): 'neutral' | 'success' | 'warning' | 'danger' {
    switch (status) {
        case 'published':
            return 'success';
        case 'draft':
            return 'warning';
        case 'hidden':
        case 'archived':
            return 'neutral';
        default:
            return 'neutral';
    }
}

export default function Index({
    products,
    canCreate,
}: PageProps<{
    products: ProductItem[];
    canCreate: boolean;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();

    return (
        <AuthenticatedLayout
            header={
                <PageHeader
                    title={t('products.title')}
                    actions={
                        canCreate ? (
                            <PublicButton
                                href={route('store.products.create')}
                                className="min-h-10"
                            >
                                {t('common.createProduct')}
                            </PublicButton>
                        ) : undefined
                    }
                />
            }
        >
            <Head title={t('products.title')} />

            {products.length === 0 ? (
                <EmptyState
                    compact
                    title={t('products.noProducts')}
                    description={t('products.createFirstProduct')}
                    action={
                        canCreate ? (
                            <PublicButton
                                href={route('store.products.create')}
                                className="min-h-10"
                            >
                                {t('common.createProduct')}
                            </PublicButton>
                        ) : undefined
                    }
                />
            ) : (
                <div className="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                    {products.map((product) => (
                        <article
                            key={product.id}
                            className="flex items-center gap-3 rounded-public border border-public-border bg-public-elevated px-3 py-2.5"
                        >
                            <Link
                                href={route('store.products.show', product.id)}
                                className="shrink-0"
                            >
                                <ProductThumb
                                    image={product.primary_image_url}
                                    alt={product.name}
                                    className="h-12 w-12 rounded-lg object-cover"
                                />
                            </Link>

                            <div className="min-w-0 flex-1">
                                <div className="flex items-center gap-2">
                                    <Link
                                        href={route(
                                            'store.products.show',
                                            product.id,
                                        )}
                                        className="truncate text-sm font-medium text-public-fg hover:text-public-primary"
                                    >
                                        {product.name}
                                    </Link>
                                    <StatusBadge tone={statusTone(product.status)}>
                                        {enumLabel(product.status)}
                                    </StatusBadge>
                                </div>
                                <p className="mt-0.5 truncate text-xs text-public-muted">
                                    {enumLabel(product.product_type)}
                                    <span className="mx-1.5 text-public-border">
                                        ·
                                    </span>
                                    <span className="font-medium text-public-fg">
                                        {formatCurrency(
                                            product.base_price,
                                            product.currency,
                                        )}
                                    </span>
                                </p>
                            </div>

                            <div className="flex shrink-0 gap-1">
                                <PublicButton
                                    href={route(
                                        'store.products.edit',
                                        product.id,
                                    )}
                                    variant="ghost"
                                    className="min-h-9 px-2.5 py-1.5 text-xs"
                                >
                                    {t('common.edit')}
                                </PublicButton>
                                <PublicButton
                                    href={route(
                                        'store.products.show',
                                        product.id,
                                    )}
                                    variant="secondary"
                                    className="min-h-9 px-2.5 py-1.5 text-xs"
                                >
                                    {t('common.details')}
                                </PublicButton>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </AuthenticatedLayout>
    );
}
