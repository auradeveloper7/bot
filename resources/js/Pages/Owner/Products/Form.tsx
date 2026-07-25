import OwnerLayout from '@/Layouts/OwnerLayout';
import OwnerVariantManager, {
    VariantConfiguration,
} from '@/Components/Owner/OwnerVariantManager';
import ProductForm, {
    ExistingProductImage,
} from '@/Components/ProductForm/ProductForm';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type Category = { id: number; name: string };

type ProductPayload = {
    id: number;
    name: string;
    slug: string;
    short_description?: string | null;
    description?: string | null;
    category_id?: number | null;
    base_price: number;
    compare_at_price?: number | null;
    sku?: string | null;
    stock_mode: string;
    stock_quantity?: number | null;
    product_type?: string;
    product_structure?: string;
    currency?: string;
    sort_order?: number;
    requires_shipping?: boolean;
    status?: string;
    images?: ExistingProductImage[];
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    mode: 'create' | 'edit';
    product: ProductPayload | null;
    categories: Category[];
    currency: string;
    priceDisplayUnit: 'rial' | 'toman';
    canEdit: boolean;
    variantConfiguration?: VariantConfiguration | null;
    status?: string | null;
};

export default function OwnerProductFormPage({
    store,
    owner,
    mode,
    product,
    categories,
    priceDisplayUnit,
    canEdit,
    variantConfiguration = null,
    status,
}: Props) {
    const { t, enumLabel } = useI18n();
    const isEdit = mode === 'edit' && product !== null;
    const isVariable =
        (product?.product_structure ?? 'simple') === 'variable';
    const activeVariantCount =
        variantConfiguration?.variants.filter((item) => item.status === 'active')
            .length ?? 0;
    const [flash, setFlash] = useState<string | null>(null);

    useEffect(() => {
        if (!status) {
            setFlash(null);
            return;
        }
        const map: Record<string, string> = {
            product_created: t('owner.products.flash.created'),
            product_updated: t('owner.products.flash.updated'),
            product_option_created: t(
                'owner.products.variants.flash.optionCreated',
            ),
            product_option_updated: t(
                'owner.products.variants.flash.optionUpdated',
            ),
            product_option_deleted: t(
                'owner.products.variants.flash.optionDeleted',
            ),
            product_option_value_created: t(
                'owner.products.variants.flash.valueCreated',
            ),
            product_option_value_updated: t(
                'owner.products.variants.flash.valueUpdated',
            ),
            product_option_value_deleted: t(
                'owner.products.variants.flash.valueDeleted',
            ),
            product_variant_created: t(
                'owner.products.variants.flash.variantCreated',
            ),
            product_variant_updated: t(
                'owner.products.variants.flash.variantUpdated',
            ),
            product_variant_deleted: t(
                'owner.products.variants.flash.variantDeleted',
            ),
            product_variant_options_synced: t(
                'owner.products.variants.flash.variantUpdated',
            ),
        };
        setFlash(map[status] ?? null);
    }, [status, t]);

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head
                title={
                    isEdit
                        ? t('owner.products.editTitle')
                        : t('owner.products.createTitle')
                }
            />

            <div className="mx-auto max-w-6xl space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                            {isEdit
                                ? t('owner.products.editTitle')
                                : t('owner.products.createTitle')}
                        </h1>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.products.formHint')}
                        </p>
                        {isEdit && product?.status && (
                            <p className="mt-2 text-xs text-public-muted">
                                {t('owner.products.columns.status')}:{' '}
                                <span className="font-semibold text-public-fg">
                                    {enumLabel(product.status)}
                                </span>
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('owner.categories.index')}
                            className="rounded-public border border-public-border bg-public-elevated px-3 py-2 text-sm font-medium text-public-fg hover:bg-public-overlay"
                        >
                            {t('owner.categories.title')}
                        </Link>
                        <Link
                            href={route('owner.products.index')}
                            className="rounded-public border border-public-border bg-public-elevated px-3 py-2 text-sm font-medium text-public-fg hover:bg-public-overlay"
                        >
                            {t('common.back')}
                        </Link>
                    </div>
                </div>

                {flash && (
                    <div className="rounded-xl border border-public-border bg-public-soft px-4 py-3 text-sm text-public-soft-fg">
                        {flash}
                    </div>
                )}

                {isEdit && isVariable && activeVariantCount < 1 && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
                        {t('owner.products.variants.publishWarning')}
                    </div>
                )}

                {!canEdit && isEdit ? (
                    <div className="rounded-2xl border border-public-border bg-public-elevated px-5 py-6 text-sm text-public-muted shadow-public-sm">
                        {t('owner.products.archivedLocked')}
                    </div>
                ) : (
                    <>
                        <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-6">
                            <ProductForm
                                mode={isEdit ? 'edit' : 'create'}
                                submitUrl={
                                    isEdit && product
                                        ? route(
                                              'owner.products.update',
                                              product.id,
                                          )
                                        : route('owner.products.store')
                                }
                                submitMethod="post"
                                categories={categories}
                                storePriceUnit={priceDisplayUnit}
                                existingImages={product?.images ?? []}
                                initial={{
                                    name: product?.name ?? '',
                                    slug: product?.slug ?? '',
                                    short_description:
                                        product?.short_description ?? '',
                                    description: product?.description ?? '',
                                    category_id: product?.category_id ?? '',
                                    product_type:
                                        product?.product_type ?? 'physical',
                                    product_structure:
                                        product?.product_structure ?? 'simple',
                                    base_price: product?.base_price ?? 0,
                                    compare_at_price:
                                        product?.compare_at_price ?? '',
                                    currency: product?.currency ?? 'IRR',
                                    sku: product?.sku ?? '',
                                    stock_mode:
                                        product?.stock_mode ?? 'finite',
                                    stock_quantity:
                                        product?.stock_quantity ?? 0,
                                    sort_order: product?.sort_order ?? 0,
                                    requires_shipping:
                                        product?.requires_shipping ?? true,
                                }}
                            />
                        </div>

                        {isEdit &&
                            isVariable &&
                            product &&
                            variantConfiguration && (
                                <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-6">
                                    <OwnerVariantManager
                                        productId={product.id}
                                        configuration={variantConfiguration}
                                        priceDisplayUnit={priceDisplayUnit}
                                        canEdit={canEdit}
                                    />
                                </div>
                            )}
                    </>
                )}
            </div>
        </OwnerLayout>
    );
}
