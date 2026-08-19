import axios, { AxiosError, type AxiosInstance } from 'axios';
import type { TokenStorage } from '../auth/tokenStorage';
import type {
    Application,
    ApplicationChatResponse,
    AuthResponse,
    HelpRequest,
    HelpRequestPayload,
    CurrentProfileResponse,
    LocaleCode,
    Message,
    MessagePayload,
    PaginatedResponse,
    ProfileSearchResponse,
    ProfileUpdatePayload,
    PublicProfileResponse,
    RegistrationPayload,
    Review,
    ReviewPayload,
    ResourceResponse,
    User,
} from '../types';

interface ValidationErrorBody {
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

export class ApiClient {
    private readonly http: AxiosInstance;
    private locale: LocaleCode;
    private unauthorizedHandler: (() => void) | null = null;

    constructor(
        baseURL: string,
        private readonly tokens: TokenStorage,
        locale: LocaleCode,
    ) {
        this.locale = locale;
        this.http = axios.create({
            baseURL,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        this.http.interceptors.response.use(
            (response) => response,
            (error: AxiosError<ValidationErrorBody>) => {
                if (axios.isCancel(error)) {
                    return Promise.reject(error);
                }

                if (error.response?.status === 401 && this.tokens.get()) {
                    this.tokens.clear();
                    this.unauthorizedHandler?.();
                }

                const body = error.response?.data;
                return Promise.reject(new ApiError(
                    body?.message ?? error.message,
                    error.response?.status,
                    body?.errors ?? {},
                ));
            },
        );
    }

    setLocale(locale: LocaleCode): void {
        this.locale = locale;
    }

    setUnauthorizedHandler(handler: (() => void) | null): void {
        this.unauthorizedHandler = handler;
    }

    async login(email: string, password: string): Promise<AuthResponse> {
        const { data } = await this.http.post<AuthResponse>('/login', { email, password }, this.config(false));
        return data;
    }

    async register(payload: RegistrationPayload): Promise<AuthResponse> {
        const { data } = await this.http.post<AuthResponse>('/register', payload, this.config(false));
        return data;
    }

    async me(): Promise<User> {
        const { data } = await this.http.get<{ user: User }>('/me', this.config());
        return data.user;
    }

    async logout(): Promise<void> {
        await this.http.post('/logout', undefined, this.config());
    }

    async listProfiles(
        params: Record<string, string>,
        signal?: AbortSignal,
    ): Promise<ProfileSearchResponse> {
        const { data } = await this.http.get<ProfileSearchResponse>('/profiles', {
            ...this.config(),
            params,
            signal,
        });
        return data;
    }

    async getProfile(uid: string, page = 1, signal?: AbortSignal): Promise<PublicProfileResponse> {
        const { data } = await this.http.get<PublicProfileResponse>(`/profiles/${encodeURIComponent(uid)}`, {
            ...this.config(),
            params: { page },
            signal,
        });
        return data;
    }

    async getCurrentProfile(signal?: AbortSignal): Promise<CurrentProfileResponse> {
        const { data } = await this.http.get<CurrentProfileResponse>('/profile', {
            ...this.config(),
            signal,
        });
        return data;
    }

    async updateCurrentProfile(payload: ProfileUpdatePayload, avatar?: File | null, header?: File | null): Promise<CurrentProfileResponse> {
        if (!avatar && !header) {
            const { data } = await this.http.patch<CurrentProfileResponse>('/profile', payload, this.config());
            return data;
        }

        const form = new FormData();
        form.append('_method', 'PATCH');
        Object.entries(payload).forEach(([key, value]) => {
            if (Array.isArray(value)) value.forEach((item) => form.append(`${key}[]`, item));
            else if (typeof value === 'object') Object.entries(value).forEach(([nested, item]) => form.append(`${key}[${nested}]`, String(item)));
            else form.append(key, value);
        });
        if (avatar) form.append('avatar', avatar);
        if (header) form.append('header', header);
        const config = this.config();
        const { data } = await this.http.post<CurrentProfileResponse>('/profile', form, {
            ...config,
            headers: { ...config.headers, 'Content-Type': 'multipart/form-data' },
        });
        return data;
    }

    async toggleFollow(uid: string): Promise<{ following: boolean; followers_count: number }> {
        const { data } = await this.http.post<ResourceResponse<{ following: boolean; followers_count: number }>>(
            `/profiles/${encodeURIComponent(uid)}/follow`,
            undefined,
            this.config(),
        );
        return data.data;
    }

    async blockUser(uid: string): Promise<void> {
        await this.http.put(`/profiles/${encodeURIComponent(uid)}/block`, undefined, this.config());
    }

    async reportUser(uid: string, reason: string, details?: string): Promise<void> {
        await this.http.post(`/profiles/${encodeURIComponent(uid)}/reports`, { reason, details }, this.config());
    }

    async listHelpRequests(
        params: Record<string, string>,
        signal?: AbortSignal,
    ): Promise<PaginatedResponse<HelpRequest>> {
        const { data } = await this.http.get<PaginatedResponse<HelpRequest>>('/help-requests', {
            ...this.config(),
            params,
            signal,
        });
        return data;
    }

    async getHelpRequest(id: number, signal?: AbortSignal): Promise<HelpRequest> {
        const { data } = await this.http.get<ResourceResponse<HelpRequest>>(`/help-requests/${id}`, {
            ...this.config(),
            signal,
        });
        return data.data;
    }

    async createHelpRequest(payload: HelpRequestPayload): Promise<HelpRequest> {
        const { data } = await this.http.post<ResourceResponse<HelpRequest>>(
            '/help-requests',
            payload,
            this.config(),
        );
        return data.data;
    }

    async updateHelpRequest(id: number, payload: HelpRequestPayload): Promise<HelpRequest> {
        const { data } = await this.http.put<ResourceResponse<HelpRequest>>(
            `/help-requests/${id}`,
            payload,
            this.config(),
        );
        return data.data;
    }

    async deleteHelpRequest(id: number): Promise<void> {
        await this.http.delete(`/help-requests/${id}`, this.config());
    }

    async completeHelpRequest(id: number): Promise<HelpRequest> {
        const { data } = await this.http.patch<ResourceResponse<HelpRequest>>(
            `/help-requests/${id}/complete`,
            undefined,
            this.config(),
        );
        return data.data;
    }

    async listApplications(
        helpRequestId: number,
        page = 1,
        signal?: AbortSignal,
    ): Promise<PaginatedResponse<Application>> {
        const { data } = await this.http.get<PaginatedResponse<Application>>(
            `/help-requests/${helpRequestId}/applications`,
            { ...this.config(), params: { page }, signal },
        );
        return data;
    }

    async apply(helpRequestId: number, comment: string): Promise<Application> {
        const { data } = await this.http.post<ResourceResponse<Application>>(
            `/help-requests/${helpRequestId}/applications`,
            { comment },
            this.config(),
        );
        return data.data;
    }

    async acceptApplication(id: number): Promise<Application> {
        const { data } = await this.http.patch<ResourceResponse<Application>>(
            `/applications/${id}/accept`,
            undefined,
            this.config(),
        );
        return data.data;
    }

    async listPublicMessages(
        helpRequestId: number,
        page = 1,
        signal?: AbortSignal,
    ): Promise<PaginatedResponse<Message>> {
        const { data } = await this.http.get<PaginatedResponse<Message>>(
            `/help-requests/${helpRequestId}/messages`,
            { ...this.config(), params: { page }, signal },
        );
        return data;
    }

    async createPublicMessage(helpRequestId: number, payload: MessagePayload): Promise<Message> {
        const { data } = await this.http.post<ResourceResponse<Message>>(
            `/help-requests/${helpRequestId}/messages`,
            payload,
            this.config(),
        );
        return data.data;
    }

    async getApplicationChat(
        applicationId: number,
        page = 1,
        signal?: AbortSignal,
    ): Promise<ApplicationChatResponse> {
        const { data } = await this.http.get<ApplicationChatResponse>(
            `/applications/${applicationId}/messages`,
            { ...this.config(), params: { page }, signal },
        );
        return data;
    }

    async createApplicationMessage(applicationId: number, payload: MessagePayload): Promise<Message> {
        const { data } = await this.http.post<ResourceResponse<Message>>(
            `/applications/${applicationId}/messages`,
            payload,
            this.config(),
        );
        return data.data;
    }

    async updateMessage(id: number, payload: MessagePayload): Promise<Message> {
        const { data } = await this.http.patch<ResourceResponse<Message>>(`/messages/${id}`, payload, this.config());
        return data.data;
    }

    async deleteMessage(id: number): Promise<void> {
        await this.http.delete(`/messages/${id}`, this.config());
    }

    async createReview(helpRequestId: number, payload: ReviewPayload): Promise<Review> {
        const { data } = await this.http.post<ResourceResponse<Review>>(
            `/help-requests/${helpRequestId}/reviews`,
            payload,
            this.config(),
        );
        return data.data;
    }

    async updateReview(id: number, payload: ReviewPayload): Promise<Review> {
        const { data } = await this.http.patch<ResourceResponse<Review>>(`/reviews/${id}`, payload, this.config());
        return data.data;
    }

    async deleteReview(id: number): Promise<void> {
        await this.http.delete(`/reviews/${id}`, this.config());
    }

    private config(withToken = true): { headers: Record<string, string> } {
        const headers: Record<string, string> = {
            'Accept-Language': this.locale.replace('_', '-'),
            'X-HelpBridge-Locale': this.locale,
        };
        const token = this.tokens.get();

        if (withToken && token) {
            headers.Authorization = `Bearer ${token}`;
        }

        return { headers };
    }
}
