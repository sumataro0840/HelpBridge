import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react';
import { api } from '../api/client';
import type { LocaleCode, RegistrationPayload, User } from '../types';
import { browserTokenStorage } from './tokenStorage';

interface AuthValue {
    user: User | null;
    initializing: boolean;
    login: (email: string, password: string) => Promise<void>;
    register: (payload: RegistrationPayload) => Promise<void>;
    refreshUser: () => Promise<User>;
    logout: () => Promise<void>;
}

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({
    children,
    onPreferredLocale,
}: {
    children: ReactNode;
    onPreferredLocale: (locale: LocaleCode) => void;
}) {
    const [user, setUser] = useState<User | null>(null);
    const [initializing, setInitializing] = useState(() => Boolean(browserTokenStorage.get()));

    const clearSession = useCallback(() => {
        browserTokenStorage.clear();
        setUser(null);
        setInitializing(false);
    }, []);

    useEffect(() => {
        api.setUnauthorizedHandler(clearSession);

        if (!browserTokenStorage.get()) {
            setInitializing(false);
            return () => api.setUnauthorizedHandler(null);
        }

        let active = true;
        api.me()
            .then((currentUser) => {
                if (!active) return;
                setUser(currentUser);
                if (currentUser.preferred_locale) onPreferredLocale(currentUser.preferred_locale);
            })
            .catch(() => {
                if (active) clearSession();
            })
            .finally(() => {
                if (active) setInitializing(false);
            });

        return () => {
            active = false;
            api.setUnauthorizedHandler(null);
        };
    }, [clearSession, onPreferredLocale]);

    const login = async (email: string, password: string): Promise<void> => {
        const response = await api.login(email, password);
        browserTokenStorage.set(response.access_token);
        setUser(response.user);
        if (response.user.preferred_locale) onPreferredLocale(response.user.preferred_locale);
    };

    const register = async (payload: RegistrationPayload): Promise<void> => {
        const response = await api.register(payload);
        browserTokenStorage.set(response.access_token);
        setUser(response.user);
        if (response.user.preferred_locale) onPreferredLocale(response.user.preferred_locale);
    };

    const refreshUser = async (): Promise<User> => {
        const currentUser = await api.me();
        setUser(currentUser);
        if (currentUser.preferred_locale) onPreferredLocale(currentUser.preferred_locale);
        return currentUser;
    };

    const logout = async (): Promise<void> => {
        try {
            await api.logout();
        } finally {
            clearSession();
        }
    };

    return (
        <AuthContext.Provider value={{ user, initializing, login, register, refreshUser, logout }}>
            {children}
        </AuthContext.Provider>
    );
}

export function useAuth(): AuthValue {
    const context = useContext(AuthContext);
    if (!context) {
        throw new Error('useAuth must be used inside AuthProvider.');
    }
    return context;
}
