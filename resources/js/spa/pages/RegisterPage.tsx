import { useState, type FormEvent } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { ApiError } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import type { LocaleCode, RegistrationPayload } from '../types';

export function RegisterPage() {
    const { user, initializing, register } = useAuth();
    const { locale, setLocale, t } = useI18n();
    const navigate = useNavigate();
    const [form, setForm] = useState<Omit<RegistrationPayload, 'preferred_locale'>>({
        name: '',
        uid: '',
        email: '',
        password: '',
        password_confirmation: '',
        bio: '',
    });
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});

    if (!initializing && user) {
        return <Navigate to="/requests" replace />;
    }

    const setField = (field: keyof typeof form, value: string) => {
        setForm((current) => ({ ...current, [field]: value }));
        setFieldErrors((current) => ({ ...current, [field]: [] }));
    };

    const submit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSubmitting(true);
        setError(null);
        setFieldErrors({});

        try {
            await register({ ...form, preferred_locale: locale });
            navigate('/requests', { replace: true });
        } catch (caught) {
            if (caught instanceof ApiError && caught.status === 422) {
                setFieldErrors(caught.fields);
                setError(t('validation_failed'));
            } else {
                setError(t('unexpected_error'));
            }
        } finally {
            setSubmitting(false);
        }
    };

    const fieldError = (field: keyof typeof form) => fieldErrors[field]?.[0];

    return (
        <main className="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-12">
            <div className="w-full max-w-lg rounded-xl border border-gray-200 bg-white p-8 shadow-sm">
                <div className="mb-8 flex items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-blue-700">{window.__HELPBRIDGE__.appName}</h1>
                        <p className="mt-2 text-sm text-gray-600">{t('register_description')}</p>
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

                <h2 className="text-xl font-semibold text-gray-900">{t('register')}</h2>

                {error && (
                    <div className="mt-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        {error}
                    </div>
                )}

                <form onSubmit={submit} className="mt-6 grid gap-5 sm:grid-cols-2">
                    <RegistrationField label={t('name')} error={fieldError('name')}>
                        <input
                            required
                            autoComplete="name"
                            value={form.name}
                            onChange={(event) => setField('name', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </RegistrationField>

                    <RegistrationField label={t('uid')} error={fieldError('uid')}>
                        <input
                            required
                            minLength={3}
                            maxLength={40}
                            autoComplete="username"
                            value={form.uid}
                            onChange={(event) => setField('uid', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        <span className="mt-1 block text-xs text-gray-500">{t('uid_help')}</span>
                    </RegistrationField>

                    <div className="sm:col-span-2">
                        <RegistrationField label={t('email')} error={fieldError('email')}>
                            <input
                                required
                                type="email"
                                autoComplete="email"
                                value={form.email}
                                onChange={(event) => setField('email', event.target.value.toLowerCase())}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            />
                        </RegistrationField>
                    </div>

                    <RegistrationField label={t('password')} error={fieldError('password')}>
                        <input
                            required
                            minLength={8}
                            type="password"
                            autoComplete="new-password"
                            value={form.password}
                            onChange={(event) => setField('password', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        <span className="mt-1 block text-xs text-gray-500">{t('password_help')}</span>
                    </RegistrationField>

                    <RegistrationField label={t('confirm_password')} error={fieldError('password_confirmation')}>
                        <input
                            required
                            minLength={8}
                            type="password"
                            autoComplete="new-password"
                            value={form.password_confirmation}
                            onChange={(event) => setField('password_confirmation', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </RegistrationField>

                    <div className="sm:col-span-2">
                        <RegistrationField label={t('bio')} error={fieldError('bio')}>
                            <textarea
                                rows={3}
                                value={form.bio}
                                onChange={(event) => setField('bio', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            />
                        </RegistrationField>
                    </div>

                    <div className="flex flex-col gap-3 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-gray-600">
                            {t('already_registered')}{' '}
                            <Link to="/login" className="font-semibold text-blue-700 hover:text-blue-800">{t('sign_in')}</Link>
                        </p>
                        <button
                            type="submit"
                            disabled={submitting}
                            className="rounded-md bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                        >
                            {submitting ? t('loading') : t('register')}
                        </button>
                    </div>
                </form>
            </div>
        </main>
    );
}

function RegistrationField({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
    return (
        <label className="block text-sm font-medium text-gray-700">
            {label}
            {children}
            {error && <span className="mt-1 block text-sm text-red-700">{error}</span>}
        </label>
    );
}
