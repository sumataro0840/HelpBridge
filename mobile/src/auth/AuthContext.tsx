import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

import { api } from '../api/client';
import { DEVICE_NAME } from '../config';
import { getStoredLocale, storeLocale, tokenStorage } from '../storage/tokenStorage';
import type { LocaleCode, RegistrationPayload, User } from '../types';

interface AuthContextValue {
  initializing: boolean;
  user: User | null;
  locale: LocaleCode;
  login(email: string, password: string): Promise<void>;
  register(payload: Omit<RegistrationPayload, 'device_name'>): Promise<void>;
  logout(): Promise<void>;
  changeLocale(locale: LocaleCode): Promise<void>;
  refreshUser(): Promise<void>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [initializing, setInitializing] = useState(true);
  const [user, setUser] = useState<User | null>(null);
  const [locale, setLocale] = useState<LocaleCode>('ja');

  useEffect(() => {
    let active = true;
    api.setUnauthorizedHandler(() => {
      if (active) setUser(null);
    });

    async function restoreSession() {
      const savedLocale = await getStoredLocale();
      const nextLocale = savedLocale ?? 'ja';
      api.setLocale(nextLocale);
      if (active) {
        setLocale(nextLocale);
      }

      const token = await tokenStorage.get();
      if (!token) {
        if (active) setInitializing(false);
        return;
      }

      try {
        const currentUser = await api.me();
        if (active) setUser(currentUser);
      } catch {
        await tokenStorage.clear();
      } finally {
        if (active) setInitializing(false);
      }
    }

    void restoreSession();
    return () => {
      active = false;
      api.setUnauthorizedHandler(null);
    };
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    const response = await api.login(email.trim(), password);
    await tokenStorage.set(response.access_token);
    setUser(response.user);
  }, []);

  const register = useCallback(async (payload: Omit<RegistrationPayload, 'device_name'>) => {
    const response = await api.register({ ...payload, device_name: DEVICE_NAME });
    await tokenStorage.set(response.access_token);
    setUser(response.user);
  }, []);

  const logout = useCallback(async () => {
    try {
      await api.logout();
    } finally {
      await tokenStorage.clear();
      setUser(null);
    }
  }, []);

  const changeLocale = useCallback(async (nextLocale: LocaleCode) => {
    api.setLocale(nextLocale);
    setLocale(nextLocale);
    await storeLocale(nextLocale);
  }, []);

  const refreshUser = useCallback(async () => {
    setUser(await api.me());
  }, []);

  const value = useMemo<AuthContextValue>(() => ({
    initializing,
    user,
    locale,
    login,
    register,
    logout,
    changeLocale,
    refreshUser,
  }), [changeLocale, initializing, locale, login, logout, refreshUser, register, user]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return context;
}
