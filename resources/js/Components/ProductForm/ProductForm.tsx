import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import { ProductImagePlaceholder, ProductThumb } from '@/Components/ProductThumb';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import {
    calcProductDiscount,
    fromRial,
    PriceUnit,
    toRial,
} from '@/lib/productMoney';
import { slugifyProductName } from '@/lib/productSlug';
import { useForm } from '@inertiajs/react';
import {
    FormEventHandler,
    ReactNode,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';

type Category = { id: number; name: string };

export type ExistingProductImage = {
    id: number;
    url: string;
    is_primary: boolean;
    sort_order: number;
};

type GalleryItem =
    | {
          key: string;
          kind: 'existing';
          id: number;
          url: string;
      }
    | {
          key: string;
          kind: 'pending';
          file: File;
          previewUrl: string;
      };

type ProductFormValues = {
    name: string;
    slug: string;
    short_description: string;
    description: string;
    category_id: string | number;
    product_type: string;
    product_structure: string;
    base_price: number;
    compare_at_price: string | number;
    currency: string;
    sku: string;
    stock_mode: string;
    stock_quantity: number;
    sort_order: number;
    requires_shipping: boolean;
    images: File[];
    remove_image_ids: number[];
    image_order: string[];
    primary_image: string;
};

type TabId =
    | 'general'
    | 'images'
    | 'pricing'
    | 'inventory'
    | 'shipping'
    | 'settings';

const TAB_IDS: TabId[] = [
    'general',
    'images',
    'pricing',
    'inventory',
    'shipping',
    'settings',
];

function buildGalleryItems(images: ExistingProductImage[]): GalleryItem[] {
    return [...images]
        .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
        .map((image) => ({
            key: `existing:${image.id}`,
            kind: 'existing' as const,
            id: image.id,
            url: image.url,
        }));
}

function resolvePrimaryKey(
    items: GalleryItem[],
    images: ExistingProductImage[],
): string {
    const primary = images.find((image) => image.is_primary);
    if (primary) {
        return `existing:${primary.id}`;
    }

    return items[0]?.key ?? '';
}

function galleryPayload(items: GalleryItem[], removedIds: number[], primaryKey: string) {
    const pending = items.filter(
        (item): item is Extract<GalleryItem, { kind: 'pending' }> =>
            item.kind === 'pending',
    );

    const pendingKeyToIndex = new Map(
        pending.map((item, index) => [item.key, index]),
    );

    const image_order = items.map((item) => {
        if (item.kind === 'existing') {
            return `existing:${item.id}`;
        }

        return `new:${pendingKeyToIndex.get(item.key) ?? 0}`;
    });

    let primary_image = '';
    if (primaryKey.startsWith('existing:')) {
        primary_image = primaryKey;
    } else if (pendingKeyToIndex.has(primaryKey)) {
        primary_image = `new:${pendingKeyToIndex.get(primaryKey)}`;
    } else if (items[0]) {
        primary_image =
            items[0].kind === 'existing'
                ? `existing:${items[0].id}`
                : 'new:0';
    }

    return {
        images: pending.map((item) => item.file),
        remove_image_ids: removedIds,
        image_order,
        primary_image,
    };
}

function ProductLivePreview({
    name,
    basePriceDisplay,
    compareAtDisplay,
    priceUnit,
    stockMode,
    stockQuantity,
    previewUrl,
}: {
    name: string;
    basePriceDisplay: number;
    compareAtDisplay: number | '';
    priceUnit: PriceUnit;
    stockMode: string;
    stockQuantity: number;
    previewUrl: string | null;
}) {
    const { enumLabel, formatCurrency, t } = useI18n();

    const availability = useMemo(() => {
        if (stockMode === 'unlimited') {
            return t('products.previewInStock');
        }
        if (stockMode === 'manual') {
            return enumLabel(stockMode);
        }
        if (stockQuantity > 0) {
            return t('products.previewInStockCount', { count: stockQuantity });
        }

        return t('products.previewOutOfStock');
    }, [enumLabel, stockMode, stockQuantity, t]);

    const baseRial = toRial(basePriceDisplay, priceUnit);
    const compareRial =
        compareAtDisplay === ''
            ? null
            : toRial(Number(compareAtDisplay), priceUnit);
    const discount = calcProductDiscount(baseRial, compareRial);
    const displayCurrency = priceUnit === 'toman' ? 'TOMAN' : 'IRR';

    return (
        <div className="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
            <p className="mb-3 text-sm font-medium text-gray-700">
                {t('products.previewTitle')}
            </p>
            <div className="relative mb-3">
                {previewUrl ? (
                    <img
                        src={previewUrl}
                        alt={name || t('products.previewTitle')}
                        className="h-40 w-full rounded object-cover"
                    />
                ) : (
                    <ProductImagePlaceholder className="h-40 w-full rounded" />
                )}
                {discount && (
                    <span className="absolute start-2 top-2 z-10 rounded bg-indigo-600 px-2 py-0.5 text-xs font-semibold text-white shadow-sm">
                        {t('products.discountBadge', {
                            percent: discount.percent,
                        })}
                    </span>
                )}
            </div>
            <h3 className="text-lg font-semibold text-gray-900">
                {name.trim() || t('products.previewUntitled')}
            </h3>
            <p className="mt-1 text-base font-medium text-gray-800">
                {formatCurrency(basePriceDisplay, displayCurrency)}
            </p>
            {discount && compareRial !== null && (
                <ProductDiscountDetails
                    basePrice={baseRial}
                    compareAtPrice={compareRial}
                    currency="IRR"
                />
            )}
            <p className="mt-2 text-sm text-gray-600">{availability}</p>
        </div>
    );
}

export default function ProductForm({
    mode,
    submitUrl,
    submitMethod,
    categories,
    initial,
    existingImages = [],
    backLink,
    storePriceUnit = 'toman',
}: {
    mode: 'create' | 'edit';
    submitUrl: string;
    submitMethod: 'post' | 'put';
    categories: Category[];
    initial: Omit<
        ProductFormValues,
        'images' | 'remove_image_ids' | 'image_order' | 'primary_image'
    >;
    existingImages?: ExistingProductImage[];
    backLink?: ReactNode;
    storePriceUnit?: PriceUnit;
}) {
    const { errorMessage, t } = useI18n();
    const slugLockedRef = useRef(mode === 'edit');
    const [slugLocked, setSlugLocked] = useState(mode === 'edit');
    const pendingKeyCounter = useRef(0);
    const priceUnit: PriceUnit =
        storePriceUnit === 'rial' ? 'rial' : 'toman';
    const [activeTab, setActiveTab] = useState<TabId>('general');
    const [galleryItems, setGalleryItems] = useState<GalleryItem[]>(() =>
        buildGalleryItems(existingImages),
    );
    const [removedImageIds, setRemovedImageIds] = useState<number[]>([]);
    const [primaryKey, setPrimaryKey] = useState(() =>
        resolvePrimaryKey(buildGalleryItems(existingImages), existingImages),
    );
    const [structureConfirm, setStructureConfirm] = useState<
        'to-variable' | 'to-simple' | null
    >(null);
    const [pendingStructure, setPendingStructure] = useState<string | null>(
        null,
    );

    const initialDisplay = {
        ...initial,
        currency: 'IRR' as const,
        base_price:
            mode === 'edit'
                ? fromRial(Number(initial.base_price) || 0, priceUnit)
                : Number(initial.base_price) || 0,
        compare_at_price:
            initial.compare_at_price === '' ||
            initial.compare_at_price === null ||
            initial.compare_at_price === undefined
                ? ('' as const)
                : mode === 'edit'
                  ? fromRial(Number(initial.compare_at_price), priceUnit)
                  : Number(initial.compare_at_price),
    };

    const { data, setData, post, processing, errors, transform } = useForm<ProductFormValues>({
        ...initialDisplay,
        images: [],
        remove_image_ids: [],
        image_order: [],
        primary_image: '',
    });

    useEffect(() => {
        return () => {
            galleryItems.forEach((item) => {
                if (item.kind === 'pending') {
                    URL.revokeObjectURL(item.previewUrl);
                }
            });
        };
    }, [galleryItems]);

    const visibleTabs = TAB_IDS.filter(
        (tab) => tab !== 'shipping' || data.product_type === 'physical',
    );

    const previewUrl = useMemo(() => {
        const primary =
            galleryItems.find((item) => item.key === primaryKey) ??
            galleryItems[0] ??
            null;

        if (!primary) {
            return null;
        }

        return primary.kind === 'existing' ? primary.url : primary.previewUrl;
    }, [galleryItems, primaryKey]);

    const onNameChange = (value: string) => {
        setData((current) => ({
            ...current,
            name: value,
            slug: slugLockedRef.current
                ? current.slug
                : slugifyProductName(value),
        }));
    };

    const onSlugChange = (value: string) => {
        slugLockedRef.current = true;
        setSlugLocked(true);
        setData('slug', value);
    };

    const onFilesSelected = (files: FileList | null) => {
        if (!files || files.length === 0) {
            return;
        }

        const nextPending = Array.from(files);
        if (galleryItems.length + nextPending.length > 10) {
            return;
        }

        setGalleryItems((current) => {
            const additions: GalleryItem[] = nextPending.map((file) => ({
                key: `pending:${pendingKeyCounter.current++}`,
                kind: 'pending',
                file,
                previewUrl: URL.createObjectURL(file),
            }));

            const merged = [...current, ...additions];
            if (!primaryKey && merged.length > 0) {
                setPrimaryKey(merged[0].key);
            }

            return merged;
        });
    };

    const removeGalleryItem = (index: number) => {
        setGalleryItems((current) => {
            const target = current[index];
            if (!target) {
                return current;
            }

            if (target.kind === 'existing') {
                setRemovedImageIds((ids) => [...ids, target.id]);
            } else {
                URL.revokeObjectURL(target.previewUrl);
            }

            const next = current.filter((_, itemIndex) => itemIndex !== index);
            if (primaryKey === target.key) {
                setPrimaryKey(next[0]?.key ?? '');
            }

            return next;
        });
    };

    const moveGalleryItem = (index: number, direction: -1 | 1) => {
        const nextIndex = index + direction;
        setGalleryItems((current) => {
            if (nextIndex < 0 || nextIndex >= current.length) {
                return current;
            }

            const next = [...current];
            const [item] = next.splice(index, 1);
            next.splice(nextIndex, 0, item);

            return next;
        });
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        transform((formData) => {
            const gallery =
                galleryItems.length > 0 || removedImageIds.length > 0
                    ? galleryPayload(galleryItems, removedImageIds, primaryKey)
                    : {
                          images: [] as File[],
                          remove_image_ids: [] as number[],
                          image_order: [] as string[],
                          primary_image: '',
                      };

            const { images: _i, remove_image_ids: _r, image_order: _o, primary_image: _p, ...productFields } =
                formData;

            return {
                ...productFields,
                currency: 'IRR',
                base_price: toRial(Number(formData.base_price) || 0, priceUnit),
                compare_at_price:
                    formData.compare_at_price === ''
                        ? ''
                        : toRial(Number(formData.compare_at_price), priceUnit),
                images: gallery.images,
                remove_image_ids: gallery.remove_image_ids,
                image_order: gallery.image_order,
                primary_image: gallery.primary_image,
            };
        });

        if (submitMethod === 'post') {
            post(submitUrl, { forceFormData: true });
            return;
        }

        post(submitUrl, {
            forceFormData: true,
            method: 'put',
        });
    };

    const tabLabel = (tab: TabId) => t(`products.tabs.${tab}`);

    return (
        <>
        <form onSubmit={submit} className="space-y-6">
            {backLink}

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
                <div className="space-y-4 bg-white p-6 shadow sm:rounded-lg">
                    <div className="flex flex-wrap gap-2 border-b border-gray-100 pb-4">
                        {visibleTabs.map((tab) => (
                            <button
                                key={tab}
                                type="button"
                                onClick={() => setActiveTab(tab)}
                                className={`rounded-full px-3 py-1.5 text-sm ${
                                    activeTab === tab
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                                }`}
                            >
                                {tabLabel(tab)}
                            </button>
                        ))}
                    </div>

                    {activeTab === 'general' && (
                        <div className="space-y-4">
                            <div>
                                <InputLabel htmlFor="name" value={t('common.name')} />
                                <TextInput
                                    id="name"
                                    className="mt-1 block w-full"
                                    value={data.name}
                                    onChange={(e) => onNameChange(e.target.value)}
                                    required
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.name)}
                                />
                            </div>

                            <div>
                                <InputLabel
                                    htmlFor="short_description"
                                    value={t('store.shortDescription')}
                                />
                                <TextInput
                                    id="short_description"
                                    className="mt-1 block w-full"
                                    value={data.short_description}
                                    onChange={(e) =>
                                        setData('short_description', e.target.value)
                                    }
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.short_description)}
                                />
                            </div>

                            <div>
                                <InputLabel
                                    htmlFor="description"
                                    value={t('common.description')}
                                />
                                <textarea
                                    id="description"
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    rows={4}
                                    value={data.description}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.description)}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="product_type"
                                        value={t('products.productType')}
                                    />
                                    <select
                                        id="product_type"
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        value={data.product_type}
                                        onChange={(e) =>
                                            setData('product_type', e.target.value)
                                        }
                                    >
                                        <option value="physical">
                                            {t('enums.physical')}
                                        </option>
                                        <option value="digital">
                                            {t('enums.digital')}
                                        </option>
                                    </select>
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.product_type)}
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="product_structure"
                                        value={t('products.structure')}
                                    />
                                    <select
                                        id="product_structure"
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        value={data.product_structure}
                                        onChange={(e) => {
                                            const next = e.target.value;
                                            if (next === data.product_structure) {
                                                return;
                                            }
                                            if (
                                                data.product_structure ===
                                                    'simple' &&
                                                next === 'variable'
                                            ) {
                                                setPendingStructure(next);
                                                setStructureConfirm(
                                                    'to-variable',
                                                );
                                                return;
                                            }
                                            if (
                                                data.product_structure ===
                                                    'variable' &&
                                                next === 'simple'
                                            ) {
                                                setPendingStructure(next);
                                                setStructureConfirm(
                                                    'to-simple',
                                                );
                                                return;
                                            }
                                            setData('product_structure', next);
                                        }}
                                    >
                                        <option value="simple">
                                            {t('enums.simple')}
                                        </option>
                                        <option value="variable">
                                            {t('enums.variable')}
                                        </option>
                                    </select>
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.product_structure)}
                                    />
                                    {data.product_structure === 'variable' && (
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('products.variableStructureHint')}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <InputLabel htmlFor="category_id" value={t('common.category')} />
                                <select
                                    id="category_id"
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                    value={data.category_id}
                                    onChange={(e) =>
                                        setData(
                                            'category_id',
                                            e.target.value === ''
                                                ? ''
                                                : Number(e.target.value),
                                        )
                                    }
                                >
                                    <option value="">{t('common.none')}</option>
                                    {categories.map((category) => (
                                        <option key={category.id} value={category.id}>
                                            {category.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.category_id)}
                                />
                            </div>
                        </div>
                    )}

                    {activeTab === 'images' && (
                        <div className="space-y-4">
                            <div>
                                <InputLabel
                                    htmlFor="product_images"
                                    value={t('products.addImages')}
                                />
                                <input
                                    id="product_images"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    className="mt-1 block w-full text-sm"
                                    onChange={(e) => {
                                        onFilesSelected(e.target.files);
                                        e.target.value = '';
                                    }}
                                    disabled={galleryItems.length >= 10}
                                />
                                <p className="mt-1 text-xs text-gray-500">
                                    {t('products.imagesRules')}
                                </p>
                                <p className="text-xs text-gray-500">
                                    {t('products.selectedImages', {
                                        count: galleryItems.length,
                                    })}
                                </p>
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(
                                        errors.images ??
                                            (errors as Record<string, string>)['images.0'] ??
                                            errors.image_order ??
                                            errors.primary_image ??
                                            errors.remove_image_ids,
                                    )}
                                />
                            </div>

                            {galleryItems.length === 0 ? (
                                <p className="text-sm text-gray-500">
                                    {t('products.noImages')}
                                </p>
                            ) : (
                                <ul className="grid gap-4 sm:grid-cols-2">
                                    {galleryItems.map((item, index) => (
                                        <li
                                            key={item.key}
                                            className="space-y-2 rounded border border-gray-100 p-3"
                                        >
                                            <ProductThumb
                                                image={
                                                    item.kind === 'existing'
                                                        ? item.url
                                                        : item.previewUrl
                                                }
                                                alt={data.name || t('products.galleryThumb', { n: index + 1 })}
                                                className="h-36 w-full rounded object-cover"
                                            />
                                            <div className="flex flex-wrap items-center gap-2 text-xs">
                                                {primaryKey === item.key ? (
                                                    <span className="rounded bg-indigo-50 px-2 py-1 text-indigo-700">
                                                        {t('products.primary')}
                                                    </span>
                                                ) : (
                                                    <button
                                                        type="button"
                                                        className="text-indigo-600 hover:underline"
                                                        onClick={() =>
                                                            setPrimaryKey(item.key)
                                                        }
                                                    >
                                                        {t('products.setPrimary')}
                                                    </button>
                                                )}
                                                <button
                                                    type="button"
                                                    className="text-gray-600 hover:underline"
                                                    onClick={() => moveGalleryItem(index, -1)}
                                                    disabled={index === 0}
                                                >
                                                    {t('products.moveEarlier')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-gray-600 hover:underline"
                                                    onClick={() => moveGalleryItem(index, 1)}
                                                    disabled={
                                                        index === galleryItems.length - 1
                                                    }
                                                >
                                                    {t('products.moveLater')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-red-600 hover:underline"
                                                    onClick={() => removeGalleryItem(index)}
                                                >
                                                    {t('products.removeSelected')}
                                                </button>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    )}

                    {activeTab === 'pricing' && (
                        <div className="space-y-4">
                            <p className="text-xs text-gray-500">
                                {t('products.priceUnitFromStore', {
                                    unit:
                                        priceUnit === 'rial'
                                            ? t('products.rial')
                                            : t('products.toman'),
                                })}
                            </p>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="base_price"
                                        value={
                                            data.product_structure === 'variable'
                                                ? t('products.basePriceFrom')
                                                : t('products.basePrice')
                                        }
                                    />
                                    <TextInput
                                        id="base_price"
                                        type="number"
                                        className="mt-1 block w-full"
                                        value={data.base_price}
                                        onChange={(e) =>
                                            setData(
                                                'base_price',
                                                Number(e.target.value),
                                            )
                                        }
                                        required
                                    />
                                    {data.product_structure === 'variable' && (
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('products.basePriceFromHint')}
                                        </p>
                                    )}
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.base_price)}
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="compare_at_price"
                                        value={t('products.compareAt')}
                                    />
                                    <TextInput
                                        id="compare_at_price"
                                        type="number"
                                        className="mt-1 block w-full"
                                        value={data.compare_at_price}
                                        onChange={(e) =>
                                            setData(
                                                'compare_at_price',
                                                e.target.value === ''
                                                    ? ''
                                                    : Number(e.target.value),
                                            )
                                        }
                                    />
                                    <p className="mt-1 text-xs text-gray-500">
                                        {t('products.compareAtHint')}
                                    </p>
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(
                                            errors.compare_at_price,
                                        )}
                                    />
                                </div>
                            </div>
                            {calcProductDiscount(
                                toRial(Number(data.base_price) || 0, priceUnit),
                                data.compare_at_price === ''
                                    ? null
                                    : toRial(
                                          Number(data.compare_at_price),
                                          priceUnit,
                                      ),
                            ) && (
                                <ProductDiscountDetails
                                    basePrice={toRial(
                                        Number(data.base_price) || 0,
                                        priceUnit,
                                    )}
                                    compareAtPrice={toRial(
                                        Number(data.compare_at_price),
                                        priceUnit,
                                    )}
                                    currency="IRR"
                                />
                            )}
                        </div>
                    )}

                    {activeTab === 'inventory' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            {data.product_structure === 'variable' ? (
                                <div className="sm:col-span-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                                    {t('products.variableInventoryHint')}
                                </div>
                            ) : (
                                <>
                            <div className="sm:col-span-2">
                                <InputLabel htmlFor="sku" value={t('products.sku')} />
                                <TextInput
                                    id="sku"
                                    className="mt-1 block w-full"
                                    value={data.sku}
                                    onChange={(e) => setData('sku', e.target.value)}
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.sku)}
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="stock_mode"
                                    value={t('products.stockMode')}
                                />
                                <select
                                    id="stock_mode"
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                    value={data.stock_mode}
                                    onChange={(e) =>
                                        setData('stock_mode', e.target.value)
                                    }
                                >
                                    <option value="finite">{t('enums.finite')}</option>
                                    <option value="unlimited">{t('enums.unlimited')}</option>
                                    <option value="manual">{t('enums.manual')}</option>
                                </select>
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.stock_mode)}
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="stock_quantity"
                                    value={t('products.stockQty')}
                                />
                                <TextInput
                                    id="stock_quantity"
                                    type="number"
                                    className="mt-1 block w-full"
                                    value={data.stock_quantity}
                                    onChange={(e) =>
                                        setData(
                                            'stock_quantity',
                                            Number(e.target.value),
                                        )
                                    }
                                    disabled={data.stock_mode === 'unlimited'}
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.stock_quantity)}
                                />
                            </div>
                                </>
                            )}
                        </div>
                    )}

                    {activeTab === 'shipping' && data.product_type === 'physical' && (
                        <div>
                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={data.requires_shipping}
                                    onChange={(e) =>
                                        setData('requires_shipping', e.target.checked)
                                    }
                                    className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                />
                                {t('products.requiresShipping')}
                            </label>
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.requires_shipping)}
                            />
                        </div>
                    )}

                    {activeTab === 'settings' && (
                        <div className="space-y-4">
                            <div>
                                <InputLabel htmlFor="slug" value={t('common.slug')} />
                                <TextInput
                                    id="slug"
                                    className="mt-1 block w-full"
                                    value={data.slug}
                                    onChange={(e) => onSlugChange(e.target.value)}
                                />
                                <p className="mt-1 text-xs text-gray-500">
                                    {slugLocked
                                        ? t('products.slugManualHint')
                                        : t('products.slugAutoHint')}
                                </p>
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.slug)}
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="sort_order"
                                    value={t('products.sortOrder')}
                                />
                                <TextInput
                                    id="sort_order"
                                    type="number"
                                    className="mt-1 block w-full"
                                    value={data.sort_order}
                                    onChange={(e) =>
                                        setData('sort_order', Number(e.target.value))
                                    }
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.sort_order)}
                                />
                            </div>
                        </div>
                    )}

                    <PrimaryButton disabled={processing}>
                        {mode === 'create' ? t('common.create') : t('common.save')}
                    </PrimaryButton>
                </div>

                <div className="lg:sticky lg:top-6 lg:self-start">
                    <ProductLivePreview
                        name={data.name}
                        basePriceDisplay={Number(data.base_price) || 0}
                        compareAtDisplay={
                            data.compare_at_price === ''
                                ? ''
                                : Number(data.compare_at_price)
                        }
                        priceUnit={priceUnit}
                        stockMode={data.stock_mode}
                        stockQuantity={data.stock_quantity}
                        previewUrl={previewUrl}
                    />
                </div>
            </div>
        </form>

            {structureConfirm && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <button
                        type="button"
                        className="absolute inset-0 bg-slate-900/40"
                        aria-label="close"
                        onClick={() => {
                            setStructureConfirm(null);
                            setPendingStructure(null);
                        }}
                    />
                    <div className="relative z-10 w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-lg">
                        <h3 className="mb-2 text-base font-bold text-gray-900">
                            {structureConfirm === 'to-variable'
                                ? t('products.structureToVariableTitle')
                                : t('products.structureToSimpleTitle')}
                        </h3>
                        <p className="mb-4 text-sm text-gray-600 whitespace-pre-line">
                            {structureConfirm === 'to-variable'
                                ? t('products.structureToVariableBody')
                                : t('products.structureToSimpleBody')}
                        </p>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                className="rounded-md border border-gray-300 px-3 py-2 text-sm"
                                onClick={() => {
                                    setStructureConfirm(null);
                                    setPendingStructure(null);
                                }}
                            >
                                {t('common.cancel')}
                            </button>
                            <button
                                type="button"
                                className="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white"
                                onClick={() => {
                                    if (pendingStructure) {
                                        setData(
                                            'product_structure',
                                            pendingStructure,
                                        );
                                        if (pendingStructure === 'variable') {
                                            setData('sku', '');
                                        }
                                    }
                                    setStructureConfirm(null);
                                    setPendingStructure(null);
                                }}
                            >
                                {t('common.continue')}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
