import {
    createContext,
    PropsWithChildren,
    useContext,
    useEffect,
    useMemo,
    useState,
} from 'react';

export type Locale = 'fa' | 'en';

type TranslationTree = {
    [key: string]: string | TranslationTree;
};

type I18nContextValue = {
    lang: Locale;
    dir: 'rtl' | 'ltr';
    isFa: boolean;
    setLang: (lang: Locale) => void;
    t: (key: string, params?: Record<string, string | number>) => string;
    enumLabel: (value: string | null | undefined) => string;
    formatCurrency: (amount: number | null | undefined, currency?: string | null) => string;
    formatDate: (value: string | null | undefined) => string;
    formatDateOnly: (value: string | null | undefined) => string;
    errorMessage: (message: string | undefined) => string | undefined;
};

const STORAGE_KEY = 'aura.ui.lang';

const translations: Record<Locale, TranslationTree> = {
    fa: {
        common: {
            dashboard: 'داشبورد',
            storeSettings: 'فروشگاه من',
            templates: 'قالب‌ها',
            features: 'قابلیت‌ها',
            entitlements: 'دسترسی‌ها',
            billing: 'صورتحساب',
            products: 'محصولات',
            shipping: 'ارسال',
            referrals: 'معرفی',
            orders: 'سفارش‌ها',
            notifications: 'اعلان‌ها',
            profile: 'پروفایل',
            logout: 'خروج',
            save: 'ذخیره',
            saved: 'ذخیره شد.',
            edit: 'ویرایش',
            create: 'ایجاد',
            createProduct: 'ایجاد محصول',
            back: 'بازگشت',
            backToProduct: 'بازگشت به محصول',
            backToProducts: 'بازگشت به محصولات',
            backToOrders: 'بازگشت به سفارش‌ها',
            upload: 'بارگذاری',
            download: 'دانلود',
            delete: 'حذف',
            archive: 'بایگانی',
            hide: 'مخفی‌کردن',
            publish: 'انتشار',
            yes: 'بله',
            no: 'خیر',
            none: 'ندارد',
            notAvailable: 'ناموجود',
            notRequired: 'نیاز نیست',
            open: 'باز کردن',
            actions: 'عملیات',
            status: 'وضعیت',
            amount: 'مبلغ',
            purpose: 'کاربری',
            method: 'روش',
            description: 'توضیحات',
            category: 'دسته‌بندی',
            currency: 'ارز',
            language: 'زبان',
            english: 'English',
            persian: 'فارسی',
            irr: 'ریال',
            toman: 'تومان',
            name: 'نام',
            slug: 'اسلاگ',
            email: 'ایمیل',
            password: 'رمز عبور',
            confirmPassword: 'تکرار رمز عبور',
            datePlaced: 'ثبت شده',
            total: 'مجموع',
            subtotal: 'جمع جزء',
            notes: 'یادداشت',
            price: 'قیمت',
            type: 'نوع',
            file: 'فایل',
            key: 'کلید',
            role: 'نقش',
            owner: 'مالک',
            store: 'فروشگاه',
            plan: 'پلن',
            feature: 'قابلیت',
            current: 'فعلی',
            review: 'بررسی',
            details: 'جزئیات',
            reset: 'بازنشانی',
            disable: 'غیرفعال‌کردن',
            activate: 'فعال‌سازی',
            deactivate: 'غیرفعال‌سازی',
            select: 'انتخاب',
            continue: 'ادامه',
            cancel: 'لغو',
            approve: 'تایید',
            reject: 'رد',
            reference: 'شناسه',
            source: 'منبع',
            duration: 'بازه',
            starts: 'شروع',
            ends: 'پایان',
            quantity: 'تعداد',
            loading: 'در حال بارگذاری',
            success: 'موفق',
            failure: 'ناموفق',
            genericError: 'خطایی رخ داد.',
            unavailable: 'در دسترس نیست',
            assignedAt: 'زمان تخصیص',
            active: 'فعال',
            inactive: 'غیرفعال',
            empty: 'موردی وجود ندارد.',
        },
        platform: {
            nav: {
                overview: 'نمای کلی',
                stores: 'فروشگاه‌ها',
                plans: 'پلن‌ها',
                subscriptions: 'اشتراک‌ها',
                payments: 'پرداخت‌ها',
                trials: 'آزمایشی‌ها',
                entitlements: 'دسترسی‌ها',
                templates: 'قالب‌ها',
                features: 'قابلیت‌ها',
                rules: 'قوانین کسب‌وکار',
            },
            title: 'پلتفرم',
            overview: 'نمای کلی پلتفرم',
            dashboard: {
                title: 'نمای کلی پلتفرم',
                subtitle: 'خلاصه وضعیت فروشگاه‌ها، اشتراک‌ها و عملیات سریع.',
                cardStores: 'فروشگاه‌ها',
                cardActiveSubscriptions: 'اشتراک‌های فعال',
                cardActiveTrials: 'دوره‌های آزمایشی فعال',
                cardActiveTemplates: 'قالب‌های فعال',
                cardActiveFeatures: 'قابلیت‌های فعال',
                quickActions: 'عملیات سریع',
                actionAddPlan: 'افزودن پلن',
                actionManageTemplates: 'مدیریت قالب‌ها',
                actionManageFeatures: 'مدیریت قابلیت‌ها',
                actionManageSubscriptions: 'مدیریت اشتراک‌ها',
                actionViewPayments: 'مشاهده پرداخت‌ها',
                recentStores: 'فروشگاه‌های اخیر',
                viewAllStores: 'مشاهده همه فروشگاه‌ها',
                recentStoresEmpty:
                    'لیست فروشگاه‌های اخیر در این صفحه در دسترس نیست. از فهرست فروشگاه‌ها استفاده کنید.',
                recentActivity: 'فعالیت اخیر',
                recentActivityEmpty: 'هنوز فعالیتی برای نمایش وجود ندارد.',
            },
            totalStores: 'کل فروشگاه‌ها',
            activeStores: 'فروشگاه‌های فعال',
            suspendedStores: 'فروشگاه‌های معلق',
            activeSubscriptions: 'اشتراک‌های فعال',
            activeTrials: 'دوره‌های آزمایشی فعال',
            totalProducts: 'کل محصولات',
            totalOrders: 'کل سفارش‌ها',
            totalCustomers: 'کل مشتری‌ها',
            stores: 'فروشگاه‌ها',
            storeDetails: 'فروشگاه',
            subscriptionPlans: 'پلن‌های اشتراک',
            storeSubscriptions: 'اشتراک‌های فروشگاه',
            storeTrials: 'دوره‌های آزمایشی فروشگاه',
            storeEntitlements: 'دسترسی‌های فروشگاه',
            manualPaymentReview: 'بررسی دستی پرداخت‌ها',
            businessRules: 'قوانین کسب‌وکار',
            updateStatus: 'به‌روزرسانی وضعیت',
            resetTrialEligibility: 'بازنشانی امکان شروع دوره آزمایشی',
            giftFeatureEntitlement: 'اهدای دسترسی قابلیت',
            giftEntitlement: 'اهدای دسترسی',
            backToReviewQueue: 'بازگشت به صف بررسی',
            rejectReason: 'دلیل رد',
            bindPlatformValue: 'ثبت مقدار پلتفرم',
            platformValue: 'مقدار پلتفرم (JSON یا مقدار ساده)',
            ruleKey: 'کلید قانون',
            hard: 'سخت',
            effective: 'مقدار موثر',
            payerName: 'نام پرداخت‌کننده',
            transferRef: 'شناسه انتقال',
            transferredAt: 'زمان انتقال',
            receipt: 'رسید',
            noPaymentsAwaitingReview: 'هیچ پرداختی در انتظار بررسی نیست.',
        },
        landing: {
            brand: 'Aura',
            metaTitle: 'Aura — فروشگاه تلگرامی',
            nav: {
                home: 'خانه',
                features: 'امکانات',
                templates: 'قالب‌ها',
                pricing: 'قیمت‌ها',
                faq: 'سوالات متداول',
                login: 'ورود',
                register: 'ثبت‌نام',
                startFree: 'شروع رایگان',
                menu: 'منو',
            },
            hero: {
                badge: 'سازنده فروشگاه برای فروشندگان ایرانی',
                title: 'فروشگاه تلگرامی خود را در کمتر از ۵ دقیقه بسازید',
                subtitle:
                    'فروش محصولات فیزیکی و دیجیتال، مدیریت سفارش‌ها و پرداخت‌ها، بدون نیاز به دانش فنی.',
                ctaStart: 'شروع رایگان',
                ctaDemo: 'مشاهده دمو',
                demoUnavailable: 'دموی عمومی هنوز در دسترس نیست.',
                mock: {
                    storefront: 'پیش‌نمایش ویترین فروشگاه',
                    miniapp: 'مینی‌اپ تلگرام',
                    orders: 'سفارش‌ها و داشبورد',
                },
            },
            features: {
                title: 'همه چیز برای فروش آنلاین',
                subtitle: 'ابزارهای ضروری فروشگاه، بدون پیچیدگی فنی.',
                items: {
                    telegramStore: {
                        title: 'فروشگاه تلگرامی',
                        body: 'فروشگاه خود را داخل تلگرام به مشتریان نشان دهید.',
                    },
                    products: {
                        title: 'محصولات فیزیکی و دیجیتال',
                        body: 'کالاهای فیزیکی و فایل‌های دیجیتال را در یک جا مدیریت کنید.',
                    },
                    orders: {
                        title: 'مدیریت سفارش‌ها',
                        body: 'سفارش‌ها را پیگیری کنید و وضعیت آن‌ها را ساده نگه دارید.',
                    },
                    payments: {
                        title: 'پرداخت کارت‌به‌کارت',
                        body: 'پرداخت‌های مشتریان را بررسی و تأیید کنید.',
                    },
                    shipping: {
                        title: 'مدیریت ارسال',
                        body: 'تنظیمات ارسال را برای محصولات فیزیکی مشخص کنید.',
                    },
                    notifications: {
                        title: 'اعلان‌ها',
                        body: 'از رویدادهای مهم فروشگاه به‌موقع باخبر شوید.',
                    },
                },
            },
            templates: {
                title: 'قالب‌های آماده',
                subtitle: 'ظاهر فروشگاه را سریع و زیبا شروع کنید.',
                previewHint: 'پیش‌نمایش بصری',
                placeholders: {
                    minimal: 'مینیمال',
                    showcase: 'ویترینی',
                    catalog: 'کاتالوگ',
                },
            },
            howItWorks: {
                title: 'چطور کار می‌کند؟',
                subtitle: 'از ثبت‌نام تا اولین فروش، در چند گام ساده.',
                steps: {
                    register: 'ثبت‌نام',
                    plan: 'انتخاب پلن',
                    store: 'ساخت فروشگاه',
                    product: 'افزودن محصول',
                    sell: 'شروع فروش',
                },
            },
            pricing: {
                title: 'قیمت‌ها',
                subtitle: 'پس از ثبت‌نام، پلن‌های فعال را مشاهده کنید.',
                empty: 'فهرست عمومی پلن‌ها در حال حاضر در دسترس نیست.',
                cta: 'برای مشاهده پلن‌ها ثبت‌نام کنید',
            },
            faq: {
                title: 'سوالات متداول',
                items: {
                    coding: {
                        q: 'آیا نیاز به دانش برنامه‌نویسی دارم؟',
                        a: 'خیر. فروشگاه را بدون کدنویسی راه‌اندازی و مدیریت می‌کنید.',
                    },
                    digital: {
                        q: 'آیا محصول دیجیتال پشتیبانی می‌شود؟',
                        a: 'بله. می‌توانید محصولات دیجیتال را در کنار محصولات فیزیکی بفروشید.',
                    },
                    setup: {
                        q: 'راه‌اندازی چقدر زمان می‌برد؟',
                        a: 'معمولاً در کمتر از چند دقیقه می‌توانید فروشگاه را آماده کنید.',
                    },
                    trial: {
                        q: 'آیا دوره آزمایشی دارد؟',
                        a: 'بسته به پلن‌های فعال، امکان شروع آزمایشی در دسترس خواهد بود.',
                    },
                    telegram: {
                        q: 'آیا داخل تلگرام کار می‌کند؟',
                        a: 'بله. فروشگاه برای استفاده داخل تلگرام طراحی شده است.',
                    },
                },
            },
            footer: {
                about: 'Aura به فروشندگان ایرانی کمک می‌کند فروشگاه تلگرامی خود را سریع بسازند و مدیریت کنند.',
                links: 'پیوندها',
                contact: 'تماس با ما',
                terms: 'قوانین',
                support: 'پشتیبانی',
                account: 'حساب کاربری',
                copyright: '© Aura',
            },
        },
        auth: {
            login: 'ورود',
            register: 'ثبت‌نام',
            rememberMe: 'مرا به خاطر بسپار',
            forgotPassword: 'رمز عبور را فراموش کرده‌اید؟',
            alreadyRegistered: 'قبلا ثبت‌نام کرده‌اید؟',
            forgotPasswordTitle: 'فراموشی رمز عبور',
            forgotPasswordText:
                'ایمیل خود را وارد کنید تا لینک بازنشانی رمز عبور برای شما ارسال شود.',
            sendResetLink: 'ارسال لینک بازنشانی رمز عبور',
            resetPassword: 'بازنشانی رمز عبور',
            confirmPasswordTitle: 'تایید رمز عبور',
            confirmPasswordText:
                'این بخش محافظت‌شده است. برای ادامه، رمز عبور خود را تایید کنید.',
            confirm: 'تایید',
            verifyEmailTitle: 'تایید ایمیل',
            verifyEmailText:
                'پیش از شروع، لطفا ایمیل خود را از طریق لینکی که برایتان ارسال شده تایید کنید. اگر ایمیل را دریافت نکرده‌اید، دوباره ارسال می‌کنیم.',
            verificationSent:
                'لینک تایید جدید برای آدرس ایمیلی که هنگام ثبت‌نام وارد کرده‌اید ارسال شد.',
            resendVerification: 'ارسال دوباره ایمیل تایید',
        },
        store: {
            settingsTitle: 'فروشگاه من',
            myStoreTitle: 'فروشگاه من',
            myStoreIntro: 'هویت فروشگاه خود را اینجا تنظیم کنید. این اطلاعات در کل فروشگاه شما استفاده می‌شود.',
            profileTitle: 'فروشگاه من',
            profileText:
                'هویت فروشگاه خود را به‌روزرسانی کنید. وضعیت فروشگاه از این بخش قابل تغییر نیست.',
            storeName: 'نام فروشگاه',
            storeLogo: 'لوگوی فروشگاه',
            logoHelp: 'این لوگو در فروشگاه و صفحات محصولات شما نمایش داده می‌شود.',
            logoDrop: 'لوگو را اینجا رها کنید یا انتخاب کنید',
            logoRules: 'فرمت‌های مجاز: PNG، JPG، WEBP — حداکثر ۲ مگابایت',
            chooseLogo: 'انتخاب لوگو',
            noLogo: 'بدون لوگو',
            storeLink: 'لینک فروشگاه شما',
            copyLink: 'کپی لینک',
            linkCopied: 'کپی شد',
            changeStoreLink: 'تغییر لینک فروشگاه',
            storeLinkSegment: 'بخش پایانی لینک فروشگاه',
            linkChangeWarning:
                'با تغییر لینک فروشگاه، لینک قبلی برای مشتریان شما دیگر قابل استفاده نخواهد بود.',
            aboutStore: 'درباره فروشگاه',
            aboutHelp: 'این متن در فروشگاه شما به مشتریان نمایش داده می‌شود.',
            aboutPlaceholder:
                'فروشگاه تخصصی پوشاک مردانه با ارسال به سراسر ایران.',
            storeColor: 'رنگ فروشگاه',
            colorHelp:
                'این رنگ در دکمه‌ها و بخش‌های مهم فروشگاه شما نمایش داده می‌شود.',
            storeLanguage: 'زبان فروشگاه',
            storeCurrency: 'واحد پول فروشگاه',
            currencyHelp:
                'این واحد پول به‌صورت پیش‌فرض برای محصولات جدید فروشگاه شما استفاده می‌شود.',
            contactTitle: 'اطلاعات ارتباطی',
            contactHelp:
                'مشتریان می‌توانند از این اطلاعات برای ارتباط با فروشگاه شما استفاده کنند.',
            supportPhone: 'شماره تماس پشتیبانی',
            telegramUsername: 'نام کاربری تلگرام (اختیاری)',
            instagramUsername: 'نام کاربری اینستاگرام (اختیاری)',
            previewTitle: 'پیش‌نمایش فروشگاه',
            previewUntitled: 'نام فروشگاه',
            previewCurrency: 'واحد پول',
            previewBuyButton: 'خرید',
            previewViewButton: 'مشاهده محصول',
            primaryColor: 'رنگ اصلی',
            defaultLanguage: 'زبان پیش‌فرض',
            defaultCurrency: 'ارز پیش‌فرض',
            timezone: 'منطقه زمانی',
            contactUsername: 'نام کاربری ارتباطی',
            logo: 'لوگو',
            removeLogo: 'حذف لوگو',
            shortDescription: 'توضیح کوتاه',
        },
        products: {
            title: 'محصولات',
            createTitle: 'ایجاد محصول',
            editTitle: 'ویرایش محصول',
            manageFiles: 'مدیریت فایل‌ها',
            manageImages: 'مدیریت تصاویر',
            filesTitle: 'فایل‌ها',
            imagesTitle: 'تصاویر محصول',
            noProducts: 'هنوز محصولی ثبت نشده است.',
            noFiles: 'هنوز فایلی ثبت نشده است.',
            noImages: 'هنوز تصویری ثبت نشده است.',
            noImage: 'بدون تصویر',
            productType: 'نوع محصول',
            structure: 'ساختار',
            basePriceMinor: 'قیمت پایه (واحد کوچک)',
            compareAt: 'قیمت قبل',
            sku: 'SKU',
            stockMode: 'حالت موجودی',
            stockQty: 'تعداد موجودی',
            uploadFile: 'بارگذاری فایل',
            uploadImages: 'بارگذاری تصاویر',
            imagesRules: 'حداکثر ۱۰ تصویر، هر کدام حداکثر ۵ مگابایت، فقط JPEG/PNG/WebP.',
            imagesAfterCreate: 'پس از ایجاد محصول می‌توانید تصاویر گالری را اضافه کنید.',
            slugAutoHint: 'اسلاگ به‌صورت خودکار از نام ساخته می‌شود.',
            slugManualHint: 'اسلاگ به‌صورت دستی قفل شده و دیگر خودکار تغییر نمی‌کند.',
            primary: 'اصلی',
            setPrimary: 'تنظیم به‌عنوان اصلی',
            moveEarlier: 'جلوتر',
            moveLater: 'عقب‌تر',
            galleryThumb: 'تصویر :n',
            size: 'حجم',
            stock: 'موجودی',
            tabs: {
                general: 'عمومی',
                images: 'تصاویر',
                pricing: 'قیمت‌گذاری',
                inventory: 'موجودی',
                shipping: 'ارسال',
                settings: 'تنظیمات',
            },
            previewTitle: 'پیش‌نمایش زنده',
            previewUntitled: 'محصول بدون نام',
            previewInStock: 'موجود',
            previewInStockCount: 'موجود (:count)',
            previewOutOfStock: 'ناموجود',
            addImages: 'افزودن تصاویر',
            selectedImages: ':count / 10 تصویر انتخاب شده',
            removeSelected: 'حذف',
            requiresShipping: 'نیاز به ارسال فیزیکی',
            sortOrder: 'ترتیب نمایش',
            variableUnavailable: 'در V1 در دسترس نیست',
            priceUnit: 'واحد نمایش قیمت',
            priceUnitFromStore: 'قیمت‌ها بر اساس واحد پول فروشگاه (:unit) وارد می‌شوند.',
            rial: 'ریال',
            toman: 'تومان',
            basePrice: 'قیمت فروش',
            compareAtHint: 'قیمت قبل از تخفیف (اختیاری)',
            discountAmount: ':amount تخفیف',
            discountPercentLabel: ':percent٪ تخفیف',
            discountBadge: ':percent٪ تخفیف',
        },
        dashboard: {
            title: 'داشبورد',
            loggedIn: 'شما وارد حساب شده‌اید.',
        },
        profile: {
            title: 'پروفایل',
            infoTitle: 'اطلاعات پروفایل',
            infoText: 'اطلاعات حساب و آدرس ایمیل خود را به‌روزرسانی کنید.',
            unverified: 'آدرس ایمیل شما تایید نشده است.',
            resendVerification: 'برای ارسال دوباره ایمیل تایید اینجا کلیک کنید.',
            verificationSent: 'لینک تایید جدید به ایمیل شما ارسال شد.',
            passwordTitle: 'به‌روزرسانی رمز عبور',
            passwordText: 'برای امنیت حساب، از یک رمز عبور طولانی و تصادفی استفاده کنید.',
            currentPassword: 'رمز عبور فعلی',
            newPassword: 'رمز عبور جدید',
            deleteTitle: 'حذف حساب',
            deleteText:
                'پس از حذف حساب، همه داده‌ها و منابع آن به طور دائمی حذف می‌شوند. پیش از حذف، هر اطلاعاتی را که لازم دارید نگه دارید.',
            deleteConfirmTitle: 'آیا از حذف حساب خود مطمئن هستید؟',
            deleteConfirmText:
                'پس از حذف حساب، همه داده‌ها و منابع آن به طور دائمی حذف می‌شوند. برای تایید، رمز عبور خود را وارد کنید.',
            deleteAccount: 'حذف حساب',
        },
        featuresPage: {
            catalogTitle: 'فهرست قابلیت‌ها',
            activeTitle: 'قابلیت‌های فعال',
            activeLink: 'قابلیت‌های فعال',
            catalogLink: 'فهرست قابلیت‌ها',
            noActive: 'هنوز قابلیت فعالی وجود ندارد.',
            statusMetadata: 'اطلاعات وضعیت',
            activatedAt: 'فعال شده در',
            activateFeature: 'فعال‌سازی قابلیت',
            backToCatalog: 'بازگشت به فهرست',
            requiresWizard: 'نیاز به راهنما',
            icon: 'آیکن',
            notImplemented:
                'این قابلیت با وضعیت :status علامت‌گذاری شده است. فعال‌سازی پرداخت یا اشتراک در این بخش پیاده‌سازی نشده است.',
        },
        templatesPage: {
            catalogTitle: 'فهرست قالب‌ها',
            currentTitle: 'قالب فعلی',
            currentLink: 'قالب فعلی',
            previewTitle: 'پیش‌نمایش',
            backToCatalog: 'بازگشت به فهرست',
            selectThisTemplate: 'انتخاب این قالب',
            noTemplate: 'هنوز قالبی انتخاب نشده است.',
            chooseOne: 'یکی را انتخاب کنید',
            storeAdminViewOnly: 'مدیران فروشگاه می‌توانند قالب انتخاب‌شده را ببینند اما نمی‌توانند آن را تغییر دهند.',
            active: 'فعال',
        },
        entitlementsPage: {
            activeTitle: 'دسترسی‌های فعال',
            showTitle: 'دسترسی',
            ruleBinding: 'اتصال قانون',
            backToEntitlements: 'بازگشت به دسترسی‌ها',
            noActive: 'هیچ دسترسی فعالی وجود ندارد.',
            unlimited: 'نامحدود',
            effective: 'موثر',
        },
        miniapp: {
            opening: 'در حال ورود',
            validatingSession: 'در حال اعتبارسنجی نشست تلگرام...',
            openInTelegram: 'برای ادامه، این فروشگاه را داخل تلگرام باز کنید.',
            secureSessionFailed: 'شروع نشست امن ممکن نشد.',
            welcomeToStore: 'به :store خوش آمدید.',
            featured: 'پیشنهادی',
            noFeatured: 'هنوز محصول پیشنهادی‌ای وجود ندارد. بعدا دوباره بررسی کنید.',
            openProducts: 'مشاهده محصولات',
            browseAllProducts: 'همه محصولات',
            products: 'محصولات',
            noPublishedProducts: 'هنوز محصول منتشرشده‌ای وجود ندارد.',
            outOfStock: 'این محصول در حال حاضر ناموجود است.',
            addToCart: 'افزودن به سبد',
            adding: 'در حال افزودن...',
            cart: 'سبد خرید',
            cartEmpty: 'سبد خرید شما خالی است.',
            browseProducts: 'مشاهده محصولات',
            remove: 'حذف',
            checkout: 'تسویه حساب',
            nothingToCheckout: 'چیزی برای تسویه حساب وجود ندارد.',
            backToCart: 'بازگشت به سبد',
            noPaymentMethods: 'هنوز هیچ روش پرداختی برای این فروشگاه فعال نیست.',
            paymentAfterOrder: 'پرداخت پس از ثبت سفارش',
            address: 'آدرس',
            city: 'شهر',
            postalCode: 'کد پستی',
            country: 'کشور',
            notesOptional: 'یادداشت (اختیاری)',
            placingOrder: 'در حال ثبت سفارش...',
            placeOrder: 'ثبت سفارش',
            payOrder: 'پرداخت سفارش',
            paymentUnavailable: 'پرداخت در حال حاضر در دسترس نیست.',
            backToOrder: 'بازگشت به سفارش',
            startShopping: 'شروع خرید',
            myOrders: 'سفارش‌های من',
            myDownloads: 'دانلودهای من',
            alerts: 'هشدارها',
            noAlerts: 'هنوز هشداری وجود ندارد.',
            status: 'وضعیت',
            items: 'آیتم‌ها',
            digitalDownloads: 'دانلودهای دیجیتال',
            viewPayment: 'مشاهده پرداخت',
            payNow: 'همین حالا پرداخت کن',
            openDownloads: 'باز کردن دانلودهای من',
            noDownloadsForOrder: 'هیچ فایل دیجیتالی برای این سفارش وجود ندارد.',
            downloadsReady: 'فایل‌های دیجیتال آماده دانلود هستند.',
            downloadsAfterPayment: 'فایل‌های دیجیتال پس از موفقیت پرداخت باز می‌شوند.',
            downloadsSoon: 'فایل‌های دیجیتال به‌زودی در دسترس خواهند بود.',
            downloadsUnavailableCancelled: 'برای سفارش‌های لغوشده دانلودی در دسترس نیست.',
            noDownloads: 'هنوز فایل قابل دانلودی وجود ندارد.',
            deliveryUnavailable: 'تحویل دیجیتال در حال حاضر برای این فروشگاه فعال نیست.',
            viewOrders: 'مشاهده سفارش‌ها',
            reviewPayment: 'بررسی پرداخت',
            paymentSucceeded: 'پرداخت با موفقیت انجام شد.',
            paymentFailed: 'پرداخت ناموفق بود',
            completeEvidence: 'لطفا همه فیلدهای مدرک پرداخت را کامل کنید.',
            submitEvidence: 'ثبت مدرک',
            submitting: 'در حال ارسال...',
            cardToCardEvidence: 'مدرک کارت به کارت',
            orderDetails: 'جزئیات سفارش',
            orderPlaced: 'ثبت شده در :date',
            orders: 'سفارش‌ها',
            downloads: 'دانلودها',
            notifications: 'اعلان‌ها',
        },
        orders: {
            title: 'سفارش‌ها',
            orderTitle: 'سفارش',
            orderPaymentStatus: 'وضعیت پرداخت سفارش',
            noOrders: 'هنوز سفارشی ثبت نشده است.',
            number: 'شماره',
            items: 'آیتم‌ها',
            qty: 'تعداد',
            unit: 'واحد',
            line: 'ردیف',
            product: 'محصول',
            paymentRef: 'شناسه پرداخت',
            paymentStatus: 'وضعیت پرداخت',
            orderStatus: 'وضعیت سفارش',
            noPaymentYet: 'هنوز پرداختی برای این سفارش ثبت نشده است.',
            failureReason: 'دلیل خطا',
            placed: 'ثبت شده',
            shipping: 'ارسال',
        },
        billing: {
            plansTitle: 'پلن‌های قابل انتخاب',
            currentSubscription: 'اشتراک فعلی',
            trialStatus: 'وضعیت دوره آزمایشی',
            plan: 'پلن',
            period: 'دوره',
            trialDays: 'روزهای آزمایشی',
            selectPlan: 'انتخاب پلن',
            noPlans: 'هیچ پلن منتشرشده‌ای در دسترس نیست.',
            planNote:
                'انتخاب پلن یک اشتراک در وضعیت انتظار ایجاد می‌کند. فعال‌سازی پس از پرداخت توسط پلتفرم یا سرویس پرداخت انجام می‌شود.',
            subscriptionTitle: 'اشتراک فعلی',
            noSubscription: 'هیچ اشتراک بازی وجود ندارد.',
            starts: 'شروع',
            ends: 'پایان',
            browsePlans: 'مشاهده پلن‌ها',
            cancelSubscription: 'لغو اشتراک',
            noTrial: 'هیچ دوره آزمایشی فعالی وجود ندارد.',
            startTrial: 'شروع دوره آزمایشی',
            cancelTrial: 'لغو دوره آزمایشی',
            paySubscription: 'پرداخت اشتراک',
            continueToPayment: 'ادامه به پرداخت',
        },
        shipping: {
            title: 'ارسال',
            settingsTitle: 'تنظیمات ارسال',
            noProfile: 'هنوز پروفایل ارسال تنظیم نشده است.',
            editSettings: 'ویرایش تنظیمات ارسال',
            fixedAmountMinor: 'هزینه ثابت (واحد کوچک)',
            requiresAddress: 'نیاز به آدرس مشتری',
            saveShipping: 'ذخیره تنظیمات ارسال',
        },
        referrals: {
            settingsTitle: 'تنظیمات معرفی',
            rewardsTitle: 'پاداش‌های معرفی',
            historyTitle: 'تاریخچه معرفی',
            myRewardsTitle: 'پاداش‌های من',
            settings: 'تنظیمات',
            rewards: 'پاداش‌ها',
            history: 'تاریخچه',
            enabled: 'برنامه فعال است',
            allowSelfReferral: 'امکان معرفی خود',
            saveRewards: 'ذخیره پاداش‌ها',
            referrerReward: 'پاداش معرف (دسترسی فروشگاه)',
            referredReward: 'پاداش کاربر معرفی‌شده',
            target: 'هدف',
            durationDays: 'مدت اعتبار (روز، اختیاری)',
            noReferrals: 'هنوز معرفی‌ای ثبت نشده است.',
            yourCode: 'کد شما',
            programDisabled: 'برنامه معرفی برای این فروشگاه فعال نیست.',
            enterReferralCode: 'کد معرفی را وارد کنید',
            applyCode: 'ثبت کد',
            backToReferral: 'بازگشت به معرفی',
            noRewards: 'هنوز پاداشی وجود ندارد.',
            referrer: 'معرف',
            referred: 'معرفی‌شده',
            code: 'کد',
        },
        notifications: {
            title: 'اعلان‌ها',
            unread: 'خوانده‌نشده',
            markAllRead: 'همه را خوانده‌شده علامت بزن',
            markRead: 'خوانده شد',
            noNotifications: 'هنوز اعلانی وجود ندارد.',
        },
        enums: {
            physical: 'فیزیکی',
            digital: 'دیجیتال',
            simple: 'ساده',
            variable: 'متغیر',
            finite: 'محدود',
            unlimited: 'نامحدود',
            manual: 'دستی',
            draft: 'پیش‌نویس',
            published: 'منتشرشده',
            hidden: 'مخفی',
            archived: 'بایگانی‌شده',
            disabled: 'غیرفعال',
            active: 'فعال',
            suspended: 'معلق',
            pending: 'در انتظار',
            cancelled: 'لغوشده',
            expired: 'منقضی‌شده',
            processing: 'در حال پردازش',
            completed: 'تکمیل‌شده',
            paid: 'پرداخت‌شده',
            awaiting_payment: 'در انتظار پرداخت',
            card_to_card: 'کارت به کارت',
            fixed_price: 'قیمت ثابت',
            monthly: 'ماهانه',
            yearly: 'سالانه',
            feature_entitlement: 'دسترسی قابلیت',
            feature_access: 'دسترسی قابلیت',
            platform_admin: 'مدیر پلتفرم',
            store_owner: 'مالک فروشگاه',
            store_admin: 'مدیر فروشگاه',
            customer: 'مشتری',
            gift: 'هدیه',
            gifted: 'هدیه',
            awaiting_review: 'در انتظار بررسی',
            failed: 'ناموفق',
            succeeded: 'موفق',
            order: 'سفارش',
            subscription: 'اشتراک',
            trial: 'آزمایشی',
            referral: 'معرفی',
        },
    },
    en: {
        common: {
            dashboard: 'Dashboard',
            storeSettings: 'My Store',
            templates: 'Templates',
            features: 'Features',
            entitlements: 'Entitlements',
            billing: 'Billing',
            products: 'Products',
            shipping: 'Shipping',
            referrals: 'Referrals',
            orders: 'Orders',
            notifications: 'Notifications',
            profile: 'Profile',
            logout: 'Log Out',
            save: 'Save',
            saved: 'Saved.',
            edit: 'Edit',
            create: 'Create',
            createProduct: 'Create product',
            back: 'Back',
            backToProduct: 'Back to product',
            backToProducts: 'Back to products',
            backToOrders: 'Back to orders',
            upload: 'Upload',
            download: 'Download',
            delete: 'Delete',
            archive: 'Archive',
            hide: 'Hide',
            publish: 'Publish',
            yes: 'Yes',
            no: 'No',
            none: 'None',
            notAvailable: 'n/a',
            notRequired: 'Not required',
            open: 'Open',
            actions: 'Actions',
            status: 'Status',
            amount: 'Amount',
            purpose: 'Purpose',
            method: 'Method',
            description: 'Description',
            category: 'Category',
            currency: 'Currency',
            language: 'Language',
            english: 'English',
            persian: 'فارسی',
            irr: 'IRR',
            toman: 'Toman',
            name: 'Name',
            slug: 'Slug',
            email: 'Email',
            password: 'Password',
            confirmPassword: 'Confirm Password',
            datePlaced: 'Placed',
            total: 'Total',
            subtotal: 'Subtotal',
            notes: 'Notes',
            price: 'Price',
            type: 'Type',
            file: 'File',
            key: 'Key',
            role: 'Role',
            owner: 'Owner',
            store: 'Store',
            plan: 'Plan',
            feature: 'Feature',
            current: 'Current',
            review: 'Review',
            details: 'Details',
            reset: 'Reset',
            disable: 'Disable',
            activate: 'Activate',
            deactivate: 'Deactivate',
            select: 'Select',
            continue: 'Continue',
            cancel: 'Cancel',
            approve: 'Approve',
            reject: 'Reject',
            reference: 'Reference',
            source: 'Source',
            duration: 'Duration',
            starts: 'Starts',
            ends: 'Ends',
            quantity: 'Quantity',
            loading: 'Loading',
            success: 'Success',
            failure: 'Failure',
            genericError: 'Something went wrong.',
            unavailable: 'Unavailable',
            assignedAt: 'Assigned at',
            active: 'Active',
            inactive: 'Inactive',
            empty: 'No items yet.',
        },
        platform: {
            nav: {
                overview: 'Overview',
                stores: 'Stores',
                plans: 'Plans',
                subscriptions: 'Subscriptions',
                payments: 'Payments',
                trials: 'Trials',
                entitlements: 'Entitlements',
                templates: 'Templates',
                features: 'Features',
                rules: 'Business Rules',
            },
            title: 'Platform',
            overview: 'Platform overview',
            dashboard: {
                title: 'Platform overview',
                subtitle:
                    'A summary of stores, subscriptions, and quick platform actions.',
                cardStores: 'Stores',
                cardActiveSubscriptions: 'Active subscriptions',
                cardActiveTrials: 'Active trials',
                cardActiveTemplates: 'Active templates',
                cardActiveFeatures: 'Active features',
                quickActions: 'Quick actions',
                actionAddPlan: 'Add plan',
                actionManageTemplates: 'Manage templates',
                actionManageFeatures: 'Manage features',
                actionManageSubscriptions: 'Manage subscriptions',
                actionViewPayments: 'View payments',
                recentStores: 'Recent stores',
                viewAllStores: 'View all stores',
                recentStoresEmpty:
                    'Recent stores are not available on this page. Open the stores list instead.',
                recentActivity: 'Recent activity',
                recentActivityEmpty: 'No recent activity to show yet.',
            },
            totalStores: 'Total stores',
            activeStores: 'Active stores',
            suspendedStores: 'Suspended stores',
            activeSubscriptions: 'Active subscriptions',
            activeTrials: 'Active trials',
            totalProducts: 'Total products',
            totalOrders: 'Total orders',
            totalCustomers: 'Total customers',
            stores: 'Stores',
            storeDetails: 'Store',
            subscriptionPlans: 'Subscription plans',
            storeSubscriptions: 'Store subscriptions',
            storeTrials: 'Store trials',
            storeEntitlements: 'Store entitlements',
            manualPaymentReview: 'Manual payment review',
            businessRules: 'Business rules',
            updateStatus: 'Update status',
            resetTrialEligibility: 'Reset trial eligibility',
            giftFeatureEntitlement: 'Gift feature entitlement',
            giftEntitlement: 'Gift entitlement',
            backToReviewQueue: 'Back to review queue',
            rejectReason: 'Reject reason',
            bindPlatformValue: 'Bind platform value',
            platformValue: 'Platform value (JSON or scalar)',
            ruleKey: 'Rule key',
            hard: 'hard',
            effective: 'Effective',
            payerName: 'Payer name',
            transferRef: 'Transfer ref',
            transferredAt: 'Transferred at',
            receipt: 'Receipt',
            noPaymentsAwaitingReview: 'No payments awaiting review.',
        },
        landing: {
            brand: 'Aura',
            metaTitle: 'Aura — Telegram store builder',
            nav: {
                home: 'Home',
                features: 'Features',
                templates: 'Templates',
                pricing: 'Pricing',
                faq: 'FAQ',
                login: 'Log in',
                register: 'Register',
                startFree: 'Start free',
                menu: 'Menu',
            },
            hero: {
                badge: 'Store builder for Iranian sellers',
                title: 'Build your Telegram store in under 5 minutes',
                subtitle:
                    'Sell physical and digital products, manage orders and payments — no technical skills required.',
                ctaStart: 'Start free',
                ctaDemo: 'View demo',
                demoUnavailable: 'A public demo is not available yet.',
                mock: {
                    storefront: 'Storefront preview',
                    miniapp: 'Telegram Mini App',
                    orders: 'Orders & dashboard',
                },
            },
            features: {
                title: 'Everything you need to sell',
                subtitle: 'Essential store tools without technical complexity.',
                items: {
                    telegramStore: {
                        title: 'Telegram store',
                        body: 'Present your store to customers inside Telegram.',
                    },
                    products: {
                        title: 'Physical & digital products',
                        body: 'Manage physical goods and digital files in one place.',
                    },
                    orders: {
                        title: 'Order management',
                        body: 'Track orders and keep fulfillment status simple.',
                    },
                    payments: {
                        title: 'Card-to-card payments',
                        body: 'Review and confirm customer payment evidence.',
                    },
                    shipping: {
                        title: 'Shipping management',
                        body: 'Configure shipping options for physical products.',
                    },
                    notifications: {
                        title: 'Notifications',
                        body: 'Stay informed about important store events.',
                    },
                },
            },
            templates: {
                title: 'Ready-made templates',
                subtitle: 'Start with a clean store look quickly.',
                previewHint: 'Visual preview',
                placeholders: {
                    minimal: 'Minimal',
                    showcase: 'Showcase',
                    catalog: 'Catalog',
                },
            },
            howItWorks: {
                title: 'How it works',
                subtitle: 'From signup to first sale in a few simple steps.',
                steps: {
                    register: 'Sign up',
                    plan: 'Choose a plan',
                    store: 'Create your store',
                    product: 'Add a product',
                    sell: 'Start selling',
                },
            },
            pricing: {
                title: 'Pricing',
                subtitle: 'Active plans are available after you sign up.',
                empty: 'Public plan listings are not available right now.',
                cta: 'Sign up to view plans',
            },
            faq: {
                title: 'FAQ',
                items: {
                    coding: {
                        q: 'Do I need coding skills?',
                        a: 'No. You can set up and manage your store without writing code.',
                    },
                    digital: {
                        q: 'Are digital products supported?',
                        a: 'Yes. You can sell digital products alongside physical ones.',
                    },
                    setup: {
                        q: 'How long does setup take?',
                        a: 'Most sellers can get ready in just a few minutes.',
                    },
                    trial: {
                        q: 'Is there a trial?',
                        a: 'Trial options depend on the active plans available to you.',
                    },
                    telegram: {
                        q: 'Does it work inside Telegram?',
                        a: 'Yes. The store experience is designed for Telegram.',
                    },
                },
            },
            footer: {
                about: 'Aura helps Iranian sellers build and manage Telegram stores quickly.',
                links: 'Links',
                contact: 'Contact us',
                terms: 'Terms',
                support: 'Support',
                account: 'Account',
                copyright: '© Aura',
            },
        },
        auth: {
            login: 'Log in',
            register: 'Register',
            rememberMe: 'Remember me',
            forgotPassword: 'Forgot your password?',
            alreadyRegistered: 'Already registered?',
            forgotPasswordTitle: 'Forgot Password',
            forgotPasswordText:
                'Enter your email address and we will send you a password reset link.',
            sendResetLink: 'Email Password Reset Link',
            resetPassword: 'Reset Password',
            confirmPasswordTitle: 'Confirm Password',
            confirmPasswordText:
                'This is a secure area of the application. Please confirm your password before continuing.',
            confirm: 'Confirm',
            verifyEmailTitle: 'Email Verification',
            verifyEmailText:
                'Before getting started, please verify your email address using the link we emailed to you.',
            verificationSent:
                'A new verification link has been sent to the email address you provided during registration.',
            resendVerification: 'Resend Verification Email',
        },
        store: {
            settingsTitle: 'My Store',
            myStoreTitle: 'My Store',
            myStoreIntro:
                'Set your store identity here. These details apply across your whole store.',
            profileTitle: 'My Store',
            profileText:
                'Update your shop identity. Status is managed separately and cannot be changed here.',
            storeName: 'Store name',
            storeLogo: 'Store logo',
            logoHelp: 'This logo appears in your store and on product pages.',
            logoDrop: 'Drop your logo here or choose a file',
            logoRules: 'Allowed formats: PNG, JPG, WEBP — max 2 MB',
            chooseLogo: 'Choose logo',
            noLogo: 'No logo',
            storeLink: 'Your store link',
            copyLink: 'Copy link',
            linkCopied: 'Copied',
            changeStoreLink: 'Change store link',
            storeLinkSegment: 'Store link ending',
            linkChangeWarning:
                'If you change the store link, the previous link will no longer work for your customers.',
            aboutStore: 'About the store',
            aboutHelp: 'This text is shown to customers in your store.',
            aboutPlaceholder:
                'A specialty menswear store with shipping across Iran.',
            storeColor: 'Store color',
            colorHelp:
                'This color appears on buttons and important parts of your store.',
            storeLanguage: 'Store language',
            storeCurrency: 'Store currency unit',
            currencyHelp:
                'New products in your store will use this currency unit by default.',
            contactTitle: 'Contact information',
            contactHelp:
                'Customers can use these details to contact your store.',
            supportPhone: 'Support phone number',
            telegramUsername: 'Telegram username (optional)',
            instagramUsername: 'Instagram username (optional)',
            previewTitle: 'Store preview',
            previewUntitled: 'Store name',
            previewCurrency: 'Currency',
            previewBuyButton: 'Buy',
            previewViewButton: 'View product',
            primaryColor: 'Primary color',
            defaultLanguage: 'Default language',
            defaultCurrency: 'Default currency',
            timezone: 'Timezone',
            contactUsername: 'Contact username',
            logo: 'Logo',
            removeLogo: 'Remove logo',
            shortDescription: 'Short description',
        },
        products: {
            title: 'Products',
            createTitle: 'Create Product',
            editTitle: 'Edit Product',
            manageFiles: 'Manage files',
            manageImages: 'Manage images',
            filesTitle: 'Files',
            imagesTitle: 'Product images',
            noProducts: 'No products yet.',
            noFiles: 'No files yet.',
            noImages: 'No images yet.',
            noImage: 'No image',
            productType: 'Product type',
            structure: 'Structure',
            basePriceMinor: 'Base price (minor units)',
            compareAt: 'Compare at',
            sku: 'SKU',
            stockMode: 'Stock mode',
            stockQty: 'Stock qty',
            uploadFile: 'Upload file',
            uploadImages: 'Upload images',
            imagesRules: 'Up to 10 images, 5 MB each, JPEG/PNG/WebP only.',
            imagesAfterCreate: 'You can add gallery images after the product is created.',
            slugAutoHint: 'Slug is generated automatically from the name.',
            slugManualHint: 'Slug is locked to your manual edits and will not auto-update.',
            primary: 'Primary',
            setPrimary: 'Set as primary',
            moveEarlier: 'Earlier',
            moveLater: 'Later',
            galleryThumb: 'Image :n',
            size: 'Size',
            stock: 'Stock',
            tabs: {
                general: 'General',
                images: 'Images',
                pricing: 'Pricing',
                inventory: 'Inventory',
                shipping: 'Shipping',
                settings: 'Settings',
            },
            previewTitle: 'Live preview',
            previewUntitled: 'Untitled product',
            previewInStock: 'In stock',
            previewInStockCount: 'In stock (:count)',
            previewOutOfStock: 'Out of stock',
            addImages: 'Add images',
            selectedImages: ':count / 10 images selected',
            removeSelected: 'Remove',
            requiresShipping: 'Requires physical shipping',
            sortOrder: 'Display order',
            variableUnavailable: 'unavailable in V1',
            priceUnit: 'Price display unit',
            priceUnitFromStore: 'Enter prices using your store currency unit (:unit).',
            rial: 'Rial',
            toman: 'Toman',
            basePrice: 'Selling price',
            compareAtHint: 'Compare-at price (optional)',
            discountAmount: ':amount off',
            discountPercentLabel: ':percent% off',
            discountBadge: ':percent% OFF',
        },
        dashboard: {
            title: 'Dashboard',
            loggedIn: "You're logged in!",
        },
        profile: {
            title: 'Profile',
            infoTitle: 'Profile Information',
            infoText: "Update your account's profile information and email address.",
            unverified: 'Your email address is unverified.',
            resendVerification: 'Click here to re-send the verification email.',
            verificationSent: 'A new verification link has been sent to your email address.',
            passwordTitle: 'Update Password',
            passwordText: 'Ensure your account is using a long, random password to stay secure.',
            currentPassword: 'Current Password',
            newPassword: 'New Password',
            deleteTitle: 'Delete Account',
            deleteText:
                'Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.',
            deleteConfirmTitle: 'Are you sure you want to delete your account?',
            deleteConfirmText:
                'Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.',
            deleteAccount: 'Delete Account',
        },
        featuresPage: {
            catalogTitle: 'Feature Catalog',
            activeTitle: 'Active Features',
            activeLink: 'Active features',
            catalogLink: 'Feature catalog',
            noActive: 'No active features yet.',
            statusMetadata: 'Status metadata',
            activatedAt: 'activated',
            activateFeature: 'Activate feature',
            backToCatalog: 'Back to catalog',
            requiresWizard: 'Requires wizard',
            icon: 'Icon',
            notImplemented:
                'This feature is marked :status. Payment / subscription activation is not implemented in this foundation.',
        },
        templatesPage: {
            catalogTitle: 'Template Catalog',
            currentTitle: 'Current Template',
            currentLink: 'Current template',
            previewTitle: 'Preview',
            backToCatalog: 'Back to catalog',
            selectThisTemplate: 'Select this template',
            noTemplate: 'No template selected yet.',
            chooseOne: 'Choose one',
            storeAdminViewOnly:
                'Store admins can view the selected template but cannot replace it.',
            active: 'active',
        },
        entitlementsPage: {
            activeTitle: 'Active entitlements',
            showTitle: 'Entitlement',
            ruleBinding: 'Rule binding',
            backToEntitlements: 'Back to entitlements',
            noActive: 'No active entitlements.',
            unlimited: 'Unlimited',
            effective: 'effective',
        },
        miniapp: {
            opening: 'Opening',
            validatingSession: 'Validating Telegram session...',
            openInTelegram: 'Open this shop inside Telegram to continue.',
            secureSessionFailed: 'Could not start a secure session.',
            welcomeToStore: 'Welcome to :store.',
            featured: 'Featured',
            noFeatured: 'No featured products yet. Browse the catalog when items are published.',
            openProducts: 'Open products',
            browseAllProducts: 'Browse all products',
            products: 'Products',
            noPublishedProducts: 'No published products yet. Check back soon.',
            outOfStock: 'This product is currently out of stock.',
            addToCart: 'Add to cart',
            adding: 'Adding...',
            cart: 'Cart',
            cartEmpty: 'Your cart is empty.',
            browseProducts: 'Browse products',
            remove: 'Remove',
            checkout: 'Checkout',
            nothingToCheckout: 'Nothing to check out.',
            backToCart: 'Back to cart',
            noPaymentMethods: 'No payment methods are enabled for this store yet.',
            paymentAfterOrder: 'Payment after order',
            address: 'Address',
            city: 'City',
            postalCode: 'Postal code',
            country: 'Country',
            notesOptional: 'Notes (optional)',
            placingOrder: 'Placing order...',
            placeOrder: 'Place order',
            payOrder: 'Pay order',
            paymentUnavailable: 'Payment is unavailable right now.',
            backToOrder: 'Back to order',
            startShopping: 'Start shopping',
            myOrders: 'My orders',
            myDownloads: 'My Downloads',
            alerts: 'Alerts',
            noAlerts: 'No alerts yet.',
            status: 'Status',
            items: 'Items',
            digitalDownloads: 'Digital downloads',
            viewPayment: 'View payment',
            payNow: 'Pay now',
            openDownloads: 'Open My Downloads',
            noDownloadsForOrder: 'No digital downloads for this order.',
            downloadsReady: 'Digital files are ready to download.',
            downloadsAfterPayment: 'Digital files unlock after payment succeeds.',
            downloadsSoon: 'Digital files will be available soon.',
            downloadsUnavailableCancelled: 'Downloads are not available for cancelled orders.',
            noDownloads: 'No downloadable files yet.',
            deliveryUnavailable: 'Digital delivery is not available for this store right now.',
            viewOrders: 'View orders',
            reviewPayment: 'Payment status',
            paymentSucceeded: 'Payment succeeded.',
            paymentFailed: 'Payment failed',
            completeEvidence: 'Please complete all evidence fields.',
            submitEvidence: 'Submit evidence',
            submitting: 'Submitting...',
            cardToCardEvidence: 'Card-to-card evidence',
            orderDetails: 'Order details',
            orderPlaced: 'Placed :date',
            orders: 'Orders',
            downloads: 'Downloads',
            notifications: 'Notifications',
        },
        orders: {
            title: 'Orders',
            orderTitle: 'Order',
            orderPaymentStatus: 'Order payment status',
            noOrders: 'No orders yet.',
            number: 'Number',
            items: 'Items',
            qty: 'Qty',
            unit: 'Unit',
            line: 'Line',
            product: 'Product',
            paymentRef: 'Payment ref',
            paymentStatus: 'Payment status',
            orderStatus: 'Order status',
            noPaymentYet: 'No payment recorded for this order yet.',
            failureReason: 'Failure reason',
            placed: 'Placed',
            shipping: 'Shipping',
        },
        billing: {
            plansTitle: 'Available plans',
            currentSubscription: 'Current subscription',
            trialStatus: 'Trial status',
            plan: 'Plan',
            period: 'Period',
            trialDays: 'Trial days',
            selectPlan: 'Select plan',
            noPlans: 'No published plans available.',
            planNote:
                'Selecting a plan creates a pending subscription. Activation happens later through the platform or payment service.',
            subscriptionTitle: 'Current subscription',
            noSubscription: 'No open subscription.',
            starts: 'Starts',
            ends: 'Ends',
            browsePlans: 'Browse plans',
            cancelSubscription: 'Cancel',
            noTrial: 'No active trial.',
            startTrial: 'Start trial',
            cancelTrial: 'Cancel trial',
            paySubscription: 'Pay subscription',
            continueToPayment: 'Continue to payment',
        },
        shipping: {
            title: 'Shipping',
            settingsTitle: 'Shipping settings',
            noProfile: 'No shipping profile configured.',
            editSettings: 'Edit shipping settings',
            fixedAmountMinor: 'Fixed amount (minor units)',
            requiresAddress: 'Requires customer address',
            saveShipping: 'Save shipping',
        },
        referrals: {
            settingsTitle: 'Referral settings',
            rewardsTitle: 'Referral rewards',
            historyTitle: 'Referral history',
            myRewardsTitle: 'My rewards',
            settings: 'Settings',
            rewards: 'Rewards',
            history: 'History',
            enabled: 'Program enabled',
            allowSelfReferral: 'Allow self-referral',
            saveRewards: 'Save rewards',
            referrerReward: 'Referrer reward (store entitlement)',
            referredReward: 'Referred customer reward',
            target: 'Target',
            durationDays: 'Duration days (optional)',
            noReferrals: 'No referrals yet.',
            yourCode: 'Your code',
            programDisabled: 'Referral program is not enabled for this store.',
            enterReferralCode: 'Enter a referral code',
            applyCode: 'Apply code',
            backToReferral: 'Back to referral',
            noRewards: 'No rewards yet.',
            referrer: 'Referrer',
            referred: 'Referred',
            code: 'Code',
        },
        notifications: {
            title: 'Notifications',
            unread: 'Unread',
            markAllRead: 'Mark all read',
            markRead: 'Mark read',
            noNotifications: 'No notifications yet.',
        },
        enums: {
            platform_admin: 'Platform Admin',
            store_owner: 'Store Owner',
            store_admin: 'Store Admin',
            customer: 'Customer',
            gift: 'Gift',
            gifted: 'Gifted',
            awaiting_review: 'Awaiting review',
            failed: 'Failed',
            succeeded: 'Succeeded',
            order: 'Order',
            subscription: 'Subscription',
            trial: 'Trial',
            referral: 'Referral',
        },
    },
};

const I18nContext = createContext<I18nContextValue | null>(null);

function resolveTranslation(lang: Locale, key: string): string {
    const parts = key.split('.');
    let current: string | TranslationTree = translations[lang];

    for (const part of parts) {
        if (typeof current === 'string' || !(part in current)) {
            return key;
        }

        current = current[part] as string | TranslationTree;
    }

    return typeof current === 'string' ? current : key;
}

export function I18nProvider({ children }: PropsWithChildren) {
    const [lang, setLang] = useState<Locale>('fa');

    useEffect(() => {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'fa' || stored === 'en') {
            setLang(stored);
        } else {
            window.localStorage.setItem(STORAGE_KEY, 'fa');
        }
    }, []);

    useEffect(() => {
        window.localStorage.setItem(STORAGE_KEY, lang);
        document.documentElement.lang = lang;
        document.documentElement.dir = lang === 'fa' ? 'rtl' : 'ltr';
    }, [lang]);

    const value = useMemo<I18nContextValue>(() => {
        const t = (key: string, params?: Record<string, string | number>): string => {
            let text = resolveTranslation(lang, key);
            if (!params) {
                return text;
            }

            for (const [param, value] of Object.entries(params)) {
                text = text.replaceAll(`:${param}`, String(value));
            }

            return text;
        };

        return {
            lang,
            dir: lang === 'fa' ? 'rtl' : 'ltr',
            isFa: lang === 'fa',
            setLang,
            t,
            enumLabel: (value) => {
                if (!value) {
                    return '—';
                }

                return resolveTranslation(lang, `enums.${value}`) !== `enums.${value}`
                    ? resolveTranslation(lang, `enums.${value}`)
                    : value;
            },
            formatCurrency: (amount, currency) => {
                if (amount === null || amount === undefined) {
                    return '—';
                }

                const locale = lang === 'fa' ? 'fa-IR' : 'en-US';
                const formatted = new Intl.NumberFormat(locale).format(amount);

                if (currency === 'IRR') {
                    return lang === 'fa'
                        ? `${formatted} ${t('common.irr')}`
                        : `${t('common.irr')} ${formatted}`;
                }

                if (currency === 'TOMAN') {
                    return lang === 'fa'
                        ? `${formatted} ${t('common.toman')}`
                        : `${t('common.toman')} ${formatted}`;
                }

                return currency ? `${formatted} ${currency}` : formatted;
            },
            formatDate: (value) => {
                if (!value) {
                    return '—';
                }

                const date = new Date(value);
                if (Number.isNaN(date.getTime())) {
                    return value;
                }

                return new Intl.DateTimeFormat(
                    lang === 'fa' ? 'fa-IR-u-ca-gregory' : 'en-US',
                    {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                    },
                ).format(date);
            },
            formatDateOnly: (value) => {
                if (!value) {
                    return '—';
                }

                const date = new Date(value);
                if (Number.isNaN(date.getTime())) {
                    return value;
                }

                return new Intl.DateTimeFormat(
                    lang === 'fa' ? 'fa-IR-u-ca-gregory' : 'en-US',
                    {
                        dateStyle: 'medium',
                    },
                ).format(date);
            },
            errorMessage: (message) => {
                if (!message) {
                    return message;
                }

                if (lang !== 'fa') {
                    return message;
                }

                return message
                    .replace('The name field', 'فیلد نام')
                    .replace('The email field', 'فیلد ایمیل')
                    .replace('The password field', 'فیلد رمز عبور')
                    .replace('The slug field', 'فیلد اسلاگ')
                    .replace('The description field', 'فیلد توضیحات')
                    .replace('The currency field', 'فیلد ارز')
                    .replace('The category id field', 'فیلد دسته‌بندی')
                    .replace('The code field', 'فیلد کد')
                    .replace('The images field', 'فیلد تصاویر')
                    .replace('Product images must be JPEG, PNG, or WebP.', 'تصاویر محصول باید JPEG، PNG یا WebP باشند.')
                    .replace('Each product image must be at most 5 MB.', 'هر تصویر محصول حداکثر ۵ مگابایت مجاز است.')
                    .replace('A product may have at most 10 images.', 'هر محصول حداکثر ۱۰ تصویر می‌تواند داشته باشد.')
                    .replace('Select at least one image to upload.', 'حداقل یک تصویر برای بارگذاری انتخاب کنید.')
                    .replace('Uploaded file is not a valid image.', 'فایل بارگذاری‌شده تصویر معتبر نیست.')
                    .replace('Image MIME type does not match an allowed image format.', 'نوع MIME تصویر با قالب مجاز مطابقت ندارد.')
                    .replace('Image MIME type does not match file contents.', 'نوع MIME تصویر با محتوای فایل مطابقت ندارد.')
                    .replace('Image order must include every image for this product exactly once.', 'ترتیب تصاویر باید همه تصاویر این محصول را دقیقاً یک‌بار شامل شود.')
                    .replace(' is required.', ' الزامی است.')
                    .replace(' must be a string.', ' باید متن باشد.')
                    .replace(' must be an integer.', ' باید عدد صحیح باشد.')
                    .replace(' must be at least ', ' باید حداقل ')
                    .replace(' characters.', ' کاراکتر باشد.')
                    .replace(' must not be greater than ', ' نباید بیشتر از ')
                    .replace(' selected is invalid.', ' انتخاب‌شده معتبر نیست.');
            },
        };
    }, [lang]);

    return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n(): I18nContextValue {
    const context = useContext(I18nContext);
    const [fallbackLang, setFallbackLang] = useState<Locale>('fa');

    useEffect(() => {
        if (context) {
            return;
        }

        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'fa' || stored === 'en') {
            setFallbackLang(stored);
        }
    }, [context]);

    useEffect(() => {
        if (context) {
            return;
        }

        window.localStorage.setItem(STORAGE_KEY, fallbackLang);
        document.documentElement.lang = fallbackLang;
        document.documentElement.dir = fallbackLang === 'fa' ? 'rtl' : 'ltr';
    }, [context, fallbackLang]);

    if (!context) {
        const t = (key: string, params?: Record<string, string | number>): string => {
            let text = resolveTranslation(fallbackLang, key);
            if (!params) {
                return text;
            }

            for (const [param, value] of Object.entries(params)) {
                text = text.replaceAll(`:${param}`, String(value));
            }

            return text;
        };

        return {
            lang: fallbackLang,
            dir: fallbackLang === 'fa' ? 'rtl' : 'ltr',
            isFa: fallbackLang === 'fa',
            setLang: setFallbackLang,
            t,
            enumLabel: (value) => {
                if (!value) {
                    return '—';
                }

                return resolveTranslation(fallbackLang, `enums.${value}`) !== `enums.${value}`
                    ? resolveTranslation(fallbackLang, `enums.${value}`)
                    : value;
            },
            formatCurrency: (amount, currency) => {
                if (amount === null || amount === undefined) {
                    return '—';
                }

                const locale = fallbackLang === 'fa' ? 'fa-IR' : 'en-US';
                const formatted = new Intl.NumberFormat(locale).format(amount);

                if (currency === 'IRR') {
                    return fallbackLang === 'fa'
                        ? `${formatted} ${t('common.irr')}`
                        : `${t('common.irr')} ${formatted}`;
                }

                if (currency === 'TOMAN') {
                    return fallbackLang === 'fa'
                        ? `${formatted} ${t('common.toman')}`
                        : `${t('common.toman')} ${formatted}`;
                }

                return currency ? `${formatted} ${currency}` : formatted;
            },
            formatDate: (value) => {
                if (!value) {
                    return '—';
                }

                const date = new Date(value);
                if (Number.isNaN(date.getTime())) {
                    return value;
                }

                return new Intl.DateTimeFormat(
                    fallbackLang === 'fa' ? 'fa-IR-u-ca-gregory' : 'en-US',
                    { dateStyle: 'medium', timeStyle: 'short' },
                ).format(date);
            },
            formatDateOnly: (value) => {
                if (!value) {
                    return '—';
                }

                const date = new Date(value);
                if (Number.isNaN(date.getTime())) {
                    return value;
                }

                return new Intl.DateTimeFormat(
                    fallbackLang === 'fa' ? 'fa-IR-u-ca-gregory' : 'en-US',
                    { dateStyle: 'medium' },
                ).format(date);
            },
            errorMessage: (message) => message,
        };
    }

    return context;
}
