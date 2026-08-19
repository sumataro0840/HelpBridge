import { useState, type FormEvent } from 'react';
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom';
import { ApiError } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import type { LocaleCode } from '../types';

export function LoginPage() {
    const { user, initializing, login } = useAuth();
    const { locale, setLocale, t } = useI18n();
    const navigate = useNavigate();
    const location = useLocation();
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);

    if (!initializing && user) {
        return <Navigate to="/requests" replace />;
    }

    const submit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSubmitting(true);
        setError(null);

        try {
            await login(email, password);
            const destination = (location.state as { from?: string } | null)?.from ?? '/requests';
            navigate(destination, { replace: true });
        } catch (caught) {
            setError(caught instanceof ApiError && caught.status === 422 ? t('login_failed') : t('unexpected_error'));
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <main className="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-12">
            <div className="w-full max-w-md rounded-xl border border-gray-200 bg-white p-8 shadow-sm">
                <div className="mb-8 flex items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-blue-700">{window.__HELPBRIDGE__.appName}</h1>
                        <p className="mt-2 text-sm text-gray-600">{t('app_tagline')}</p>
                    </div>
                    <select
                        aria-label={t('preferred_locale')}
                        value={locale}
                        onChange={(event) => setLocale(event.target.value as LocaleCode)}
                        className="rounded-md border-gray-300 py-2 text-sm"
                    >
                        {Object.entries(window.__HELPBRIDGE__.locales).map(([code, label]) => (
                            <option key={code} value={code}>{label}</option>
                        ))}
                    </select>
                </div>

                <h2 className="text-xl font-semibold text-gray-900">{t('sign_in')}</h2>
                <p className="mt-2 text-sm text-gray-600">{t('sign_in_description')}</p>

                {error && (
                    <div className="mt-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        {error}
                    </div>
                )}

                <form onSubmit={submit} className="mt-6 space-y-5">
                    <div>
                        <label htmlFor="email" className="block text-sm font-medium text-gray-700">{t('email')}</label>
                        <input
                            id="email"
                            type="email"
                            autoComplete="email"
                            required
                            value={email}
                            onChange={(event) => setEmail(event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </div>
                    <div>
                        <label htmlFor="password" className="block text-sm font-medium text-gray-700">{t('password')}</label>
                        <input
                            id="password"
                            type="password"
                            autoComplete="current-password"
                            required
                            value={password}
                            onChange={(event) => setPassword(event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={submitting}
                        className="w-full rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {submitting ? t('loading') : t('sign_in')}
                    </button>
                </form>

                <div className="mt-5 flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-gray-600">
                        {t('need_account')}{' '}
                        <Link to="/register" className="font-semibold text-blue-700 hover:text-blue-800">{t('register')}</Link>
                    </p>
                    <a href="/forgot-password" className="text-gray-600 underline hover:text-blue-700">
                        {t('forgot_password')}
                    </a>
                </div>
            </div>
        </main>
    );
}
