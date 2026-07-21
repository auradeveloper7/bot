import ApplicationLogo from '@/Components/ApplicationLogo';
import { I18nProvider, useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function Guest({ children }: PropsWithChildren) {
    return (
        <I18nProvider>
            <GuestShell>{children}</GuestShell>
        </I18nProvider>
    );
}

function GuestShell({ children }: PropsWithChildren) {
    const { dir, isFa, lang, setLang, t } = useI18n();

    return (
        <div
            dir={dir}
            className={`flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center sm:pt-0 ${isFa ? 'text-right' : 'text-left'}`}
        >
            <div>
                <Link href="/">
                    <ApplicationLogo className="h-20 w-20 fill-current text-gray-500" />
                </Link>
            </div>

            <div className="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg">
                <div className="mb-4 flex items-center justify-end gap-2 text-sm text-gray-600">
                    <span>{t('common.language')}:</span>
                    <button
                        type="button"
                        className={lang === 'fa' ? 'font-semibold text-gray-900' : ''}
                        onClick={() => setLang('fa')}
                    >
                        {t('common.persian')}
                    </button>
                    <span>/</span>
                    <button
                        type="button"
                        className={lang === 'en' ? 'font-semibold text-gray-900' : ''}
                        onClick={() => setLang('en')}
                    >
                        {t('common.english')}
                    </button>
                </div>
                {children}
            </div>
        </div>
    );
}
