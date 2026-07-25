import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';

type CategoryRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    sort_order: number;
    product_count: number;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    categories: CategoryRow[];
    canManage: boolean;
    status?: string | null;
};

export default function OwnerCategoriesIndex({
    store,
    owner,
    categories,
    canManage,
    status,
}: Props) {
    const { t, errorMessage } = useI18n();
    const [flash, setFlash] = useState<string | null>(null);
    const [editing, setEditing] = useState<CategoryRow | null>(null);
    const [deleting, setDeleting] = useState<CategoryRow | null>(null);

    const createForm = useForm({
        name: '',
        sort_order: 0,
    });

    const editForm = useForm({
        name: '',
        sort_order: 0,
    });

    useEffect(() => {
        if (!status) {
            return;
        }
        const map: Record<string, string> = {
            category_created: t('owner.categories.flash.created'),
            category_updated: t('owner.categories.flash.updated'),
            category_deleted: t('owner.categories.flash.deleted'),
        };
        setFlash(map[status] ?? null);
    }, [status, t]);

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post(route('owner.categories.store'), {
            preserveScroll: true,
            onSuccess: () => createForm.reset('name'),
        });
    };

    const openEdit = (category: CategoryRow) => {
        setEditing(category);
        editForm.setData({
            name: category.name,
            sort_order: category.sort_order,
        });
        editForm.clearErrors();
    };

    const submitEdit = (event: FormEvent) => {
        event.preventDefault();
        if (!editing) {
            return;
        }
        editForm.post(route('owner.categories.update', editing.id), {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.categories.title')} />

            <div className="space-y-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                            {t('owner.categories.title')}
                        </h1>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.categories.subtitle')}
                        </p>
                    </div>
                    <Link
                        href={route('owner.products.index')}
                        className="rounded-public border border-public-border bg-public-elevated px-3 py-2 text-sm font-medium text-public-fg hover:bg-public-overlay"
                    >
                        {t('owner.nav.products')}
                    </Link>
                </div>

                {flash && (
                    <div className="rounded-xl border border-public-success/20 bg-public-success-soft px-4 py-3 text-sm text-public-success">
                        {flash}
                    </div>
                )}

                {canManage && (
                    <form
                        onSubmit={submitCreate}
                        className="grid gap-3 rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:grid-cols-[1fr_140px_auto]"
                    >
                        <label className="block space-y-1">
                            <span className="text-xs font-medium text-public-muted">
                                {t('owner.categories.name')}
                            </span>
                            <input
                                className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                                value={createForm.data.name}
                                onChange={(e) =>
                                    createForm.setData('name', e.target.value)
                                }
                                required
                            />
                            {createForm.errors.name && (
                                <span className="text-xs text-public-danger">
                                    {errorMessage(createForm.errors.name)}
                                </span>
                            )}
                        </label>
                        <label className="block space-y-1">
                            <span className="text-xs font-medium text-public-muted">
                                {t('owner.categories.sortOrder')}
                            </span>
                            <input
                                type="number"
                                min={0}
                                className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                                value={createForm.data.sort_order}
                                onChange={(e) =>
                                    createForm.setData(
                                        'sort_order',
                                        Number(e.target.value) || 0,
                                    )
                                }
                            />
                        </label>
                        <div className="flex items-end">
                            <button
                                type="submit"
                                disabled={createForm.processing}
                                className="w-full rounded-public bg-public-primary px-4 py-2 text-sm font-semibold text-public-primary-fg disabled:opacity-60 sm:w-auto"
                            >
                                {t('owner.categories.createSubmit')}
                            </button>
                        </div>
                    </form>
                )}

                {categories.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-public-border bg-public-elevated px-6 py-12 text-center shadow-public-sm">
                        <p className="text-base font-semibold text-public-fg">
                            {t('owner.categories.emptyTitle')}
                        </p>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.categories.emptyHint')}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm lg:block">
                            <table className="min-w-full text-sm">
                                <thead className="bg-public-overlay/60 text-public-muted">
                                    <tr>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.categories.name')}
                                        </th>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.categories.sortOrder')}
                                        </th>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.categories.productCount')}
                                        </th>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-public-border">
                                    {categories.map((category) => (
                                        <tr key={category.id}>
                                            <td className="px-4 py-3 font-medium text-public-fg">
                                                {category.name}
                                            </td>
                                            <td className="px-4 py-3 text-public-muted">
                                                {category.sort_order}
                                            </td>
                                            <td className="px-4 py-3 text-public-muted">
                                                {category.product_count}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap gap-1.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(category)}
                                                        className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium"
                                                    >
                                                        {t('common.edit')}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleting(category)}
                                                        className="rounded-lg border border-public-danger/30 px-2.5 py-1.5 text-xs font-medium text-public-danger"
                                                    >
                                                        {t('common.delete')}
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="space-y-3 lg:hidden">
                            {categories.map((category) => (
                                <article
                                    key={category.id}
                                    className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm"
                                >
                                    <h2 className="font-semibold text-public-fg">
                                        {category.name}
                                    </h2>
                                    <p className="mt-1 text-xs text-public-muted">
                                        {t('owner.categories.sortOrder')}:{' '}
                                        {category.sort_order} ·{' '}
                                        {t('owner.categories.productCount')}:{' '}
                                        {category.product_count}
                                    </p>
                                    <div className="mt-3 flex gap-2">
                                        <button
                                            type="button"
                                            onClick={() => openEdit(category)}
                                            className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs"
                                        >
                                            {t('common.edit')}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setDeleting(category)}
                                            className="rounded-lg border border-public-danger/30 px-2.5 py-1.5 text-xs text-public-danger"
                                        >
                                            {t('common.delete')}
                                        </button>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </>
                )}
            </div>

            {editing && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <button
                        type="button"
                        className="absolute inset-0 bg-slate-900/40"
                        aria-label="close"
                        onClick={() => setEditing(null)}
                    />
                    <div className="relative z-10 w-full max-w-md rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public">
                        <h3 className="mb-4 text-base font-bold text-public-fg">
                            {t('common.edit')}
                        </h3>
                        <form onSubmit={submitEdit} className="space-y-3">
                            <label className="block space-y-1">
                                <span className="text-sm font-medium">
                                    {t('owner.categories.name')}
                                </span>
                                <input
                                    className="w-full rounded-xl border-public-border"
                                    value={editForm.data.name}
                                    onChange={(e) =>
                                        editForm.setData('name', e.target.value)
                                    }
                                    required
                                />
                                {editForm.errors.name && (
                                    <span className="text-xs text-public-danger">
                                        {errorMessage(editForm.errors.name)}
                                    </span>
                                )}
                            </label>
                            <label className="block space-y-1">
                                <span className="text-sm font-medium">
                                    {t('owner.categories.sortOrder')}
                                </span>
                                <input
                                    type="number"
                                    min={0}
                                    className="w-full rounded-xl border-public-border"
                                    value={editForm.data.sort_order}
                                    onChange={(e) =>
                                        editForm.setData(
                                            'sort_order',
                                            Number(e.target.value) || 0,
                                        )
                                    }
                                />
                            </label>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setEditing(null)}
                                    className="rounded-public border border-public-border px-3 py-2 text-sm"
                                >
                                    {t('common.back')}
                                </button>
                                <button
                                    type="submit"
                                    disabled={editForm.processing}
                                    className="rounded-public bg-public-primary px-3 py-2 text-sm font-semibold text-public-primary-fg disabled:opacity-60"
                                >
                                    {t('owner.categories.saveChanges')}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {deleting && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <button
                        type="button"
                        className="absolute inset-0 bg-slate-900/40"
                        aria-label="close"
                        onClick={() => setDeleting(null)}
                    />
                    <div className="relative z-10 w-full max-w-md rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public">
                        <h3 className="mb-2 text-base font-bold text-public-fg">
                            {t('owner.categories.deleteConfirmTitle')}
                        </h3>
                        <p className="text-sm text-public-muted">
                            {t('owner.categories.deleteConfirmBody', {
                                name: deleting.name,
                            })}
                        </p>
                        {deleting.product_count > 0 && (
                            <p className="mt-2 text-xs text-public-danger">
                                {errorMessage(
                                    'Cannot delete a category that still has products. Move or uncategorize products first.',
                                )}
                            </p>
                        )}
                        <div className="mt-4 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setDeleting(null)}
                                className="rounded-public border border-public-border px-3 py-2 text-sm"
                            >
                                {t('common.back')}
                            </button>
                            <button
                                type="button"
                                disabled={deleting.product_count > 0}
                                onClick={() => {
                                    router.delete(
                                        route('owner.categories.destroy', deleting.id),
                                        {
                                            preserveScroll: true,
                                            onFinish: () => setDeleting(null),
                                        },
                                    );
                                }}
                                className="rounded-public bg-public-danger px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
                            >
                                {t('common.delete')}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </OwnerLayout>
    );
}
