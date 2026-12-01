import { useSyncExternalStore } from 'react';

export type ResolvedAppearance = 'light' | 'dark';
export type Appearance = ResolvedAppearance | 'system';

export const ACCENTS = [
    'neutral',
    'blue',
    'green',
    'violet',
    'rose',
    'orange',
    'teal',
    'amber',
] as const;

export type Accent = (typeof ACCENTS)[number];

export type UseAppearanceReturn = {
    readonly appearance: Appearance;
    readonly resolvedAppearance: ResolvedAppearance;
    readonly updateAppearance: (mode: Appearance) => void;
    readonly accent: Accent;
    readonly updateAccent: (next: Accent) => void;
};

const listeners = new Set<() => void>();
let currentAppearance: Appearance = 'system';
let currentAccent: Accent = 'neutral';

const prefersDark = (): boolean => {
    if (typeof window === 'undefined') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
};

const setCookie = (name: string, value: string, days = 365): void => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = days * 24 * 60 * 60;
    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const isAccent = (value: string | null): value is Accent => {
    return value !== null && (ACCENTS as readonly string[]).includes(value);
};

const getStoredAppearance = (): Appearance => {
    if (typeof window === 'undefined') {
        return 'system';
    }

    return (localStorage.getItem('appearance') as Appearance) || 'system';
};

const getStoredAccent = (): Accent => {
    if (typeof window === 'undefined') {
        return 'neutral';
    }

    const stored = localStorage.getItem('accent');

    return isAccent(stored) ? stored : 'neutral';
};

const isDarkMode = (appearance: Appearance): boolean => {
    return appearance === 'dark' || (appearance === 'system' && prefersDark());
};

const applyTheme = (appearance: Appearance): void => {
    if (typeof document === 'undefined') {
        return;
    }

    const isDark = isDarkMode(appearance);

    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
};

const applyAccent = (accent: Accent): void => {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.dataset.accent = accent;
};

const subscribe = (callback: () => void) => {
    listeners.add(callback);

    return () => listeners.delete(callback);
};

const notify = (): void => listeners.forEach((listener) => listener());

const mediaQuery = (): MediaQueryList | null => {
    if (typeof window === 'undefined') {
        return null;
    }

    return window.matchMedia('(prefers-color-scheme: dark)');
};

const handleSystemThemeChange = (): void => applyTheme(currentAppearance);

export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    if (!localStorage.getItem('appearance')) {
        localStorage.setItem('appearance', 'system');
        setCookie('appearance', 'system');
    }

    if (!localStorage.getItem('accent')) {
        localStorage.setItem('accent', 'neutral');
        setCookie('accent', 'neutral');
    }

    currentAppearance = getStoredAppearance();
    currentAccent = getStoredAccent();
    applyTheme(currentAppearance);
    applyAccent(currentAccent);

    mediaQuery()?.addEventListener('change', handleSystemThemeChange);
}

export function useAppearance(): UseAppearanceReturn {
    const appearance: Appearance = useSyncExternalStore(
        subscribe,
        () => currentAppearance,
        () => 'system',
    );

    const accent: Accent = useSyncExternalStore(
        subscribe,
        () => currentAccent,
        () => 'neutral',
    );

    const resolvedAppearance: ResolvedAppearance = isDarkMode(appearance)
        ? 'dark'
        : 'light';

    const updateAppearance = (mode: Appearance): void => {
        currentAppearance = mode;

        localStorage.setItem('appearance', mode);
        setCookie('appearance', mode);

        applyTheme(mode);
        notify();
    };

    const updateAccent = (next: Accent): void => {
        currentAccent = next;

        localStorage.setItem('accent', next);
        setCookie('accent', next);

        applyAccent(next);
        notify();
    };

    return {
        appearance,
        resolvedAppearance,
        updateAppearance,
        accent,
        updateAccent,
    } as const;
}
