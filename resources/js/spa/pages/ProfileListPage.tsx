import { useEffect, useMemo, useState, type FormEvent } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { api } from '../api/client';
import { ErrorState, LoadingState } from '../components/AsyncState';
import { useI18n } from '../i18n/I18nContext';
import type { ProfileSearchResponse, UserSummary } from '../types';

export function ProfileListPage() {
    const { t } = useI18n();
    const [searchParams, setSearchParams] = useSearchParams();
    const queryString = searchParams.toString();
    const [query, setQuery] = useState(searchParams.get('q') ?? '');
    const [result, setResult] = useState<ProfileSearchResponse | null>(null);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);
    const params = useMemo(() => Object.fromEntries(new URLSearchParams(queryString)), [queryString]);

    useEffect(() => {
        const controller = new AbortController();
        let active = true;
        setLoading(true);
        setFailed(false);

        api.listProfiles(params, controller.signal)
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
        setQuery(searchParams.get('q') ?? '');
    }, [queryString, searchParams]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSearchParams(query.trim() ? { q: query.trim() } : {});
    };

    const setPage = (page: number) => {
        const next = new URLSearchParams(searchParams);
        next.set('page', String(page));
        setSearchParams(next);
    };

    return (
        <div>
            <div>
                <h1 className="text-2xl font-bold text-gray-900">{t('profile_search')}</h1>
                <p className="mt-1 text-sm text-gray-600">{t('profiles_intro')}</p>
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div>
                    <form onSubmit={submit} className="flex gap-2 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <input
                            aria-label={t('profile_search')}
                            placeholder={t('profile_search_placeholder')}
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            className="min-w-0 flex-1 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        <button type="submit" className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            {t('search')}
                        </button>
                    </form>

                    <div className="mt-6">
                        {loading && <LoadingState />}
                        {!loading && failed && <ErrorState retry={() => setReloadKey((key) => key + 1)} />}
                        {!loading && !failed && result?.data.length === 0 && (
                            <div className="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600 shadow-sm">
                                {t('no_profiles_found')}
                            </div>
                        )}
                        {!loading && !failed && result && result.data.length > 0 && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                {result.data.map((profile) => <ProfileCard key={profile.id} profile={profile} />)}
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

                <aside className="h-fit rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 className="font-semibold text-gray-900">{t('recommended_profiles')}</h2>
                    <div className="mt-4 space-y-3">
                        {result?.recommended.map((profile) => (
                            <ProfileCard key={profile.id} profile={profile} compact />
                        ))}
                        {!loading && result?.recommended.length === 0 && (
                            <p className="text-sm text-gray-600">{t('no_recommended_profiles')}</p>
                        )}
                    </div>
                </aside>
            </div>
        </div>
    );
}

function ProfileCard({ profile, compact = false }: { profile: UserSummary; compact?: boolean }) {
    const { t } = useI18n();

    return (
        <Link
            to={`/profiles/${encodeURIComponent(profile.uid)}`}
            className="block rounded-lg border border-gray-200 bg-white p-4 shadow-sm transition hover:border-blue-300 hover:shadow"
        >
            <div className="flex items-center gap-3">
                {profile.avatar_url
                    ? <img src={profile.avatar_url} alt="" className="h-11 w-11 shrink-0 rounded-full object-cover" />
                    : <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-700">{profile.name.slice(0, 1)}</div>}
                <div className="min-w-0">
                    <h3 className="truncate font-semibold text-gray-900">{profile.name}</h3>
                    <p className="truncate text-sm text-blue-700">{t('uid')}: {profile.uid}</p>
                </div>
            </div>
            {!compact && (
                <>
                    <p className="mt-3 line-clamp-2 text-sm text-gray-600">
                        {profile.bio || profile.languages.join(', ') || t('no_bio')}
                    </p>
                    <div className="mt-4 flex flex-wrap gap-3 text-xs text-gray-500">
                        <span>{profile.followers_count} {t('followers')}</span>
                        <span>{profile.following_count} {t('following')}</span>
                        {profile.residence_prefecture && <span>{profile.residence_prefecture}</span>}
                    </div>
                </>
            )}
        </Link>
    );
}
