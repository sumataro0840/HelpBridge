import { API_BASE_URL, DEVICE_NAME } from '../config';
import { tokenStorage } from '../storage/tokenStorage';
import type {
  Application,
  AuthResponse,
  HelpRequest,
  HelpRequestPayload,
  LocaleCode,
  Message,
  PaginatedResponse,
  RegistrationPayload,
  ResourceResponse,
  User,
} from '../types';

interface ErrorBody {
  message?: string;
  errors?: Record<string, string[]>;
}

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status?: number,
    public readonly fields: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

class MobileApiClient {
  private locale: LocaleCode = 'ja';
  private unauthorizedHandler: (() => void) | null = null;

  setLocale(locale: LocaleCode): void {
    this.locale = locale;
  }

  setUnauthorizedHandler(handler: (() => void) | null): void {
    this.unauthorizedHandler = handler;
  }

  login(email: string, password: string): Promise<AuthResponse> {
    return this.request<AuthResponse>('/login', {
      method: 'POST',
      body: JSON.stringify({ email, password, device_name: DEVICE_NAME }),
    }, false);
  }

  register(payload: RegistrationPayload): Promise<AuthResponse> {
    return this.request<AuthResponse>('/register', {
      method: 'POST',
      body: JSON.stringify(payload),
    }, false);
  }

  async me(): Promise<User> {
    const response = await this.request<{ user: User }>('/me');
    return response.user;
  }

  async logout(): Promise<void> {
    await this.request('/logout', { method: 'POST' });
  }

  listHelpRequests(): Promise<PaginatedResponse<HelpRequest>> {
    return this.request<PaginatedResponse<HelpRequest>>('/help-requests');
  }

  async getHelpRequest(id: number): Promise<HelpRequest> {
    const response = await this.request<ResourceResponse<HelpRequest>>(`/help-requests/${id}`);
    return response.data;
  }

  async createHelpRequest(payload: HelpRequestPayload): Promise<HelpRequest> {
    const response = await this.request<ResourceResponse<HelpRequest>>('/help-requests', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return response.data;
  }

  async completeHelpRequest(id: number): Promise<HelpRequest> {
    const response = await this.request<ResourceResponse<HelpRequest>>(`/help-requests/${id}/complete`, {
      method: 'PATCH',
    });
    return response.data;
  }

  async apply(helpRequestId: number, comment: string): Promise<Application> {
    const response = await this.request<ResourceResponse<Application>>(
      `/help-requests/${helpRequestId}/applications`,
      { method: 'POST', body: JSON.stringify({ comment }) },
    );
    return response.data;
  }

  listPublicMessages(helpRequestId: number): Promise<PaginatedResponse<Message>> {
    return this.request<PaginatedResponse<Message>>(`/help-requests/${helpRequestId}/messages`);
  }

  async createPublicMessage(helpRequestId: number, body: string): Promise<Message> {
    const response = await this.request<ResourceResponse<Message>>(
      `/help-requests/${helpRequestId}/messages`,
      { method: 'POST', body: JSON.stringify({ body }) },
    );
    return response.data;
  }

  private async request<T = unknown>(path: string, init: RequestInit = {}, withToken = true): Promise<T> {
    const headers = new Headers(init.headers);
    headers.set('Accept', 'application/json');
    headers.set('Content-Type', 'application/json');
    headers.set('Accept-Language', this.locale.replace('_', '-'));
    headers.set('X-HelpBridge-Locale', this.locale);

    if (withToken) {
      const token = await tokenStorage.get();
      if (token) {
        headers.set('Authorization', `Bearer ${token}`);
      }
    }

    let response: Response;
    try {
      response = await fetch(`${API_BASE_URL}${path}`, { ...init, headers });
    } catch (error) {
      throw new ApiError(error instanceof Error ? error.message : 'Network request failed');
    }

    const text = await response.text();
    let body: ErrorBody | T | undefined;
    try {
      body = text ? JSON.parse(text) as ErrorBody | T : undefined;
    } catch {
      body = undefined;
    }

    if (!response.ok) {
      const errorBody = body as ErrorBody | undefined;
      if (response.status === 401 && withToken) {
        await tokenStorage.clear();
        this.unauthorizedHandler?.();
      }
      throw new ApiError(
        errorBody?.message ?? `HTTP ${response.status}`,
        response.status,
        errorBody?.errors ?? {},
      );
    }

    return body as T;
  }
}

export const api = new MobileApiClient();

export function apiErrorMessage(error: unknown, fallback: string): string {
  if (error instanceof ApiError) {
    const fieldMessage = Object.values(error.fields).flat()[0];
    return fieldMessage ?? error.message;
  }
  return error instanceof Error ? error.message : fallback;
}
