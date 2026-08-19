import { browserTokenStorage } from '../auth/tokenStorage';
import { ApiClient } from './ApiClient';

export { ApiError } from './ApiClient';

const bootstrap = window.__HELPBRIDGE__;

export const api = new ApiClient(
    bootstrap.apiBaseUrl,
    browserTokenStorage,
    bootstrap.defaultLocale,
);
