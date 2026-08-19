export type LocaleCode = 'ja' | 'en' | 'zh_CN' | 'vi' | 'ko';

export type HelpRequestStatus = 'open' | 'matched' | 'completed' | 'closed';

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
}

export interface PublicProfile extends UserSummary {
  created_at: string;
  supported_languages: string[];
  social_links: Array<{ service: string; label: string; url: string }>;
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

export interface ProfileOptions {
  languages: string[];
  locales: Record<LocaleCode, string>;
  prefectures: string[];
}

export interface CurrentProfileResponse extends ResourceResponse<User> {
  options: ProfileOptions;
}

export interface ProfileSearchResponse extends PaginatedResponse<UserSummary> {
  recommended: UserSummary[];
}

export type ReportReason = 'spam' | 'harassment' | 'impersonation' | 'inappropriate_content' | 'other';

export interface Requester {
  id: number;
  uid: string;
  name: string;
  role: string;
  languages: string[];
  residence_prefecture: string | null;
}

export interface Application {
  id: number;
  help_request_id: number;
  helper_id: number;
  comment: string;
  status: 'pending' | 'accepted' | 'rejected';
}

export interface Message {
  id: number;
  help_request_id: number;
  application_id: number | null;
  sender_id: number;
  body: string;
  created_at: string;
  sender?: Pick<Requester, 'id' | 'uid' | 'name'>;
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
  current_user_application?: Application | null;
  permissions: HelpRequestPermissions;
}

export interface HelpRequestPayload {
  title: string;
  description: string;
  location: string;
  preferred_datetime: string;
  reward: number;
  language: string;
}

export interface RegistrationPayload {
  name: string;
  uid: string;
  email: string;
  password: string;
  password_confirmation: string;
  preferred_locale: LocaleCode;
  device_name: string;
}

export interface AuthResponse {
  token_type: 'Bearer';
  access_token: string;
  user: User;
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
