import PageHeader from '@/Components/App/PageHeader';
import SettingsList, { SettingsGroup } from '@/Components/App/SettingsList';
import ThemeSwitcher from '@/Components/Public/ThemeSwitcher';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({
    mustVerifyEmail,
    status,
}: PageProps<{ mustVerifyEmail: boolean; status?: string }>) {
    const { lang, setLang, t } = useI18n();

    return (
        <AuthenticatedLayout
            header={
                <PageHeader
                    title={t('profile.title')}
                    subtitle={t('app.profile.preferences')}
                />
            }
        >
            <Head title={t('profile.title')} />

            <div className="space-y-5">
                <SettingsGroup title={t('app.profile.sectionAccount')}>
                    <div className="overflow-hidden rounded-public border border-public-border bg-public-elevated px-4 py-4">
                        <UpdateProfileInformationForm
                            mustVerifyEmail={mustVerifyEmail}
                            status={status}
                            hideHeader
                        />
                    </div>
                </SettingsGroup>

                <SettingsGroup title={t('app.profile.sectionPassword')}>
                    <div className="overflow-hidden rounded-public border border-public-border bg-public-elevated px-4 py-4">
                        <UpdatePasswordForm hideHeader />
                    </div>
                </SettingsGroup>

                <SettingsGroup title={t('app.profile.sectionPreferences')}>
                    <SettingsList
                        items={[
                            {
                                label: t('app.profile.language'),
                                description: t('app.profile.languageDesc'),
                                trailing: (
                                    <div className="flex items-center gap-2 text-xs">
                                        <button
                                            type="button"
                                            className={
                                                lang === 'fa'
                                                    ? 'font-semibold text-public-fg'
                                                    : 'text-public-muted'
                                            }
                                            onClick={() => setLang('fa')}
                                        >
                                            {t('common.persian')}
                                        </button>
                                        <span className="text-public-muted">
                                            /
                                        </span>
                                        <button
                                            type="button"
                                            className={
                                                lang === 'en'
                                                    ? 'font-semibold text-public-fg'
                                                    : 'text-public-muted'
                                            }
                                            onClick={() => setLang('en')}
                                        >
                                            {t('common.english')}
                                        </button>
                                    </div>
                                ),
                            },
                            {
                                label: t('app.profile.theme'),
                                description: t('app.profile.themeDesc'),
                                trailing: <ThemeSwitcher />,
                            },
                            {
                                href: route('notifications.index'),
                                label: t('app.profile.notifications'),
                                description: t('app.profile.notificationsDesc'),
                            },
                        ]}
                    />
                </SettingsGroup>

                <SettingsList
                    items={[
                        {
                            href: route('logout'),
                            method: 'post',
                            as: 'button',
                            label: t('common.logout'),
                            destructive: true,
                        },
                    ]}
                />

                <SettingsGroup title={t('app.profile.sectionDanger')}>
                    <div className="overflow-hidden rounded-public border border-public-danger/30 bg-public-elevated px-4 py-4">
                        <DeleteUserForm hideHeader />
                    </div>
                </SettingsGroup>
            </div>
        </AuthenticatedLayout>
    );
}
