import { useEffect, useState, type FormEvent } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ApiError, api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { useI18n } from '../i18n/I18nContext';
import type { HelpRequestPayload } from '../types';

type FormState = Omit<HelpRequestPayload, 'reward'> & { reward: string };

const emptyForm: FormState = {
    title: '',
    description: '',
    location: '',
    preferred_datetime: '',
    reward: '0',
    language: '',
};

function toDateTimeLocal(value: string): string {
    const date = new Date(value);
    const offset = date.getTimezoneOffset();
    return new Date(date.getTime() - offset * 60_000).toISOString().slice(0, 16);
}

export function HelpRequestFormPage() {
    const { id } = useParams();
    const requestId = id ? Number(id) : null;
    const editing = requestId !== null;
    const navigate = useNavigate();
    const { t } = useI18n();
    const [form, setForm] = useState<FormState>(emptyForm);
    const [loading, setLoading] = useState(editing);
    const [submitting, setSubmitting] = useState(false);
    const [loadError, setLoadError] = useState<string | null>(null);
    const [formError, setFormError] = useState<string | null>(null);
    const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});

    useEffect(() => {
        if (!editing || !requestId) return;

        const controller = new AbortController();
        let active = true;
        setLoading(true);
        api.getHelpRequest(requestId, controller.signal)
            .then((request) => {
                if (!active) return;
                if (!request.permissions.update) {
                    navigate(`/requests/${request.id}`, { replace: true });
                    return;
                }
                setForm({
                    title: request.title,
                    description: request.description,
                    location: request.location,
                    preferred_datetime: toDateTimeLocal(request.preferred_datetime),
                    reward: String(request.reward),
                    language: request.language,
                    status: request.status === 'closed' ? 'closed' : 'open',
                });
            })
            .catch((caught) => {
                if (active && caught.name !== 'CanceledError') {
                    setLoadError(caught instanceof ApiError && caught.status === 404 ? t('request_not_found') : t('load_failed'));
                }
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
            controller.abort();
        };
    }, [editing, navigate, requestId, t]);

    const setField = <K extends keyof FormState>(field: K, value: FormState[K]) => {
        setForm((current) => ({ ...current, [field]: value }));
        setFieldErrors((current) => ({ ...current, [field]: [] }));
    };

    const submit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSubmitting(true);
        setFormError(null);
        setFieldErrors({});

        const payload: HelpRequestPayload = {
            ...form,
            reward: Number(form.reward),
        };

        try {
            const request = editing && requestId
                ? await api.updateHelpRequest(requestId, payload)
                : await api.createHelpRequest(payload);
            navigate(`/requests/${request.id}`, {
                replace: true,
                state: { message: t(editing ? 'request_updated' : 'request_created') },
            });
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

    const fieldError = (field: keyof FormState) => fieldErrors[field]?.[0];
    const backPath = editing && requestId ? `/requests/${requestId}` : '/requests';

    if (loading) return <LoadingState />;
    if (loadError) return <ErrorState message={loadError} />;

    return (
        <div className="mx-auto max-w-3xl">
            <h1 className="text-2xl font-bold text-gray-900">
                {t(editing ? 'edit_help_request' : 'create_help_request')}
            </h1>

            <form onSubmit={submit} className="mt-6 space-y-5 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                {formError && (
                    <div className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        {formError}
                    </div>
                )}

                <Field label={t('title')} error={fieldError('title')}>
                    <input
                        required
                        value={form.title}
                        onChange={(event) => setField('title', event.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                </Field>

                <Field label={t('description')} error={fieldError('description')}>
                    <textarea
                        required
                        rows={6}
                        value={form.description}
                        onChange={(event) => setField('description', event.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                </Field>

                <div className="grid gap-5 sm:grid-cols-2">
                    <Field label={t('city_location')} error={fieldError('location')}>
                        <input
                            required
                            placeholder={t('city_location_placeholder')}
                            value={form.location}
                            onChange={(event) => setField('location', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        <span className="mt-1 block text-xs text-gray-500">{t('specific_location_private_note')}</span>
                    </Field>

                    <Field label={t('preferred_datetime')} error={fieldError('preferred_datetime')}>
                        <input
                            required
                            type="datetime-local"
                            value={form.preferred_datetime}
                            onChange={(event) => setField('preferred_datetime', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </Field>

                    <Field label={t('reward')} error={fieldError('reward')}>
                        <input
                            required
                            type="number"
                            min="0"
                            max="1000000"
                            value={form.reward}
                            onChange={(event) => setField('reward', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </Field>

                    <Field label={t('request_language')} error={fieldError('language')}>
                        <input
                            required
                            value={form.language}
                            onChange={(event) => setField('language', event.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </Field>
                </div>

                {editing && (
                    <Field label={t('status')} error={fieldError('status')}>
                        <select
                            value={form.status ?? 'open'}
                            onChange={(event) => setField('status', event.target.value as 'open' | 'closed')}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="open">{t('status_open')}</option>
                            <option value="closed">{t('status_closed')}</option>
                        </select>
                    </Field>
                )}

                <div className="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center">
                    <button
                        type="submit"
                        disabled={submitting}
                        className="rounded-md bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                    >
                        {submitting ? t('loading') : t('save')}
                    </button>
                    <Link to={backPath} className="text-sm font-semibold text-gray-600 hover:text-blue-700">
                        {t('cancel')}
                    </Link>
                </div>
            </form>
        </div>
    );
}

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
    return (
        <label className="block text-sm font-medium text-gray-700">
            {label}
            {children}
            {error && <span className="mt-1 block text-sm text-red-700">{error}</span>}
        </label>
    );
}
