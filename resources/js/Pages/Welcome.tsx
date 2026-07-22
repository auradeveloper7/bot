import ApplicationLogo from '@/Components/ApplicationLogo';
import { I18nProvider, useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

type WelcomeProps = PageProps<{
    canLogin: boolean;
    canRegister: boolean;
}>;

export default function Welcome(props: WelcomeProps) {
    return (
        <I18nProvider>
            <LandingPage {...props} />
        </I18nProvider>
    );
}

function LandingPage({ auth, canLogin, canRegister }: WelcomeProps) {
    const { dir, isFa, lang, setLang, t } = useI18n();
    const [menuOpen, setMenuOpen] = useState(false);
    const isAuthed = Boolean(auth.user);

    const navLinks = [
        { href: '#home', label: t('landing.nav.home') },
        { href: '#features', label: t('landing.nav.features') },
        { href: '#templates', label: t('landing.nav.templates') },
        { href: '#pricing', label: t('landing.nav.pricing') },
        { href: '#faq', label: t('landing.nav.faq') },
    ];

    const features = [
        {
            title: t('landing.features.items.telegramStore.title'),
            body: t('landing.features.items.telegramStore.body'),
        },
        {
            title: t('landing.features.items.products.title'),
            body: t('landing.features.items.products.body'),
        },
        {
            title: t('landing.features.items.orders.title'),
            body: t('landing.features.items.orders.body'),
        },
        {
            title: t('landing.features.items.payments.title'),
            body: t('landing.features.items.payments.body'),
        },
        {
            title: t('landing.features.items.shipping.title'),
            body: t('landing.features.items.shipping.body'),
        },
        {
            title: t('landing.features.items.notifications.title'),
            body: t('landing.features.items.notifications.body'),
        },
    ];

    const steps = [
        t('landing.howItWorks.steps.register'),
        t('landing.howItWorks.steps.plan'),
        t('landing.howItWorks.steps.store'),
        t('landing.howItWorks.steps.product'),
        t('landing.howItWorks.steps.sell'),
    ];

    const faqs = [
        {
            q: t('landing.faq.items.coding.q'),
            a: t('landing.faq.items.coding.a'),
        },
        {
            q: t('landing.faq.items.digital.q'),
            a: t('landing.faq.items.digital.a'),
        },
        {
            q: t('landing.faq.items.setup.q'),
            a: t('landing.faq.items.setup.a'),
        },
        {
            q: t('landing.faq.items.trial.q'),
            a: t('landing.faq.items.trial.a'),
        },
        {
            q: t('landing.faq.items.telegram.q'),
            a: t('landing.faq.items.telegram.a'),
        },
    ];

    const templatePlaceholders = [
        t('landing.templates.placeholders.minimal'),
        t('landing.templates.placeholders.showcase'),
        t('landing.templates.placeholders.catalog'),
    ];

    return (
        <>
            <Head title={t('landing.metaTitle')} />
            <div
                dir={dir}
                className={`min-h-screen bg-slate-50 text-slate-900 ${isFa ? 'text-right' : 'text-left'}`}
            >
                <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur">
                    <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                        <a
                            href="#home"
                            className="flex items-center gap-2 font-semibold text-slate-900"
                        >
                            <ApplicationLogo className="h-8 w-8 fill-current text-indigo-600" />
                            <span>{t('landing.brand')}</span>
                        </a>

                        <nav className="hidden items-center gap-6 text-sm text-slate-600 lg:flex">
                            {navLinks.map((link) => (
                                <a
                                    key={link.href}
                                    href={link.href}
                                    className="transition hover:text-indigo-600"
                                >
                                    {link.label}
                                </a>
                            ))}
                        </nav>

                        <div className="flex items-center gap-2 sm:gap-3">
                            <div className="hidden items-center gap-1 text-xs text-slate-500 sm:flex">
                                <button
                                    type="button"
                                    className={
                                        lang === 'fa'
                                            ? 'font-semibold text-slate-900'
                                            : ''
                                    }
                                    onClick={() => setLang('fa')}
                                >
                                    {t('common.persian')}
                                </button>
                                <span>/</span>
                                <button
                                    type="button"
                                    className={
                                        lang === 'en'
                                            ? 'font-semibold text-slate-900'
                                            : ''
                                    }
                                    onClick={() => setLang('en')}
                                >
                                    {t('common.english')}
                                </button>
                            </div>

                            {isAuthed ? (
                                <Link
                                    href={route('dashboard')}
                                    className="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500"
                                >
                                    {t('common.dashboard')}
                                </Link>
                            ) : (
                                <>
                                    {canLogin && (
                                        <Link
                                            href={route('login')}
                                            className="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 sm:inline-flex"
                                        >
                                            {t('landing.nav.login')}
                                        </Link>
                                    )}
                                    {canRegister && (
                                        <Link
                                            href={route('register')}
                                            className="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500"
                                        >
                                            {t('landing.nav.startFree')}
                                        </Link>
                                    )}
                                </>
                            )}

                            <button
                                type="button"
                                className="inline-flex rounded-lg border border-slate-200 p-2 text-slate-600 lg:hidden"
                                aria-expanded={menuOpen}
                                aria-label={t('landing.nav.menu')}
                                onClick={() => setMenuOpen((open) => !open)}
                            >
                                <span className="sr-only">
                                    {t('landing.nav.menu')}
                                </span>
                                <svg
                                    className="h-5 w-5"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    {menuOpen ? (
                                        <path
                                            fillRule="evenodd"
                                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                            clipRule="evenodd"
                                        />
                                    ) : (
                                        <path
                                            fillRule="evenodd"
                                            d="M3 5h14a1 1 0 110 2H3a1 1 0 110-2zm0 4h14a1 1 0 110 2H3a1 1 0 110-2zm0 4h14a1 1 0 110 2H3a1 1 0 110-2z"
                                            clipRule="evenodd"
                                        />
                                    )}
                                </svg>
                            </button>
                        </div>
                    </div>

                    {menuOpen && (
                        <div className="border-t border-slate-200 bg-white px-4 py-4 lg:hidden">
                            <div className="flex flex-col gap-3 text-sm">
                                {navLinks.map((link) => (
                                    <a
                                        key={link.href}
                                        href={link.href}
                                        className="rounded-lg px-2 py-2 text-slate-700 hover:bg-slate-50"
                                        onClick={() => setMenuOpen(false)}
                                    >
                                        {link.label}
                                    </a>
                                ))}
                                <div className="flex items-center gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                                    <button
                                        type="button"
                                        className={
                                            lang === 'fa'
                                                ? 'font-semibold text-slate-900'
                                                : ''
                                        }
                                        onClick={() => setLang('fa')}
                                    >
                                        {t('common.persian')}
                                    </button>
                                    <span>/</span>
                                    <button
                                        type="button"
                                        className={
                                            lang === 'en'
                                                ? 'font-semibold text-slate-900'
                                                : ''
                                        }
                                        onClick={() => setLang('en')}
                                    >
                                        {t('common.english')}
                                    </button>
                                </div>
                                {!isAuthed && canLogin && (
                                    <Link
                                        href={route('login')}
                                        className="rounded-lg px-2 py-2 text-slate-700 hover:bg-slate-50"
                                    >
                                        {t('landing.nav.login')}
                                    </Link>
                                )}
                            </div>
                        </div>
                    )}
                </header>

                <main>
                    <section
                        id="home"
                        className="relative overflow-hidden bg-gradient-to-b from-indigo-50 via-white to-slate-50"
                    >
                        <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-20">
                            <div className="space-y-6">
                                <p className="inline-flex rounded-full border border-indigo-100 bg-white px-3 py-1 text-xs font-medium text-indigo-700 shadow-sm">
                                    {t('landing.hero.badge')}
                                </p>
                                <h1 className="text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                                    {t('landing.hero.title')}
                                </h1>
                                <p className="max-w-xl text-base leading-7 text-slate-600 sm:text-lg">
                                    {t('landing.hero.subtitle')}
                                </p>
                                <div className="flex flex-wrap gap-3">
                                    {isAuthed ? (
                                        <Link
                                            href={route('dashboard')}
                                            className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500"
                                        >
                                            {t('common.dashboard')}
                                        </Link>
                                    ) : (
                                        canRegister && (
                                            <Link
                                                href={route('register')}
                                                className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500"
                                            >
                                                {t('landing.hero.ctaStart')}
                                            </Link>
                                        )
                                    )}
                                    <button
                                        type="button"
                                        disabled
                                        className="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-400"
                                        title={t('landing.hero.demoUnavailable')}
                                    >
                                        {t('landing.hero.ctaDemo')}
                                    </button>
                                </div>
                            </div>

                            <div className="relative mx-auto w-full max-w-lg">
                                <div className="absolute inset-0 -translate-y-4 rounded-[2rem] bg-gradient-to-br from-indigo-200/50 to-sky-100/40 blur-2xl" />
                                <div className="relative grid gap-4">
                                    <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-200/60">
                                        <div className="mb-3 flex items-center justify-between">
                                            <div className="h-3 w-24 rounded-full bg-slate-200" />
                                            <div className="h-6 w-16 rounded-full bg-indigo-100" />
                                        </div>
                                        <div className="grid grid-cols-3 gap-2">
                                            {[1, 2, 3].map((item) => (
                                                <div
                                                    key={item}
                                                    className="rounded-xl border border-slate-100 bg-slate-50 p-3"
                                                >
                                                    <div className="mb-2 aspect-square rounded-lg bg-gradient-to-br from-indigo-100 to-slate-100" />
                                                    <div className="h-2 w-full rounded bg-slate-200" />
                                                    <div className="mt-1 h-2 w-1/2 rounded bg-slate-100" />
                                                </div>
                                            ))}
                                        </div>
                                        <p className="mt-3 text-xs font-medium text-slate-500">
                                            {t('landing.hero.mock.storefront')}
                                        </p>
                                    </div>

                                    <div className="grid grid-cols-2 gap-4">
                                        <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-md">
                                            <div className="mx-auto mb-3 h-40 w-24 rounded-[1.5rem] border-4 border-slate-800 bg-slate-50 p-2">
                                                <div className="mb-2 h-2 w-8 rounded-full bg-slate-300" />
                                                <div className="space-y-2">
                                                    <div className="h-8 rounded-lg bg-indigo-100" />
                                                    <div className="h-8 rounded-lg bg-slate-100" />
                                                    <div className="h-8 rounded-lg bg-slate-100" />
                                                </div>
                                            </div>
                                            <p className="text-center text-xs font-medium text-slate-500">
                                                {t('landing.hero.mock.miniapp')}
                                            </p>
                                        </div>
                                        <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-md">
                                            <div className="mb-3 space-y-2">
                                                <div className="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2">
                                                    <span className="h-2 w-16 rounded bg-emerald-200" />
                                                    <span className="h-2 w-8 rounded bg-emerald-300" />
                                                </div>
                                                <div className="flex items-center justify-between rounded-lg bg-amber-50 px-3 py-2">
                                                    <span className="h-2 w-20 rounded bg-amber-200" />
                                                    <span className="h-2 w-8 rounded bg-amber-300" />
                                                </div>
                                                <div className="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                                                    <span className="h-2 w-14 rounded bg-slate-200" />
                                                    <span className="h-2 w-8 rounded bg-slate-300" />
                                                </div>
                                            </div>
                                            <p className="text-xs font-medium text-slate-500">
                                                {t('landing.hero.mock.orders')}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="features" className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
                        <div className="mx-auto max-w-2xl text-center">
                            <h2 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                                {t('landing.features.title')}
                            </h2>
                            <p className="mt-3 text-slate-600">
                                {t('landing.features.subtitle')}
                            </p>
                        </div>
                        <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {features.map((feature) => (
                                <article
                                    key={feature.title}
                                    className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                                >
                                    <div className="mb-4 h-10 w-10 rounded-xl bg-indigo-50 ring-1 ring-indigo-100" />
                                    <h3 className="text-base font-semibold text-slate-900">
                                        {feature.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-slate-600">
                                        {feature.body}
                                    </p>
                                </article>
                            ))}
                        </div>
                    </section>

                    <section
                        id="templates"
                        className="border-y border-slate-200 bg-white"
                    >
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
                            <div className="mx-auto max-w-2xl text-center">
                                <h2 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                                    {t('landing.templates.title')}
                                </h2>
                                <p className="mt-3 text-slate-600">
                                    {t('landing.templates.subtitle')}
                                </p>
                            </div>
                            <div className="mt-10 grid gap-4 sm:grid-cols-3">
                                {templatePlaceholders.map((name, index) => (
                                    <div
                                        key={name}
                                        className="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-sm"
                                    >
                                        <div
                                            className={`aspect-[4/3] bg-gradient-to-br ${
                                                index === 0
                                                    ? 'from-indigo-100 to-white'
                                                    : index === 1
                                                      ? 'from-sky-100 to-white'
                                                      : 'from-emerald-100 to-white'
                                            }`}
                                        />
                                        <div className="border-t border-slate-200 bg-white px-4 py-3">
                                            <p className="text-sm font-medium text-slate-800">
                                                {name}
                                            </p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {t('landing.templates.previewHint')}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section
                        id="how-it-works"
                        className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8"
                    >
                        <div className="mx-auto max-w-2xl text-center">
                            <h2 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                                {t('landing.howItWorks.title')}
                            </h2>
                            <p className="mt-3 text-slate-600">
                                {t('landing.howItWorks.subtitle')}
                            </p>
                        </div>
                        <ol className="mt-10 grid gap-4 sm:grid-cols-5">
                            {steps.map((step, index) => (
                                <li
                                    key={step}
                                    className="rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-sm"
                                >
                                    <div className="mx-auto mb-3 flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">
                                        {index + 1}
                                    </div>
                                    <p className="text-sm font-medium text-slate-800">
                                        {step}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    </section>

                    <section
                        id="pricing"
                        className="border-y border-slate-200 bg-gradient-to-b from-slate-50 to-white"
                    >
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
                            <div className="mx-auto max-w-2xl text-center">
                                <h2 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                                    {t('landing.pricing.title')}
                                </h2>
                                <p className="mt-3 text-slate-600">
                                    {t('landing.pricing.subtitle')}
                                </p>
                            </div>
                            <div className="mx-auto mt-10 max-w-xl rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-sm">
                                <p className="text-sm text-slate-600">
                                    {t('landing.pricing.empty')}
                                </p>
                                {!isAuthed && canRegister && (
                                    <Link
                                        href={route('register')}
                                        className="mt-5 inline-flex rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-500"
                                    >
                                        {t('landing.pricing.cta')}
                                    </Link>
                                )}
                            </div>
                        </div>
                    </section>

                    <section id="faq" className="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
                        <div className="text-center">
                            <h2 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                                {t('landing.faq.title')}
                            </h2>
                        </div>
                        <div className="mt-8 space-y-3">
                            {faqs.map((item) => (
                                <details
                                    key={item.q}
                                    className="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm open:shadow-md"
                                >
                                    <summary className="cursor-pointer list-none text-sm font-semibold text-slate-900 marker:content-none">
                                        {item.q}
                                    </summary>
                                    <p className="mt-3 text-sm leading-6 text-slate-600">
                                        {item.a}
                                    </p>
                                </details>
                            ))}
                        </div>
                    </section>
                </main>

                <footer className="border-t border-slate-200 bg-white">
                    <div className="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                        <div className="sm:col-span-2 lg:col-span-1">
                            <div className="flex items-center gap-2 font-semibold text-slate-900">
                                <ApplicationLogo className="h-7 w-7 fill-current text-indigo-600" />
                                <span>{t('landing.brand')}</span>
                            </div>
                            <p className="mt-3 text-sm leading-6 text-slate-600">
                                {t('landing.footer.about')}
                            </p>
                        </div>
                        <div>
                            <h3 className="text-sm font-semibold text-slate-900">
                                {t('landing.footer.links')}
                            </h3>
                            <ul className="mt-3 space-y-2 text-sm text-slate-600">
                                <li>
                                    <span>{t('landing.footer.contact')}</span>
                                </li>
                                <li>
                                    <span>{t('landing.footer.terms')}</span>
                                </li>
                                <li>
                                    <span>{t('landing.footer.support')}</span>
                                </li>
                            </ul>
                        </div>
                        <div>
                            <h3 className="text-sm font-semibold text-slate-900">
                                {t('landing.footer.account')}
                            </h3>
                            <ul className="mt-3 space-y-2 text-sm text-slate-600">
                                {isAuthed ? (
                                    <li>
                                        <Link
                                            href={route('dashboard')}
                                            className="hover:text-indigo-600"
                                        >
                                            {t('common.dashboard')}
                                        </Link>
                                    </li>
                                ) : (
                                    <>
                                        {canLogin && (
                                            <li>
                                                <Link
                                                    href={route('login')}
                                                    className="hover:text-indigo-600"
                                                >
                                                    {t('landing.nav.login')}
                                                </Link>
                                            </li>
                                        )}
                                        {canRegister && (
                                            <li>
                                                <Link
                                                    href={route('register')}
                                                    className="hover:text-indigo-600"
                                                >
                                                    {t('landing.nav.register')}
                                                </Link>
                                            </li>
                                        )}
                                    </>
                                )}
                            </ul>
                        </div>
                    </div>
                    <div className="border-t border-slate-100 py-4 text-center text-xs text-slate-500">
                        {t('landing.footer.copyright')}
                    </div>
                </footer>
            </div>
        </>
    );
}
