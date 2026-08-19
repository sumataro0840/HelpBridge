import { useEffect, useState, type FormEvent } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ApiError, api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { MessageThread } from '../components/MessageThread';
import { useI18n } from '../i18n/I18nContext';
import type { ApplicationChatResponse, Message } from '../types';

export function ApplicationChatPage() {
    const { id } = useParams();
    const applicationId = Number(id);
    const { t } = useI18n();
    const [result, setResult] = useState<ApplicationChatResponse | null>(null);
    const [page, setPage] = useState(1);
    const [body, setBody] = useState('');
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [messageKey, setMessageKey] = useState<string | null>(null);
    const [reloadKey, setReloadKey] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setError(null);

        api.getApplicationChat(applicationId, page, controller.signal)
            .then((response) => {
                if (active) setResult(response);
            })
            .catch((caught) => {
                if (active && caught.name !== 'CanceledError') setError(t('load_failed'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
            controller.abort();
        };
    }, [applicationId, page, reloadKey, t]);

    const submit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSubmitting(true);
        setError(null);
        try {
            const message = await api.createApplicationMessage(applicationId, { body });
            setResult((current) => current ? {
                ...current,
                data: [...current.data, message],
                meta: { ...current.meta, total: current.meta.total + 1 },
            } : current);
            setBody('');
            setMessageKey('message_sent');
        } catch (caught) {
            setError(caught instanceof ApiError && caught.status === 422 ? t('validation_failed') : t('unexpected_error'));
        } finally {
            setSubmitting(false);
        }
    };

    const update = async (message: Message, nextBody: string) => {
        try {
            const updated = await api.updateMessage(message.id, { body: nextBody });
            setResult((current) => current ? { ...current, data: current.data.map((item) => item.id === updated.id ? updated : item) } : current);
            setMessageKey('message_updated');
        } catch {
            setError(t('unexpected_error'));
            throw new Error('Message update failed.');
        }
    };

    const remove = async (message: Message) => {
        try {
            await api.deleteMessage(message.id);
            setResult((current) => current ? {
                ...current,
                data: current.data.filter((item) => item.id !== message.id),
                meta: { ...current.meta, total: Math.max(0, current.meta.total - 1) },
            } : current);
            setMessageKey('message_deleted');
        } catch {
            setError(t('unexpected_error'));
            throw new Error('Message deletion failed.');
        }
    };

    if (loading && !result) return <LoadingState />;
    if (error && !result) return <ErrorState message={error} retry={() => setReloadKey((key) => key + 1)} />;
    if (!result) return <ErrorState />;

    return (
        <div className="mx-auto max-w-4xl">
            <Link to={`/requests/${result.help_request.id}`} className="text-sm font-semibold text-blue-700 hover:text-blue-800">← {t('request_details')}</Link>

            <div className="mt-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <h1 className="text-xl font-bold text-gray-900">{t('private_chat')}</h1>
                <p className="mt-1 font-semibold text-blue-700">{result.help_request.title}</p>
                <p className="mt-2 text-sm text-gray-600">
                    {t('private_chat_between', {
                        requester: result.help_request.requester?.name ?? t('not_set'),
                        helper: result.application.helper?.name ?? t('not_set'),
                    })}
                </p>
                <p className="mt-3 rounded-md bg-blue-50 px-4 py-3 text-sm text-blue-800">{t('private_place_note')}</p>
            </div>

            {(messageKey || error) && (
                <div className={`mt-5 rounded-md border px-4 py-3 text-sm ${error ? 'border-red-200 bg-red-50 text-red-800' : 'border-blue-200 bg-blue-50 text-blue-800'}`}>
                    {error ?? (messageKey ? t(messageKey) : '')}
                </div>
            )}

            <div className="mt-5">
                <MessageThread messages={result.data} onUpdate={update} onDelete={remove} />
            </div>

            {result.meta.last_page > 1 && (
                <nav className="mt-5 flex items-center justify-between">
                    <button type="button" disabled={page <= 1 || loading} onClick={() => setPage((value) => value - 1)} className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50">{t('previous')}</button>
                    <span className="text-sm text-gray-600">{t('page_summary', { current: result.meta.current_page, last: result.meta.last_page })}</span>
                    <button type="button" disabled={page >= result.meta.last_page || loading} onClick={() => setPage((value) => value + 1)} className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50">{t('next')}</button>
                </nav>
            )}

            <form onSubmit={submit} className="mt-6 rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <label className="block text-sm font-medium text-gray-700">
                    {t('body')}
                    <textarea required rows={4} value={body} onChange={(event) => setBody(event.target.value)} className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </label>
                <button type="submit" disabled={submitting} className="mt-4 rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    {submitting ? t('loading') : t('send')}
                </button>
            </form>
        </div>
    );
}
