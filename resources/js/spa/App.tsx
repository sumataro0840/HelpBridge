import { useCallback, useEffect, useState } from 'react';
import { BrowserRouter, Navigate, Route, Routes, useLocation } from 'react-router-dom';
import { api } from './api/client';
import { ApplicationChatPage } from './pages/ApplicationChatPage';
import { ApplicationsPage } from './pages/ApplicationsPage';
import { AuthProvider, useAuth } from './auth/AuthContext';
import { AppLayout } from './components/AppLayout';
import { LoadingState } from './components/AsyncState';
import { I18nProvider } from './i18n/I18nContext';
import { HelpRequestDetailPage } from './pages/HelpRequestDetailPage';
import { HelpRequestFormPage } from './pages/HelpRequestFormPage';
import { HelpRequestListPage } from './pages/HelpRequestListPage';
import { LoginPage } from './pages/LoginPage';
import { ProfileDetailPage } from './pages/ProfileDetailPage';
import { ProfileEditPage } from './pages/ProfileEditPage';
import { ProfileListPage } from './pages/ProfileListPage';
import { RegisterPage } from './pages/RegisterPage';
import type { LocaleCode } from './types';

const LOCALE_KEY = 'helpbridge.locale';

function initialLocale(): LocaleCode {
    const stored = window.localStorage.getItem(LOCALE_KEY);
    if (stored && stored in window.__HELPBRIDGE__.locales) {
        return stored as LocaleCode;
    }
    return window.__HELPBRIDGE__.defaultLocale;
}

function ProtectedLayout() {
    const { user, initializing } = useAuth();
    const location = useLocation();

    if (initializing) return <div className="mx-auto max-w-3xl px-4 py-12"><LoadingState /></div>;
    if (!user) return <Navigate to="/login" replace state={{ from: location.pathname + location.search }} />;

    return <AppLayout />;
}

export default function App() {
    const [locale, setLocaleState] = useState<LocaleCode>(initialLocale);

    const setLocale = useCallback((nextLocale: LocaleCode) => {
        if (!(nextLocale in window.__HELPBRIDGE__.locales)) return;
        window.localStorage.setItem(LOCALE_KEY, nextLocale);
        document.documentElement.lang = nextLocale.replace('_', '-');
        api.setLocale(nextLocale);
        setLocaleState(nextLocale);
    }, []);

    useEffect(() => {
        document.documentElement.lang = locale.replace('_', '-');
        api.setLocale(locale);
    }, [locale]);

    return (
        <I18nProvider locale={locale} setLocale={setLocale}>
            <AuthProvider onPreferredLocale={setLocale}>
                <BrowserRouter basename="/app">
                    <Routes>
                        <Route path="/login" element={<LoginPage />} />
                        <Route path="/register" element={<RegisterPage />} />
                        <Route element={<ProtectedLayout />}>
                            <Route path="/requests" element={<HelpRequestListPage />} />
                            <Route path="/requests/new" element={<HelpRequestFormPage />} />
                            <Route path="/requests/:id" element={<HelpRequestDetailPage />} />
                            <Route path="/requests/:id/edit" element={<HelpRequestFormPage />} />
                            <Route path="/requests/:id/applications" element={<ApplicationsPage />} />
                            <Route path="/applications/:id/messages" element={<ApplicationChatPage />} />
                            <Route path="/profiles" element={<ProfileListPage />} />
                            <Route path="/profiles/:uid" element={<ProfileDetailPage />} />
                            <Route path="/profile/edit" element={<ProfileEditPage />} />
                        </Route>
                        <Route path="*" element={<Navigate to="/requests" replace />} />
                    </Routes>
                </BrowserRouter>
            </AuthProvider>
        </I18nProvider>
    );
}
