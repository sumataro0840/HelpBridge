import { useEffect, useMemo, useState, type FormEvent } from 'react';
import { Link, useLocation, useSearchParams } from 'react-router-dom';
import { api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { StatusBadge } from '../components/StatusBadge';
import { useI18n } from '../i18n/I18nContext';
import type { HelpRequest, PaginatedResponse } from '../types';

export function HelpRequestListPage() {
    const { t, formatDateTime, formatReward } = useI18n();
    const locationState = useLocation().state as { message?: string } | null;
    const [searchParams, setSearchParams] = useSearchParams();
    const query = searchParams.toString();
    const [result, setResult] = useState<PaginatedResponse<HelpRequest> | null>(null);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);
    const [filters, setFilters] = useState({
        location: searchParams.get('location') ?? '',
        language: searchParams.get('language') ?? '',
        status: searchParams.get('status') ?? '',
    });

    const params = useMemo(() => Object.fromEntries(new URLSearchParams(query)), [query]);

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setFailed(false);

        api.listHelpRequests(params, controller.signal)
            .then((response) => {
                if (active) setResult(response);
            })
            .catch((error) => {
                if (active && error.name !== 'CanceledError') setFailed(true);
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
            controller.abort();
        };
    }, [params, reloadKey]);

    useEffect(() => {
        setFilters({
            location: searchParams.get('location') ?? '',
            language: searchParams.get('language') ?? '',
            status: searchParams.get('status') ?? '',
        });
    }, [query, searchParams]);

    const submitFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const next = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
        setSearchParams(next);
    };

    const setPage = (page: number) => {
        const next = new URLSearchParams(searchParams);
        next.set('page', String(page));
        setSearchParams(next);
    };

    return (
        <div>
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">{t('help_requests')}</h1>
                    <p className="mt-1 text-sm text-gray-600">{t('app_tagline')}</p>
                </div>
                <Link to="/requests/new" className="rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">
                    {t('create_help_request')}
                </Link>
            </div>

            {locationState?.message && (
                <div className="mt-5 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    {locationState.message}
                </div>
            )}

            <form onSubmit={submitFilters} className="mt-6 grid gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
                <input
                    aria-label={t('city_location')}
                    placeholder={t('city_location')}
                    value={filters.location}
                    onChange={(event) => setFilters((current) => ({ ...current, location: event.target.value }))}
                    className="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <input
                    aria-label={t('request_language')}
                    placeholder={t('request_language')}
                    value={filters.language}
                    onChange={(event) => setFilters((current) => ({ ...current, language: event.target.value }))}
                    className="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <select
                    aria-label={t('status')}
                    value={filters.status}
                    onChange={(event) => setFilters((current) => ({ ...current, status: event.target.value }))}
                    className="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="">{t('all_statuses')}</option>
                    <option value="open">{t('status_open')}</option>
                    <option value="matched">{t('status_matched')}</option>
                    <option value="completed">{t('status_completed')}</option>
                    <option value="closed">{t('status_closed')}</option>
                </select>
                <div className="flex gap-2">
                    <button type="submit" className="flex-1 rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        {t('search')}
                    </button>
                    <button
                        type="button"
                        onClick={() => {
                            setFilters({ location: '', language: '', status: '' });
                            setSearchParams({});
                        }}
                        className="rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        {t('clear_filters')}
                    </button>
                </div>
            </form>

            <div className="mt-6">
                {loading && <LoadingState />}
                {!loading && failed && <ErrorState retry={() => setReloadKey((key) => key + 1)} />}
                {!loading && !failed && result?.data.length === 0 && (
                    <div className="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600 shadow-sm">
                        {t('no_help_requests')}
                    </div>
                )}
                {!loading && !failed && result && result.data.length > 0 && (
                    <div className="grid gap-4">
                        {result.data.map((request) => (
                            <Link
                                key={request.id}
                                to={`/requests/${request.id}`}
                                className="block rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow"
                            >
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h2 className="text-lg font-semibold text-gray-900">{request.title}</h2>
                                        <p className="mt-2 line-clamp-2 text-sm text-gray-600">{request.description}</p>
                                    </div>
                                    <StatusBadge status={request.status} />
                                </div>
                                <dl className="mt-4 grid gap-2 text-sm text-gray-600 sm:grid-cols-4">
                                    <div><dt className="sr-only">{t('city_location')}</dt><dd>{request.location}</dd></div>
                                    <div><dt className="sr-only">{t('request_language')}</dt><dd>{request.language}</dd></div>
                                    <div><dt className="sr-only">{t('preferred_datetime')}</dt><dd>{formatDateTime(request.preferred_datetime)}</dd></div>
                                    <div><dt className="sr-only">{t('reward')}</dt><dd>{formatReward(request.reward)}</dd></div>
                                </dl>
                            </Link>
                        ))}
                    </div>
                )}
            </div>

            {!loading && result && result.meta.last_page > 1 && (
                <nav className="mt-6 flex items-center justify-between" aria-label={t('page_summary', { current: result.meta.current_page, last: result.meta.last_page })}>
                    <button
                        type="button"
                        disabled={result.meta.current_page <= 1}
                        onClick={() => setPage(result.meta.current_page - 1)}
                        className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50"
                    >
                        {t('previous')}
                    </button>
                    <span className="text-sm text-gray-600">
                        {t('page_summary', { current: result.meta.current_page, last: result.meta.last_page })}
                    </span>
                    <button
                        type="button"
                        disabled={result.meta.current_page >= result.meta.last_page}
                        onClick={() => setPage(result.meta.current_page + 1)}
                        className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 disabled:opacity-50"
                    >
                        {t('next')}
                    </button>
                </nav>
            )}
        </div>
    );
}
