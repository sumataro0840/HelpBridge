import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { useI18n } from '../i18n/I18nContext';
import type { Application, HelpRequest, PaginatedResponse } from '../types';

export function ApplicationsPage() {
    const { id } = useParams();
    const helpRequestId = Number(id);
    const { t, formatDateTime } = useI18n();
    const [request, setRequest] = useState<HelpRequest | null>(null);
    const [result, setResult] = useState<PaginatedResponse<Application> | null>(null);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [messageKey, setMessageKey] = useState<string | null>(null);
    const [actingId, setActingId] = useState<number | null>(null);
    const [reloadKey, setReloadKey] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setError(null);

        Promise.all([
            api.getHelpRequest(helpRequestId, controller.signal),
            api.listApplications(helpRequestId, page, controller.signal),
        ])
            .then(([helpRequest, applications]) => {
                if (!active) return;
                setRequest(helpRequest);
                setResult(applications);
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
    }, [helpRequestId, page, reloadKey, t]);

    const accept = async (application: Application) => {
        if (!window.confirm(t('confirm_accept_application'))) return;
        setActingId(application.id);
        setError(null);
        try {
            await api.acceptApplication(application.id);
            setMessageKey('application_accepted');
            setReloadKey((key) => key + 1);
        } catch {
            setError(t('unexpected_error'));
        } finally {
            setActingId(null);
        }
    };

    if (loading && !result) return <LoadingState />;
    if (error && !result) return <ErrorState message={error} retry={() => setReloadKey((key) => key + 1)} />;
    if (!request || !result) return <ErrorState />;

    return (
        <div className="mx-auto max-w-5xl">
            <Link to={`/requests/${request.id}`} className="text-sm font-semibold text-blue-700 hover:text-blue-800">
                ← {t('request_details')}
            </Link>
            <div className="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">{t('applications')}</h1>
                    <p className="mt-1 text-gray-600">{request.title}</p>
                </div>
            </div>

            {(messageKey || error) && (
                <div className={`mt-5 rounded-md border px-4 py-3 text-sm ${error ? 'border-red-200 bg-red-50 text-red-800' : 'border-blue-200 bg-blue-50 text-blue-800'}`}>
                    {error ?? (messageKey ? t(messageKey) : '')}
                </div>
            )}

            <div className="mt-6 grid gap-4">
                {result.data.map((application) => (
                    <article key={application.id} className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <Link to={`/profiles/${encodeURIComponent(application.helper?.uid ?? '')}`} className="font-semibold text-blue-700 hover:text-blue-800">
                                    {application.helper?.name ?? t('not_set')}
                                </Link>
                                <p className="mt-1 text-sm text-gray-600">{application.helper?.languages.join(', ') || t('not_set')}</p>
                                <p className="mt-4 whitespace-pre-line text-gray-700">{application.comment}</p>
                                <p className="mt-3 text-xs text-gray-500">{formatDateTime(application.created_at)}</p>
                            </div>
                            <span className="w-fit rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                                {t(`application_status_${application.status}`)}
                            </span>
                        </div>

                        <div className="mt-4 flex flex-col gap-3 sm:flex-row">
                            {application.permissions.view_messages && (
                                <Link to={`/applications/${application.id}/messages`} className="rounded-md border border-blue-200 px-4 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">
                                    {t('chat')}
                                </Link>
                            )}
                            {application.permissions.accept && (
                                <button
                                    type="button"
                                    disabled={actingId === application.id}
                                    onClick={() => void accept(application)}
                                    className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                                >
                                    {t('accept_application')}
                                </button>
                            )}
                        </div>
                    </article>
                ))}
                {result.data.length === 0 && (
                    <div className="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600 shadow-sm">
                        {t('no_applications')}
                    </div>
                )}
            </div>

            {result.meta.last_page > 1 && (
                <nav className="mt-6 flex items-center justify-between">
                    <button type="button" disabled={page <= 1 || loading} onClick={() => setPage((value) => value - 1)} className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50">{t('previous')}</button>
                    <span className="text-sm text-gray-600">{t('page_summary', { current: result.meta.current_page, last: result.meta.last_page })}</span>
                    <button type="button" disabled={page >= result.meta.last_page || loading} onClick={() => setPage((value) => value + 1)} className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50">{t('next')}</button>
                </nav>
            )}
        </div>
    );
}
