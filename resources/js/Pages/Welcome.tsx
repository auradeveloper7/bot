import ApplicationLogo from '@/Components/ApplicationLogo';
import { ProductImagePlaceholder } from '@/Components/ProductThumb';
import PublicButton from '@/Components/Public/PublicButton';
import PublicCard from '@/Components/Public/PublicCard';
import PublicContainer from '@/Components/Public/PublicContainer';
import ThemeSwitcher from '@/Components/Public/ThemeSwitcher';
import { I18nProvider, useI18n } from '@/i18n';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

type WelcomeProps = PageProps<{
    canLogin: boolean;
    canRegister: boolean;
}>;

export default function Welcome(props: WelcomeProps) {
    return (
        <ThemeProvider>
            <I18nProvider>
                <LandingPage {...props} />
            </I18nProvider>
        </ThemeProvider>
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

    const langSwitcher = (
        <div className="flex items-center gap-1 text-xs text-public-muted">
            <button
                type="button"
                className={
                    lang === 'fa' ? 'font-semibold text-public-fg' : ''
                }
                onClick={() => setLang('fa')}
            >
                {t('common.persian')}
            </button>
            <span>/</span>
            <button
                type="button"
                className={
                    lang === 'en' ? 'font-semibold text-public-fg' : ''
                }
                onClick={() => setLang('en')}
            >
                {t('common.english')}
            </button>
        </div>
    );

    return (
        <>
            <Head title={t('landing.metaTitle')} />
            <div
                dir={dir}
                className={`min-h-screen bg-public-bg text-public-fg ${isFa ? 'text-right' : 'text-left'}`}
            >
                <header className="sticky top-0 z-40 border-b border-public-border bg-public-elevated/90 backdrop-blur">
                    <PublicContainer className="flex items-center justify-between gap-4 py-3">
                        <a
                            href="#home"
                            className="flex items-center gap-2 font-semibold text-public-fg"
                        >
                            <ApplicationLogo className="h-8 w-8 fill-current text-public-primary" />
                            <span>{t('landing.brand')}</span>
                        </a>

                        <nav className="hidden items-center gap-6 text-sm text-public-muted lg:flex">
                            {navLinks.map((link) => (
                                <a
                                    key={link.href}
                                    href={link.href}
                                    className="transition hover:text-public-primary"
                                >
                                    {link.label}
                                </a>
                            ))}
                        </nav>

                        <div className="flex items-center gap-2 sm:gap-3">
                            <div className="hidden sm:block">{langSwitcher}</div>

                            <ThemeSwitcher className="hidden lg:inline-flex" />

                            {isAuthed ? (
                                <PublicButton href={route('dashboard')}>
                                    {t('common.dashboard')}
                                </PublicButton>
                            ) : (
                                <>
                                    {canLogin && (
                                        <PublicButton
                                            href={route('login')}
                                            variant="ghost"
                                            className="hidden sm:inline-flex"
                                        >
                                            {t('landing.nav.login')}
                                        </PublicButton>
                                    )}
                                    {canRegister && (
                                        <PublicButton
                                            href={route('register')}
                                        >
                                            {t('landing.nav.startFree')}
                                        </PublicButton>
                                    )}
                                </>
                            )}

                            <button
                                type="button"
                                className="inline-flex rounded-public border border-public-border p-2 text-public-muted lg:hidden"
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
                    </PublicContainer>

                    {menuOpen && (
                        <div className="border-t border-public-border bg-public-elevated px-4 py-4 lg:hidden">
                            <div className="flex flex-col gap-3 text-sm">
                                {navLinks.map((link) => (
                                    <a
                                        key={link.href}
                                        href={link.href}
                                        className="rounded-public px-2 py-2 text-public-fg hover:bg-public-overlay"
                                        onClick={() => setMenuOpen(false)}
                                    >
                                        {link.label}
                                    </a>
                                ))}
                                <div className="border-t border-public-border pt-3">
                                    {langSwitcher}
                                </div>
                                <ThemeSwitcher className="w-fit" />
                                {!isAuthed && canLogin && (
                                    <Link
                                        href={route('login')}
                                        className="rounded-public px-2 py-2 text-public-fg hover:bg-public-overlay"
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
                        className="relative overflow-hidden bg-public-hero"
                    >
                        <PublicContainer className="grid gap-6 py-8 lg:grid-cols-2 lg:items-center lg:gap-8 lg:py-10">
                            <div className="space-y-4">
                                <p className="inline-flex rounded-full border border-public-border bg-public-elevated px-3 py-1 text-xs font-medium text-public-soft-fg shadow-public-sm">
                                    {t('landing.hero.badge')}
                                </p>
                                <h1 className="text-3xl font-bold leading-tight tracking-tight text-public-hero-fg sm:text-4xl">
                                    {t('landing.hero.title')}
                                </h1>
                                <p className="max-w-xl text-base leading-7 text-public-hero-muted">
                                    {t('landing.hero.subtitle')}
                                </p>
                                <div className="flex flex-wrap gap-3">
                                    {isAuthed ? (
                                        <PublicButton
                                            href={route('dashboard')}
                                        >
                                            {t('common.dashboard')}
                                        </PublicButton>
                                    ) : (
                                        canRegister && (
                                            <PublicButton
                                                href={route('register')}
                                            >
                                                {t('landing.hero.ctaStart')}
                                            </PublicButton>
                                        )
                                    )}
                                    <PublicButton
                                        variant="secondary"
                                        disabled
                                        title={t(
                                            'landing.hero.demoUnavailable',
                                        )}
                                    >
                                        {t('landing.hero.ctaDemo')}
                                    </PublicButton>
                                </div>
                                <p className="text-xs leading-5 text-public-hero-muted">
                                    {t('landing.hero.demoUnavailable')}
                                </p>
                            </div>

                            <div className="relative mx-auto w-full max-w-lg">
                                <div className="relative grid gap-3">
                                    <PublicCard className="p-3 shadow-public">
                                        <div className="mb-2 flex items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-public-primary text-xs font-bold text-public-primary-fg">
                                                    A
                                                </div>
                                                <div>
                                                    <p className="text-xs font-semibold text-public-fg">
                                                        {t(
                                                            'landing.hero.mock.storeName',
                                                        )}
                                                    </p>
                                                    <p className="text-[10px] text-public-muted">
                                                        {t(
                                                            'landing.hero.mock.storefront',
                                                        )}
                                                    </p>
                                                </div>
                                            </div>
                                            <span className="rounded-full bg-public-soft px-2 py-0.5 text-[10px] font-medium text-public-soft-fg">
                                                {t(
                                                    'landing.hero.mock.catalogBadge',
                                                )}
                                            </span>
                                        </div>
                                        <div className="grid grid-cols-3 gap-2">
                                            {[
                                                {
                                                    name: t(
                                                        'landing.hero.mock.products.one',
                                                    ),
                                                    price: t(
                                                        'landing.hero.mock.prices.one',
                                                    ),
                                                },
                                                {
                                                    name: t(
                                                        'landing.hero.mock.products.two',
                                                    ),
                                                    price: t(
                                                        'landing.hero.mock.prices.two',
                                                    ),
                                                },
                                                {
                                                    name: t(
                                                        'landing.hero.mock.products.three',
                                                    ),
                                                    price: t(
                                                        'landing.hero.mock.prices.three',
                                                    ),
                                                },
                                            ].map((product) => (
                                                <div
                                                    key={product.name}
                                                    className="overflow-hidden rounded-xl border border-public-border bg-public-bg shadow-public-sm"
                                                >
                                                    <div className="flex aspect-square items-center justify-center bg-public-soft">
                                                        <ProductImagePlaceholder className="h-full w-full text-[10px]" />
                                                    </div>
                                                    <div className="space-y-1 p-2">
                                                        <p className="truncate text-[11px] font-medium text-public-fg">
                                                            {product.name}
                                                        </p>
                                                        <p className="text-[10px] font-semibold text-public-primary">
                                                            {product.price}
                                                        </p>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </PublicCard>

                                    <div className="grid grid-cols-2 gap-3">
                                        <PublicCard className="p-3">
                                            <div className="mx-auto w-[7.25rem] rounded-[1.35rem] border-[3px] border-public-border-strong bg-public-fg p-1.5 shadow-inner">
                                                <div className="overflow-hidden rounded-[1rem] bg-public-elevated">
                                                    <div className="flex items-center justify-between bg-public-primary px-2 py-1.5">
                                                        <span className="text-[9px] font-semibold text-public-primary-fg">
                                                            {t(
                                                                'landing.hero.mock.miniappTitle',
                                                            )}
                                                        </span>
                                                        <span className="h-1.5 w-1.5 rounded-full bg-public-primary-fg/80" />
                                                    </div>
                                                    <div className="space-y-1.5 p-2">
                                                        <div className="rounded-lg bg-public-soft px-2 py-1.5">
                                                            <p className="text-[9px] font-semibold text-public-soft-fg">
                                                                {t(
                                                                    'landing.hero.mock.miniappHome',
                                                                )}
                                                            </p>
                                                        </div>
                                                        <div className="grid grid-cols-2 gap-1">
                                                            <div className="rounded-md border border-public-border bg-public-bg p-1">
                                                                <div className="mb-1 aspect-square rounded bg-public-soft" />
                                                                <div className="h-1 rounded bg-public-border" />
                                                            </div>
                                                            <div className="rounded-md border border-public-border bg-public-bg p-1">
                                                                <div className="mb-1 aspect-square rounded bg-public-soft" />
                                                                <div className="h-1 rounded bg-public-border" />
                                                            </div>
                                                        </div>
                                                        <div className="flex justify-around border-t border-public-border pt-1">
                                                            <span className="h-1 w-3 rounded bg-public-primary" />
                                                            <span className="h-1 w-3 rounded bg-public-border" />
                                                            <span className="h-1 w-3 rounded bg-public-border" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <p className="mt-2 text-center text-[11px] font-medium text-public-muted">
                                                {t('landing.hero.mock.miniapp')}
                                            </p>
                                        </PublicCard>

                                        <PublicCard className="p-3">
                                            <p className="mb-2 text-[11px] font-semibold text-public-fg">
                                                {t('landing.hero.mock.orders')}
                                            </p>
                                            <div className="space-y-1.5">
                                                {[
                                                    {
                                                        id: t(
                                                            'landing.hero.mock.orderRows.one.id',
                                                        ),
                                                        status: t(
                                                            'landing.hero.mock.orderRows.one.status',
                                                        ),
                                                        tone: 'bg-public-success-soft text-public-success',
                                                    },
                                                    {
                                                        id: t(
                                                            'landing.hero.mock.orderRows.two.id',
                                                        ),
                                                        status: t(
                                                            'landing.hero.mock.orderRows.two.status',
                                                        ),
                                                        tone: 'bg-public-soft text-public-soft-fg',
                                                    },
                                                    {
                                                        id: t(
                                                            'landing.hero.mock.orderRows.three.id',
                                                        ),
                                                        status: t(
                                                            'landing.hero.mock.orderRows.three.status',
                                                        ),
                                                        tone: 'bg-public-soft text-public-primary',
                                                    },
                                                ].map((row) => (
                                                    <div
                                                        key={row.id}
                                                        className="flex items-center justify-between gap-2 rounded-lg border border-public-border bg-public-bg px-2 py-1.5"
                                                    >
                                                        <div className="min-w-0">
                                                            <p className="truncate text-[10px] font-medium text-public-fg">
                                                                {row.id}
                                                            </p>
                                                            <p className="text-[9px] text-public-muted">
                                                                {t(
                                                                    'landing.hero.mock.orderHint',
                                                                )}
                                                            </p>
                                                        </div>
                                                        <span
                                                            className={`shrink-0 rounded-full px-1.5 py-0.5 text-[9px] font-semibold ${row.tone}`}
                                                        >
                                                            {row.status}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        </PublicCard>
                                    </div>
                                </div>
                            </div>
                        </PublicContainer>
                    </section>

                    <PublicContainer
                        as="section"
                        id="features"
                        className="py-12"
                    >
                        <div className="mx-auto max-w-2xl text-center">
                            <h2 className="text-2xl font-bold text-public-fg sm:text-3xl">
                                {t('landing.features.title')}
                            </h2>
                            <p className="mt-3 text-public-muted">
                                {t('landing.features.subtitle')}
                            </p>
                        </div>
                        <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {features.map((feature) => (
                                <PublicCard
                                    key={feature.title}
                                    as="article"
                                >
                                    <div className="mb-4 h-10 w-10 rounded-xl bg-public-soft ring-1 ring-public-border" />
                                    <h3 className="text-base font-semibold text-public-fg">
                                        {feature.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-public-muted">
                                        {feature.body}
                                    </p>
                                </PublicCard>
                            ))}
                        </div>
                    </PublicContainer>

                    <section
                        id="templates"
                        className="border-y border-public-border bg-public-elevated"
                    >
                        <PublicContainer className="py-12 lg:py-16">
                            <div className="mx-auto max-w-2xl text-center">
                                <h2 className="text-2xl font-bold text-public-fg sm:text-3xl">
                                    {t('landing.templates.title')}
                                </h2>
                                <p className="mt-3 text-public-muted">
                                    {t('landing.templates.subtitle')}
                                </p>
                            </div>
                            <div className="mt-10 grid gap-4 sm:grid-cols-3">
                                {templatePlaceholders.map((name) => (
                                    <div
                                        key={name}
                                        className="overflow-hidden rounded-public border border-public-border bg-public-bg shadow-public-sm"
                                    >
                                        <div className="aspect-[4/3] bg-public-soft" />
                                        <div className="border-t border-public-border bg-public-elevated px-4 py-3">
                                            <p className="text-sm font-medium text-public-fg">
                                                {name}
                                            </p>
                                            <p className="mt-1 text-xs text-public-muted">
                                                {t(
                                                    'landing.templates.previewHint',
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </PublicContainer>
                    </section>

                    <PublicContainer
                        as="section"
                        id="how-it-works"
                        className="py-12 lg:py-16"
                    >
                        <div className="mx-auto max-w-2xl text-center">
                            <h2 className="text-2xl font-bold text-public-fg sm:text-3xl">
                                {t('landing.howItWorks.title')}
                            </h2>
                            <p className="mt-3 text-public-muted">
                                {t('landing.howItWorks.subtitle')}
                            </p>
                        </div>
                        <ol className="mt-10 grid gap-4 sm:grid-cols-5">
                            {steps.map((step, index) => (
                                <li key={step}>
                                    <PublicCard className="h-full text-center">
                                        <div className="mx-auto mb-3 flex h-8 w-8 items-center justify-center rounded-full bg-public-primary text-sm font-semibold text-public-primary-fg">
                                            {index + 1}
                                        </div>
                                        <p className="text-sm font-medium text-public-fg">
                                            {step}
                                        </p>
                                    </PublicCard>
                                </li>
                            ))}
                        </ol>
                    </PublicContainer>

                    <section
                        id="pricing"
                        className="border-y border-public-border bg-public-bg"
                    >
                        <PublicContainer className="py-12 lg:py-16">
                            <div className="mx-auto max-w-2xl text-center">
                                <h2 className="text-2xl font-bold text-public-fg sm:text-3xl">
                                    {t('landing.pricing.title')}
                                </h2>
                                <p className="mt-3 text-public-muted">
                                    {t('landing.pricing.subtitle')}
                                </p>
                            </div>
                            <PublicCard className="mx-auto mt-10 max-w-xl border-dashed py-12 text-center">
                                <p className="text-sm text-public-muted">
                                    {t('landing.pricing.empty')}
                                </p>
                                {!isAuthed && canRegister && (
                                    <PublicButton
                                        href={route('register')}
                                        className="mt-5"
                                    >
                                        {t('landing.pricing.cta')}
                                    </PublicButton>
                                )}
                            </PublicCard>
                        </PublicContainer>
                    </section>

                    <PublicContainer
                        as="section"
                        id="faq"
                        className="max-w-3xl py-12 lg:py-16"
                    >
                        <div className="text-center">
                            <h2 className="text-2xl font-bold text-public-fg sm:text-3xl">
                                {t('landing.faq.title')}
                            </h2>
                        </div>
                        <div className="mt-8 space-y-3">
                            {faqs.map((item) => (
                                <details
                                    key={item.q}
                                    className="group rounded-public border border-public-border bg-public-elevated p-5 shadow-public-sm open:shadow-public"
                                >
                                    <summary className="cursor-pointer list-none text-sm font-semibold text-public-fg marker:content-none">
                                        {item.q}
                                    </summary>
                                    <p className="mt-3 text-sm leading-6 text-public-muted">
                                        {item.a}
                                    </p>
                                </details>
                            ))}
                        </div>
                    </PublicContainer>
                </main>

                <footer className="border-t border-public-border bg-public-elevated">
                    <PublicContainer className="grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="sm:col-span-2 lg:col-span-1">
                            <div className="flex items-center gap-2 font-semibold text-public-fg">
                                <ApplicationLogo className="h-7 w-7 fill-current text-public-primary" />
                                <span>{t('landing.brand')}</span>
                            </div>
                            <p className="mt-3 text-sm leading-6 text-public-muted">
                                {t('landing.footer.about')}
                            </p>
                        </div>
                        <div>
                            <h3 className="text-sm font-semibold text-public-fg">
                                {t('landing.footer.links')}
                            </h3>
                            <ul className="mt-3 space-y-2 text-sm text-public-muted">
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
                            <h3 className="text-sm font-semibold text-public-fg">
                                {t('landing.footer.account')}
                            </h3>
                            <ul className="mt-3 space-y-2 text-sm text-public-muted">
                                {isAuthed ? (
                                    <li>
                                        <Link
                                            href={route('dashboard')}
                                            className="hover:text-public-primary"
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
                                                    className="hover:text-public-primary"
                                                >
                                                    {t('landing.nav.login')}
                                                </Link>
                                            </li>
                                        )}
                                        {canRegister && (
                                            <li>
                                                <Link
                                                    href={route('register')}
                                                    className="hover:text-public-primary"
                                                >
                                                    {t('landing.nav.register')}
                                                </Link>
                                            </li>
                                        )}
                                    </>
                                )}
                            </ul>
                        </div>
                    </PublicContainer>
                    <div className="border-t border-public-border py-4 text-center text-xs text-public-muted">
                        {t('landing.footer.copyright')}
                    </div>
                </footer>
            </div>
        </>
    );
}
