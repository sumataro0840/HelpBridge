export type LocaleCode = 'ja' | 'en' | 'zh_CN' | 'vi' | 'ko';

export type HelpRequestStatus = 'open' | 'matched' | 'completed' | 'closed';

export interface BootstrapData {
    appName: string;
    apiBaseUrl: string;
    defaultLocale: LocaleCode;
    locales: Record<LocaleCode, string>;
    translations: Record<LocaleCode, Record<string, string>>;
}

export interface User {
    id: number;
    uid: string;
    name: string;
    email: string;
    role: string;
    preferred_locale: LocaleCode | null;
    residence_prefecture: string | null;
    languages: string[];
    bio: string | null;
    avatar_url: string | null;
    header_url: string | null;
    social_links: Record<string, string>;
    created_at?: string;
}

export interface UserSummary {
    id: number;
    uid: string;
    name: string;
    role: string;
    bio: string | null;
    avatar_url: string | null;
    header_url: string | null;
    languages: string[];
    residence_prefecture: string | null;
    followers_count: number;
    following_count: number;
    created_at: string;
}

export interface ProfileSocialLink {
    service: string;
    label: string;
    url: string;
}

export interface PublicMessage {
    id: number;
    help_request_id: number;
    application_id: number | null;
    sender_id: number;
    body: string;
    created_at: string;
    help_request?: {
        id: number;
        title: string;
    };
    sender?: {
        id: number;
        uid: string;
        name: string;
    };
    permissions: {
        update: boolean;
        delete: boolean;
    };
}

export type Message = PublicMessage;

export interface Application {
    id: number;
    help_request_id: number;
    helper_id: number;
    comment: string;
    status: 'pending' | 'accepted' | 'rejected';
    created_at: string;
    helper?: {
        id: number;
        uid: string;
        name: string;
        languages: string[];
    };
    permissions: {
        accept: boolean;
        view_messages: boolean;
    };
}

export interface PublicProfile {
    id: number;
    uid: string;
    name: string;
    role: string;
    bio: string | null;
    avatar_url: string | null;
    header_url: string | null;
    created_at: string;
    supported_languages: string[];
    residence_prefecture: string | null;
    social_links: ProfileSocialLink[];
    statistics: {
        completed_count: number;
        review_count: number;
        average_rating: number | null;
        public_messages_count: number;
        help_requests_count: number;
        applications_count: number;
        tweets_count: number;
        received_likes_count: number;
        following_count: number;
        followers_count: number;
    };
    permissions: {
        edit: boolean;
        follow: boolean;
        is_following: boolean;
        block: boolean;
        report: boolean;
        is_blocked: boolean;
    };
}

export interface ProfileSearchResponse extends PaginatedResponse<UserSummary> {
    recommended: UserSummary[];
}

export interface PublicProfileResponse extends ResourceResponse<PublicProfile> {
    public_messages: PaginatedResponse<PublicMessage>;
}

export interface ProfileOptions {
    languages: string[];
    locales: Record<LocaleCode, string>;
    prefectures: string[];
}

export interface CurrentProfileResponse extends ResourceResponse<User> {
    options: ProfileOptions;
}

export interface ProfileUpdatePayload {
    name: string;
    uid: string;
    email: string;
    preferred_locale: LocaleCode;
    residence_prefecture: string;
    languages: string[];
    bio: string;
    social_links: Record<string, string>;
}

export interface Requester {
    id: number;
    uid: string;
    name: string;
    role: string;
    languages: string[];
    residence_prefecture: string | null;
}

export interface Review {
    id: number;
    help_request_id: number;
    reviewer_id: number;
    reviewee_id: number;
    rating: number;
    comment: string | null;
    created_at: string;
    reviewer?: Pick<Requester, 'id' | 'uid' | 'name'>;
    reviewee?: Pick<Requester, 'id' | 'uid' | 'name'>;
    permissions: {
        update: boolean;
        delete: boolean;
    };
}

export interface HelpRequestPermissions {
    update: boolean;
    delete: boolean;
    complete: boolean;
    apply: boolean;
    view_applications: boolean;
    review: boolean;
}

export interface HelpRequest {
    id: number;
    requester_id: number;
    title: string;
    description: string;
    location: string;
    preferred_datetime: string;
    reward: number;
    language: string;
    status: HelpRequestStatus;
    created_at: string;
    updated_at: string;
    requester?: Requester;
    matched_application?: {
        id: number;
        helper_id: number;
        status: string;
        helper: Pick<Requester, 'id' | 'uid' | 'name'> | null;
    } | null;
    reviews?: Review[];
    current_user_application?: Application | null;
    permissions: HelpRequestPermissions;
}

export interface ApplicationChatResponse extends PaginatedResponse<Message> {
    application: Application;
    help_request: HelpRequest;
}

export interface MessagePayload {
    body: string;
}

export interface ReviewPayload {
    rating: number;
    comment: string;
}

export interface HelpRequestPayload {
    title: string;
    description: string;
    location: string;
    preferred_datetime: string;
    reward: number;
    language: string;
    status?: Extract<HelpRequestStatus, 'open' | 'closed'>;
}

export interface ResourceResponse<T> {
    data: T;
}

export interface PaginatedResponse<T> {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

export interface AuthResponse {
    token_type: 'Bearer';
    access_token: string;
    user: User;
}

export interface RegistrationPayload {
    name: string;
    uid: string;
    email: string;
    password: string;
    password_confirmation: string;
    bio?: string;
    preferred_locale: LocaleCode;
}

declare global {
    interface Window {
        __HELPBRIDGE__: BootstrapData;
    }
}
