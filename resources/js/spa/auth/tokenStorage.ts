const TOKEN_KEY = 'helpbridge.access_token';

export interface TokenStorage {
    get(): string | null;
    set(token: string): void;
    clear(): void;
}

export const browserTokenStorage: TokenStorage = {
    get: () => window.localStorage.getItem(TOKEN_KEY),
    set: (token) => window.localStorage.setItem(TOKEN_KEY, token),
    clear: () => window.localStorage.removeItem(TOKEN_KEY),
};
