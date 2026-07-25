import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import InputError from '@/Components/InputError';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

const inputClass =
    'mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

export default function CategoryForm(_props: PageProps<{ status?: string }>) {
    const { t } = useI18n();
    const form = useForm({
        name: '',
        slug: '',
        description: '',
        sort_order: 0,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('platform.features.categories.store'), {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.features.createCategoryTitle')}
                </h2>
            }
        >
            <Head title={t('platform.features.createCategoryTitle')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    <form
                        onSubmit={submit}
                        className="space-y-5 rounded-lg bg-white p-5 shadow sm:p-6"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.features.fields.categoryName')}
                            </label>
                            <input
                                className={inputClass}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={form.errors.name}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.features.fields.slug')}
                            </label>
                            <input
                                className={inputClass}
                                value={form.data.slug}
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                                dir="ltr"
                                placeholder={t(
                                    'platform.features.fields.slugHint',
                                )}
                            />
                            <InputError
                                message={form.errors.slug}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.features.fields.description')}
                            </label>
                            <textarea
                                className={inputClass}
                                rows={3}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                            <InputError
                                message={form.errors.description}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.features.fields.sortOrder')}
                            </label>
                            <input
                                type="number"
                                min={0}
                                className={inputClass}
                                value={form.data.sort_order}
                                onChange={(e) =>
                                    form.setData(
                                        'sort_order',
                                        Number(e.target.value || 0),
                                    )
                                }
                                dir="ltr"
                            />
                            <InputError
                                message={form.errors.sort_order}
                                className="mt-1"
                            />
                        </div>
                        <div className="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-4">
                            <Link
                                href={route('platform.features.index')}
                                className="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                {t('common.cancel')}
                            </Link>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60"
                            >
                                {form.processing
                                    ? t('platform.features.saving')
                                    : t('platform.features.createCategorySubmit')}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
