import { Link, NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import type { LocaleCode } from '../types';

export function AppLayout() {
    const { user, logout } = useAuth();
    const { locale, setLocale, t } = useI18n();

    return (
        <div className="min-h-screen bg-gray-100">
            <header className="border-b border-gray-200 bg-white shadow-sm">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-8">
                        <Link to="/requests" className="text-xl font-bold text-blue-700">
                            {window.__HELPBRIDGE__.appName}
                        </Link>
                        <nav className="flex flex-wrap items-center gap-4">
                            <NavLink
                                to="/requests"
                                className={({ isActive }) => `text-sm font-semibold ${isActive ? 'text-blue-700' : 'text-gray-600 hover:text-blue-700'}`}
                            >
                                {t('help_requests')}
                            </NavLink>
                            <NavLink
                                to="/profiles"
                                className={({ isActive }) => `text-sm font-semibold ${isActive ? 'text-blue-700' : 'text-gray-600 hover:text-blue-700'}`}
                            >
                                {t('profile_search')}
                            </NavLink>
                            {user && (
                                <NavLink
                                    to={`/profiles/${encodeURIComponent(user.uid)}`}
                                    className={({ isActive }) => `text-sm font-semibold ${isActive ? 'text-blue-700' : 'text-gray-600 hover:text-blue-700'}`}
                                >
                                    {t('my_profile')}
                                </NavLink>
                            )}
                        </nav>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <span className="hidden text-sm text-gray-600 sm:inline">
                            {t('signed_in_as', { name: user?.name ?? '' })}
                        </span>
                        <select
                            aria-label={t('preferred_locale')}
                            value={locale}
                            onChange={(event) => setLocale(event.target.value as LocaleCode)}
                            className="rounded-md border-gray-300 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            {Object.entries(window.__HELPBRIDGE__.locales).map(([code, label]) => (
                                <option key={code} value={code}>{label}</option>
                            ))}
                        </select>
                        <button
                            type="button"
                            onClick={() => void logout()}
                            className="rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            {t('logout')}
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <Outlet />
            </main>
        </div>
    );
}
