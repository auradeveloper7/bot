import AppShell from '@/Components/App/AppShell';
import { I18nProvider, useI18n } from '@/i18n';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode } from 'react';

export default function Authenticated({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    return (
        <ThemeProvider>
            <I18nProvider>
                <AuthenticatedShell header={header}>{children}</AuthenticatedShell>
            </I18nProvider>
        </ThemeProvider>
    );
}

function AuthenticatedShell({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const page = usePage().props;
    const user = page.auth.user;
    const unreadCount = page.notifications?.unread_count ?? 0;
    const isPlatformAdmin = user.role === 'platform_admin';

    return (
        <AppShell
            header={header}
            isPlatformAdmin={isPlatformAdmin}
            unreadCount={unreadCount}
            userName={user.name}
        >
            {children}
        </AppShell>
    );
}
