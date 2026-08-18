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
}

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
