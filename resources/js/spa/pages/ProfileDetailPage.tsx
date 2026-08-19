import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ApiError, api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { useI18n } from '../i18n/I18nContext';
import type { PublicProfileResponse } from '../types';

export function ProfileDetailPage() {
    const { uid = '' } = useParams();
    const { t, formatDate, formatDateTime } = useI18n();
    const [result, setResult] = useState<PublicProfileResponse | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [messageKey, setMessageKey] = useState<string | null>(null);
    const [acting, setActing] = useState(false);
    const [messagePage, setMessagePage] = useState(1);
    const [reloadKey, setReloadKey] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setError(null);

        api.getProfile(uid, messagePage, controller.signal)
            .then((response) => {
                if (active) setResult(response);
            })
            .catch((caught) => {
                if (!active || caught.name === 'CanceledError') return;
                setError(caught instanceof ApiError && caught.status === 404 ? t('profile_not_found') : t('load_failed'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
            controller.abort();
        };
    }, [messagePage, reloadKey, t, uid]);

    const toggleFollow = async () => {
        if (!result) return;
        setActing(true);
        setError(null);
        try {
            const follow = await api.toggleFollow(result.data.uid);
            setResult((current) => current ? {
                ...current,
                data: {
                    ...current.data,
                    statistics: { ...current.data.statistics, followers_count: follow.followers_count },
                    permissions: { ...current.data.permissions, is_following: follow.following },
                },
            } : current);
            setMessageKey(follow.following ? 'followed' : 'unfollowed');
        } catch (caught) {
            setError(caught instanceof ApiError && caught.status === 422 ? t('cannot_follow_self') : t('unexpected_error'));
        } finally {
            setActing(false);
        }
    };

    const blockUser = async () => {
        if (!result || !window.confirm(t('confirm_block_user'))) return;
        setActing(true);
        try {
            await api.blockUser(result.data.uid);
            window.location.assign('/profiles');
        } catch {
            setError(t('unexpected_error'));
            setActing(false);
        }
    };

    const reportUser = async () => {
        if (!result) return;
        const details = window.prompt(t('report_details_prompt'));
        if (details === null) return;
        setActing(true);
        try {
            await api.reportUser(result.data.uid, 'other', details);
            setMessageKey('report_received');
        } catch {
            setError(t('unexpected_error'));
        } finally {
            setActing(false);
        }
    };

    if (loading && !result) return <LoadingState />;
    if (error && !result) return <ErrorState message={error} retry={() => setReloadKey((key) => key + 1)} />;
    if (!result) return <ErrorState message={t('profile_not_found')} />;

    const profile = result.data;
    const statistics = profile.statistics;

    return (
        <div className="mx-auto max-w-4xl">
            <Link to="/profiles" className="text-sm font-semibold text-blue-700 hover:text-blue-800">
                ← {t('back_to_list')}
            </Link>

            <section className="mt-4 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                {profile.header_url ? <img src={profile.header_url} alt="" className="h-28 w-full object-cover" /> : <div className="h-28 bg-blue-600" />}
                <div className="px-5 pb-6">
                    {profile.avatar_url
                        ? <img src={profile.avatar_url} alt="" className="-mt-10 h-20 w-20 rounded-full border-4 border-white object-cover" />
                        : <div className="-mt-10 flex h-20 w-20 items-center justify-center rounded-full border-4 border-white bg-gray-100 text-2xl font-bold text-gray-700">{profile.name.slice(0, 1)}</div>}

                    <div className="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900">{profile.name}</h1>
                            <p className="text-sm text-blue-700">{t('uid')}: {profile.uid}</p>
                        </div>
                        {profile.permissions.edit && (
                            <Link to="/profile/edit" className="rounded-md border border-blue-200 px-4 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">
                                {t('edit_profile')}
                            </Link>
                        )}
                        {profile.permissions.follow && (
                            <div className="flex flex-wrap gap-2"><button
                                type="button"
                                disabled={acting}
                                onClick={() => void toggleFollow()}
                                className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                            >
                                {t(profile.permissions.is_following ? 'following_state' : 'follow')}
                            </button>
                            <button type="button" disabled={acting} onClick={() => void blockUser()} className="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">{t('block_user')}</button>
                            <button type="button" disabled={acting} onClick={() => void reportUser()} className="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700">{t('report_user')}</button></div>
                        )}
                    </div>

                    {(messageKey || error) && (
                        <div className={`mt-5 rounded-md border px-4 py-3 text-sm ${error ? 'border-red-200 bg-red-50 text-red-800' : 'border-blue-200 bg-blue-50 text-blue-800'}`} role={error ? 'alert' : 'status'}>
                            {error ?? (messageKey ? t(messageKey) : '')}
                        </div>
                    )}

                    <p className="mt-5 whitespace-pre-line text-gray-700">{profile.bio || t('no_bio')}</p>

                    <div className="mt-6">
                        <h2 className="font-semibold text-gray-900">{t('activity_statistics')}</h2>
                        <dl className="mt-3 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                            <Statistic label={t('public_messages')} value={statistics.public_messages_count} />
                            <Statistic label={t('following')} value={statistics.following_count} />
                            <Statistic label={t('followers')} value={statistics.followers_count} />
                            <Statistic label={t('completed_count')} value={statistics.completed_count} />
                            <Statistic label={t('review_count')} value={statistics.review_count} />
                            <Statistic label={t('average_rating')} value={statistics.average_rating ?? t('no_rating')} />
                            <Statistic label={t('my_help_requests')} value={statistics.help_requests_count} />
                            <Statistic label={t('my_applications')} value={statistics.applications_count} />
                            <Statistic label={t('post_count')} value={statistics.tweets_count} />
                            <Statistic label={t('received_likes')} value={statistics.received_likes_count} />
                        </dl>
                    </div>

                    <dl className="mt-6 grid gap-4 border-t border-gray-100 pt-6 text-sm sm:grid-cols-3">
                        <div>
                            <dt className="font-semibold text-gray-700">{t('supported_languages')}</dt>
                            <dd className="mt-1 text-gray-600">{profile.supported_languages.join(', ') || t('not_set')}</dd>
                        </div>
                        <div>
                            <dt className="font-semibold text-gray-700">{t('residence_prefecture')}</dt>
                            <dd className="mt-1 text-gray-600">{profile.residence_prefecture || t('not_set')}</dd>
                        </div>
                        <div>
                            <dt className="font-semibold text-gray-700">{t('joined_at')}</dt>
                            <dd className="mt-1 text-gray-600">{formatDate(profile.created_at)}</dd>
                        </div>
                    </dl>

                    <div className="mt-6">
                        <h2 className="font-semibold text-gray-900">{t('social_links')}</h2>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {profile.social_links.map((link) => (
                                <a
                                    key={link.service}
                                    href={link.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="rounded-md border border-blue-200 px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50"
                                >
                                    {link.label}
                                </a>
                            ))}
                            {profile.social_links.length === 0 && <p className="text-sm text-gray-600">{t('not_set')}</p>}
                        </div>
                    </div>
                </div>
            </section>

            <section className="mt-6">
                <h2 className="mb-3 text-lg font-semibold text-gray-900">{t('public_messages')}</h2>
                <div className="space-y-3">
                    {result.public_messages.data.map((publicMessage) => (
                        <article key={publicMessage.id} className="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                            {publicMessage.help_request && (
                                <Link to={`/requests/${publicMessage.help_request.id}`} className="text-sm font-semibold text-blue-700 hover:text-blue-800">
                                    {publicMessage.help_request.title}
                                </Link>
                            )}
                            <p className="mt-2 whitespace-pre-line text-gray-700">{publicMessage.body}</p>
                            <p className="mt-2 text-sm text-gray-500">{formatDateTime(publicMessage.created_at)}</p>
                        </article>
                    ))}
                    {result.public_messages.data.length === 0 && (
                        <div className="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600 shadow-sm">
                            {t('no_messages')}
                        </div>
                    )}
                </div>

                {result.public_messages.meta.last_page > 1 && (
                    <nav className="mt-6 flex items-center justify-between">
                        <button
                            type="button"
                            disabled={messagePage <= 1 || loading}
                            onClick={() => setMessagePage((page) => page - 1)}
                            className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50"
                        >
                            {t('previous')}
                        </button>
                        <span className="text-sm text-gray-600">
                            {t('page_summary', { current: result.public_messages.meta.current_page, last: result.public_messages.meta.last_page })}
                        </span>
                        <button
                            type="button"
                            disabled={messagePage >= result.public_messages.meta.last_page || loading}
                            onClick={() => setMessagePage((page) => page + 1)}
                            className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50"
                        >
                            {t('next')}
                        </button>
                    </nav>
                )}
            </section>
        </div>
    );
}

function Statistic({ label, value }: { label: string; value: string | number }) {
    return (
        <div className="rounded-md bg-gray-50 p-3 text-center">
            <dt className="text-xs text-gray-500">{label}</dt>
            <dd className="mt-1 font-semibold text-gray-900">{value}</dd>
        </div>
    );
}
