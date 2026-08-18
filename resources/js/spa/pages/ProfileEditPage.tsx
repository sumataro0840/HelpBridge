import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { ApiError, api } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { useI18n } from '../i18n/I18nContext';
import type { LocaleCode, ProfileOptions, ProfileUpdatePayload, User } from '../types';

const socialServices = ['x', 'instagram', 'facebook', 'linkedin'] as const;

function profileForm(user: User): ProfileUpdatePayload {
    return {
        name: user.name,
        uid: user.uid,
        email: user.email,
        preferred_locale: user.preferred_locale ?? 'ja',
        residence_prefecture: user.residence_prefecture ?? '',
        languages: user.languages,
        bio: user.bio ?? '',
        social_links: Object.fromEntries(socialServices.map((service) => [service, user.social_links[service] ?? ''])),
    };
}

export function ProfileEditPage() {
    const { refreshUser } = useAuth();
    const { setLocale, t } = useI18n();
    const [form, setForm] = useState<ProfileUpdatePayload | null>(null);
    const [options, setOptions] = useState<ProfileOptions | null>(null);
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [loadError, setLoadError] = useState(false);
    const [formError, setFormError] = useState<string | null>(null);
    const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});
    const [saved, setSaved] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);
    const [avatar, setAvatar] = useState<File | null>(null);
    const [header, setHeader] = useState<File | null>(null);

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setLoadError(false);

        api.getCurrentProfile(controller.signal)
            .then((response) => {
                if (!active) return;
                setForm(profileForm(response.data));
                setOptions(response.options);
            })
            .catch((error) => {
                if (active && error.name !== 'CanceledError') setLoadError(true);
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
            controller.abort();
        };
    }, [reloadKey]);

    const setField = <K extends keyof ProfileUpdatePayload>(field: K, value: ProfileUpdatePayload[K]) => {
        setForm((current) => current ? { ...current, [field]: value } : current);
        setFieldErrors((current) => ({ ...current, [field]: [] }));
        setSaved(false);
    };

    const toggleLanguage = (language: string) => {
        if (!form) return;
        const languages = form.languages.includes(language)
            ? form.languages.filter((selected) => selected !== language)
            : [...form.languages, language];
        setField('languages', languages);
    };

    const setSocialLink = (service: string, value: string) => {
        if (!form) return;
        setField('social_links', { ...form.social_links, [service]: value });
        setFieldErrors((current) => ({ ...current, [`social_links.${service}`]: [] }));
    };

    const submit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!form) return;
        setSubmitting(true);
        setSaved(false);
        setFormError(null);
        setFieldErrors({});

        try {
            const response = await api.updateCurrentProfile(form, avatar, header);
            setForm(profileForm(response.data));
            setOptions(response.options);
            setLocale(response.data.preferred_locale ?? form.preferred_locale);
            await refreshUser();
            setSaved(true);
            setAvatar(null);
            setHeader(null);
        } catch (caught) {
            if (caught instanceof ApiError && caught.status === 422) {
                setFieldErrors(caught.fields);
                setFormError(t('validation_failed'));
            } else {
                setFormError(t('unexpected_error'));
            }
        } finally {
            setSubmitting(false);
        }
    };

    const fieldError = (field: string) => fieldErrors[field]?.[0];
    const languageError = fieldError('languages')
        ?? Object.entries(fieldErrors).find(([field]) => field.startsWith('languages.'))?.[1][0];

    if (loading) return <LoadingState />;
    if (loadError || !form || !options) return <ErrorState retry={() => setReloadKey((key) => key + 1)} />;

    return (
        <div className="mx-auto max-w-3xl">
            <h1 className="text-2xl font-bold text-gray-900">{t('edit_profile')}</h1>
            <p className="mt-1 text-sm text-gray-600">{t('profile_description')}</p>

            <form onSubmit={submit} className="mt-6 space-y-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                {formError && (
                    <div className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        {formError}
                    </div>
                )}
                {saved && (
                    <div className="rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status">
                        {t('profile_updated')}
                    </div>
                )}

                <div className="grid gap-5 sm:grid-cols-2">
                    <ProfileField label={t('name')} error={fieldError('name')}>
                        <input
                            required
                            autoComplete="name"
                            value={form.name}
                            onChange={(event) => setField('name', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </ProfileField>

                    <ProfileField label={t('uid')} error={fieldError('uid')}>
                        <input
                            required
                            minLength={3}
                            maxLength={40}
                            value={form.uid}
                            onChange={(event) => setField('uid', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        <span className="mt-1 block text-xs text-gray-500">{t('uid_help')}</span>
                    </ProfileField>
                </div>

                <ProfileField label={t('email')} error={fieldError('email')}>
                    <input
                        required
                        type="email"
                        autoComplete="email"
                        value={form.email}
                        onChange={(event) => setField('email', event.target.value.toLowerCase())}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <span className="mt-1 block text-xs text-gray-500">{t('email_private_note')}</span>
                </ProfileField>

                <div className="grid gap-5 sm:grid-cols-2">
                    <ProfileField label={t('preferred_locale')} error={fieldError('preferred_locale')}>
                        <select
                            value={form.preferred_locale}
                            onChange={(event) => setField('preferred_locale', event.target.value as LocaleCode)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            {Object.entries(options.locales).map(([locale, label]) => (
                                <option key={locale} value={locale}>{label}</option>
                            ))}
                        </select>
                    </ProfileField>

                    <ProfileField label={t('residence_prefecture')} error={fieldError('residence_prefecture')}>
                        <select
                            value={form.residence_prefecture}
                            onChange={(event) => setField('residence_prefecture', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">{t('select_prefecture')}</option>
                            {options.prefectures.map((prefecture) => (
                                <option key={prefecture} value={prefecture}>{prefecture}</option>
                            ))}
                        </select>
                    </ProfileField>
                </div>

                <fieldset>
                    <legend className="text-sm font-medium text-gray-700">{t('supported_languages')}</legend>
                    <div className="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        {options.languages.map((language) => (
                            <label key={language} className="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={form.languages.includes(language)}
                                    onChange={() => toggleLanguage(language)}
                                    className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <span>{language}</span>
                            </label>
                        ))}
                    </div>
                    {languageError && <p className="mt-1 text-sm text-red-700">{languageError}</p>}
                </fieldset>

                <ProfileField label={t('bio')} error={fieldError('bio')}>
                    <textarea
                        rows={5}
                        value={form.bio}
                        onChange={(event) => setField('bio', event.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                </ProfileField>

                <div className="grid gap-5 sm:grid-cols-2">
                    <ProfileField label={t('profile_avatar')} error={fieldError('avatar')}>
                        <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setAvatar(event.target.files?.[0] ?? null)} className="mt-1 block w-full text-sm text-gray-600" />
                    </ProfileField>
                    <ProfileField label={t('profile_header')} error={fieldError('header')}>
                        <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setHeader(event.target.files?.[0] ?? null)} className="mt-1 block w-full text-sm text-gray-600" />
                    </ProfileField>
                </div>

                <fieldset>
                    <legend className="text-sm font-medium text-gray-700">{t('social_links')}</legend>
                    <div className="mt-3 grid gap-4 sm:grid-cols-2">
                        {socialServices.map((service) => (
                            <ProfileField key={service} label={service === 'x' ? 'X' : service[0].toUpperCase() + service.slice(1)} error={fieldError(`social_links.${service}`)}>
                                <input
                                    type="url"
                                    placeholder={`https://example.com/${service}`}
                                    value={form.social_links[service] ?? ''}
                                    onChange={(event) => setSocialLink(service, event.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                            </ProfileField>
                        ))}
                    </div>
                </fieldset>

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <button
                        type="submit"
                        disabled={submitting}
                        className="rounded-md bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                    >
                        {submitting ? t('loading') : t('save')}
                    </button>
                    <Link to={`/profiles/${encodeURIComponent(form.uid)}`} className="text-sm font-semibold text-gray-600 hover:text-blue-700">
                        {t('cancel')}
                    </Link>
                </div>
            </form>
        </div>
    );
}

function ProfileField({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <label className="block text-sm font-medium text-gray-700">
            {label}
            {children}
            {error && <span className="mt-1 block text-sm text-red-700">{error}</span>}
        </label>
    );
}
