import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.tsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: [
                    'Vazirmatn',
                    'Figtree',
                    ...defaultTheme.fontFamily.sans,
                ],
            },
            colors: {
                public: {
                    bg: 'var(--public-bg)',
                    elevated: 'var(--public-bg-elevated)',
                    fg: 'var(--public-fg)',
                    muted: 'var(--public-fg-muted)',
                    border: 'var(--public-border)',
                    'border-strong': 'var(--public-border-strong)',
                    primary: 'var(--public-primary)',
                    'primary-hover': 'var(--public-primary-hover)',
                    'primary-fg': 'var(--public-primary-fg)',
                    soft: 'var(--public-primary-soft)',
                    'soft-fg': 'var(--public-primary-soft-fg)',
                    success: 'var(--public-success)',
                    'success-soft': 'var(--public-success-soft)',
                    danger: 'var(--public-danger)',
                    'danger-soft': 'var(--public-danger-soft)',
                    ring: 'var(--public-ring)',
                    hero: 'var(--public-hero-bg)',
                    'hero-fg': 'var(--public-hero-fg)',
                    'hero-muted': 'var(--public-hero-muted)',
                    overlay: 'var(--public-overlay)',
                },
            },
            boxShadow: {
                public: 'var(--public-shadow)',
                'public-sm': 'var(--public-shadow-sm)',
            },
            borderRadius: {
                public: '1rem',
            },
        },
    },

    plugins: [forms],
};
