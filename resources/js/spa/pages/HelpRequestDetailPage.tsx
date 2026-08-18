import { useEffect, useState, type FormEvent } from 'react';
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom';
import { ApiError, api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { PublicMessagesSection } from '../components/PublicMessagesSection';
import { ReviewSection } from '../components/ReviewSection';
import { StatusBadge } from '../components/StatusBadge';
import { useI18n } from '../i18n/I18nContext';
import type { HelpRequest } from '../types';

export function HelpRequestDetailPage() {
    const { id } = useParams();
    const requestId = Number(id);
    const navigate = useNavigate();
    const locationState = useLocation().state as { message?: string } | null;
    const { t, formatDateTime, formatReward } = useI18n();
    const [request, setRequest] = useState<HelpRequest | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [acting, setActing] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);
    const [message, setMessage] = useState(locationState?.message ?? null);
    const [applicationComment, setApplicationComment] = useState('');

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setError(null);

        if (!Number.isInteger(requestId) || requestId < 1) {
            setError(t('request_not_found'));
            setLoading(false);
            return () => controller.abort();
        }

        api.getHelpRequest(requestId, controller.signal)
            .then((response) => {
                if (active) setRequest(response);
            })
            .catch((caught) => {
                if (!active || caught.name === 'CanceledError') return;
                setError(caught instanceof ApiError && caught.status === 404 ? t('request_not_found') : t('load_failed'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
            controller.abort();
        };
    }, [requestId, reloadKey, t]);

    const deleteRequest = async () => {
        if (!request || !window.confirm(t('confirm_delete'))) return;
        setActing(true);
        setError(null);
        try {
            await api.deleteHelpRequest(request.id);
            navigate('/requests', { replace: true, state: { message: t('request_deleted') } });
        } catch {
            setError(t('unexpected_error'));
            setActing(false);
        }
    };

    const completeRequest = async () => {
        if (!request || !window.confirm(t('confirm_complete'))) return;
        setActing(true);
        setError(null);
        try {
            const completed = await api.completeHelpRequest(request.id);
            setRequest(completed);
            setMessage(t('request_completed'));
        } catch {
            setError(t('unexpected_error'));
        } finally {
            setActing(false);
        }
    };

    const apply = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!request) return;
        setActing(true);
        setError(null);
        try {
            const application = await api.apply(request.id, applicationComment);
            setRequest({
                ...request,
                current_user_application: application,
                permissions: { ...request.permissions, apply: false },
            });
            setApplicationComment('');
            setMessage(t('application_submitted'));
        } catch (caught) {
            setError(caught instanceof ApiError && caught.status === 422 ? t('validation_failed') : t('unexpected_error'));
        } finally {
            setActing(false);
        }
    };

    if (loading) return <LoadingState />;
    if (error && !request) return <ErrorState message={error} retry={() => setReloadKey((key) => key + 1)} />;
    if (!request) return <ErrorState message={t('request_not_found')} />;

    return (
        <div>
            <Link to="/requests" className="text-sm font-semibold text-blue-700 hover:text-blue-800">
                ← {t('back_to_list')}
            </Link>

            <div className="mt-4 grid gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
                <article className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p className="text-sm font-semibold text-blue-700">{t('request_details')}</p>
                            <h1 className="mt-1 text-2xl font-bold text-gray-900">{request.title}</h1>
                        </div>
                        <StatusBadge status={request.status} />
                    </div>

                    {(message || error) && (
                        <div className={`mt-5 rounded-md border px-4 py-3 text-sm ${error ? 'border-red-200 bg-red-50 text-red-800' : 'border-blue-200 bg-blue-50 text-blue-800'}`} role={error ? 'alert' : 'status'}>
                            {error ?? message}
                        </div>
                    )}

                    <p className="mt-6 whitespace-pre-line text-gray-800">{request.description}</p>

                    <dl className="mt-8 grid gap-5 border-t border-gray-100 pt-6 sm:grid-cols-2">
                        <div>
                            <dt className="text-sm font-semibold text-gray-700">{t('city_location')}</dt>
                            <dd className="mt-1 text-gray-600">{request.location}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-semibold text-gray-700">{t('preferred_datetime')}</dt>
                            <dd className="mt-1 text-gray-600">{formatDateTime(request.preferred_datetime)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-semibold text-gray-700">{t('reward')}</dt>
                            <dd className="mt-1 text-gray-600">{formatReward(request.reward)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-semibold text-gray-700">{t('request_language')}</dt>
                            <dd className="mt-1 text-gray-600">{request.language}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-semibold text-gray-700">{t('requester')}</dt>
                            <dd className="mt-1 text-gray-600">{request.requester?.name ?? t('not_set')}</dd>
                        </div>
                        {request.matched_application?.helper && (
                            <div>
                                <dt className="text-sm font-semibold text-gray-700">{t('accepted_helper')}</dt>
                                <dd className="mt-1 text-gray-600">{request.matched_application.helper.name}</dd>
                            </div>
                        )}
                    </dl>

                    <p className="mt-6 rounded-md bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        {t('location_privacy_note')}
                    </p>
                </article>

                <aside className="h-fit rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 className="font-semibold text-gray-900">{t('actions')}</h2>
                    <div className="mt-4 grid gap-3">
                        {request.permissions.apply && (
                            <form onSubmit={apply} className="mb-2 border-b border-gray-100 pb-4">
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('application_comment')}
                                    <textarea
                                        required
                                        rows={4}
                                        value={applicationComment}
                                        onChange={(event) => setApplicationComment(event.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    />
                                </label>
                                <button type="submit" disabled={acting} className="mt-3 w-full rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                                    {t('apply')}
                                </button>
                            </form>
                        )}
                        {request.current_user_application?.permissions.view_messages && (
                            <Link to={`/applications/${request.current_user_application.id}/messages`} className="rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">
                                {t('open_chat')}
                            </Link>
                        )}
                        {request.permissions.update && (
                            <Link
                                to={`/requests/${request.id}/edit`}
                                className="rounded-md border border-gray-300 px-4 py-2 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                {t('edit')}
                            </Link>
                        )}
                        {request.permissions.view_applications && (
                            <Link to={`/requests/${request.id}/applications`} className="rounded-md border border-blue-200 px-4 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">
                                {t('applications')}
                            </Link>
                        )}
                        {request.permissions.complete && (
                            <button
                                type="button"
                                disabled={acting}
                                onClick={() => void completeRequest()}
                                className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                            >
                                {t('complete')}
                            </button>
                        )}
                        {request.permissions.delete && (
                            <button
                                type="button"
                                disabled={acting}
                                onClick={() => void deleteRequest()}
                                className="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-60"
                            >
                                {t('delete')}
                            </button>
                        )}
                    </div>
                </aside>
            </div>

            <ReviewSection
                helpRequest={request}
                onChange={(reviews, canReview) => setRequest((current) => current ? {
                    ...current,
                    reviews,
                    permissions: { ...current.permissions, review: canReview },
                } : current)}
            />
            <PublicMessagesSection helpRequestId={request.id} />
        </div>
    );
}
