import * as SecureStore from 'expo-secure-store';

import type { LocaleCode } from '../types';

const TOKEN_KEY = 'helpbridge.access_token';
const LOCALE_KEY = 'helpbridge.locale';

export const tokenStorage = {
  get: (): Promise<string | null> => SecureStore.getItemAsync(TOKEN_KEY),
  set: (token: string): Promise<void> => SecureStore.setItemAsync(TOKEN_KEY, token),
  clear: (): Promise<void> => SecureStore.deleteItemAsync(TOKEN_KEY),
};

export async function getStoredLocale(): Promise<LocaleCode | null> {
  const value = await SecureStore.getItemAsync(LOCALE_KEY);
  return value === 'ja' || value === 'en' || value === 'zh_CN' || value === 'vi' || value === 'ko'
    ? value
    : null;
}

export function storeLocale(locale: LocaleCode): Promise<void> {
  return SecureStore.setItemAsync(LOCALE_KEY, locale);
}
