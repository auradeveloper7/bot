import {
    createContext,
    PropsWithChildren,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useState,
} from 'react';

export type ThemeMode = 'light' | 'dark';
export type ResolvedTheme = ThemeMode;

const STORAGE_KEY = 'aura.ui.theme';

type ThemeContextValue = {
    theme: ThemeMode;
    resolvedTheme: ResolvedTheme;
    setTheme: (theme: ThemeMode) => void;
};

const ThemeContext = createContext<ThemeContextValue | null>(null);

function getSystemTheme(): ThemeMode {
    if (typeof window === 'undefined' || !window.matchMedia) {
        return 'light';
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches
        ? 'dark'
        : 'light';
}

function readStoredTheme(): ThemeMode | null {
    const stored = window.localStorage.getItem(STORAGE_KEY);
    return stored === 'light' || stored === 'dark' ? stored : null;
}

function applyResolvedTheme(resolved: ResolvedTheme): void {
    const root = document.documentElement;
    root.classList.toggle('dark', resolved === 'dark');
    root.dataset.theme = resolved;
}

export function ThemeProvider({ children }: PropsWithChildren) {
    const [hasManualChoice, setHasManualChoice] = useState(() => {
        if (typeof window === 'undefined') {
            return false;
        }

        return readStoredTheme() !== null;
    });

    const [theme, setThemeState] = useState<ThemeMode>(() => {
        if (typeof window === 'undefined') {
            return 'light';
        }

        return readStoredTheme() ?? getSystemTheme();
    });

    useEffect(() => {
        applyResolvedTheme(theme);

        if (hasManualChoice) {
            window.localStorage.setItem(STORAGE_KEY, theme);
        }
    }, [theme, hasManualChoice]);

    useEffect(() => {
        if (hasManualChoice) {
            return;
        }

        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const onChange = () => {
            setThemeState(getSystemTheme());
        };

        media.addEventListener('change', onChange);
        return () => media.removeEventListener('change', onChange);
    }, [hasManualChoice]);

    const setTheme = useCallback((next: ThemeMode) => {
        setHasManualChoice(true);
        setThemeState(next);
        window.localStorage.setItem(STORAGE_KEY, next);
        applyResolvedTheme(next);
    }, []);

    const value = useMemo(
        () => ({
            theme,
            resolvedTheme: theme,
            setTheme,
        }),
        [theme, setTheme],
    );

    return (
        <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>
    );
}

export function useTheme(): ThemeContextValue {
    const context = useContext(ThemeContext);
    if (!context) {
        throw new Error('useTheme must be used within ThemeProvider');
    }
    return context;
}
