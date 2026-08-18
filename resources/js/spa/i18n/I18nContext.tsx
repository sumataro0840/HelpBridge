import { createContext, useContext, type ReactNode } from 'react';
import type { LocaleCode } from '../types';

interface I18nValue {
    locale: LocaleCode;
    setLocale: (locale: LocaleCode) => void;
    t: (key: string, replacements?: Record<string, string | number>) => string;
    formatDate: (value: string) => string;
    formatDateTime: (value: string) => string;
    formatReward: (value: number) => string;
}

const I18nContext = createContext<I18nValue | null>(null);

const intlLocales: Record<LocaleCode, string> = {
    ja: 'ja-JP',
    en: 'en-US',
    zh_CN: 'zh-CN',
    vi: 'vi-VN',
    ko: 'ko-KR',
};

export function I18nProvider({
    locale,
    setLocale,
    children,
}: {
    locale: LocaleCode;
    setLocale: (locale: LocaleCode) => void;
    children: ReactNode;
}) {
    const translations = window.__HELPBRIDGE__.translations[locale];

    const t = (key: string, replacements: Record<string, string | number> = {}): string => {
        const value = translations[key] ?? key;
        return Object.entries(replacements).reduce(
            (translated, [name, replacement]) => translated.replaceAll(`:${name}`, String(replacement)),
            value,
        );
    };

    const formatDateTime = (value: string): string => new Intl.DateTimeFormat(intlLocales[locale], {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));

    const formatDate = (value: string): string => new Intl.DateTimeFormat(intlLocales[locale], {
        dateStyle: 'medium',
    }).format(new Date(value));

    const formatReward = (value: number): string => new Intl.NumberFormat(intlLocales[locale], {
        style: 'currency',
        currency: 'JPY',
        maximumFractionDigits: 0,
    }).format(value);

    return (
        <I18nContext.Provider value={{ locale, setLocale, t, formatDate, formatDateTime, formatReward }}>
            {children}
        </I18nContext.Provider>
    );
}

export function useI18n(): I18nValue {
    const context = useContext(I18nContext);
    if (!context) {
        throw new Error('useI18n must be used inside I18nProvider.');
    }
    return context;
}
