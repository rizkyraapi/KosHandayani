import axios from 'axios';
import Cookies from 'js-cookie';
import {
  AUTH_REMEMBER_COOKIE,
  AUTH_ROLE_COOKIE,
  AUTH_TOKEN_COOKIE,
  getRoleDashboardPath,
  isUserRole,
  type UserRole,
} from './auth-constants';
import apiClient from './axios';

export type AuthUser = {
  id: number;
  full_name: string;
  email: string;
  role: UserRole;
  whatsapp?: string | null;
  gender?: 'male' | 'female' | null;
  pekerjaan?: string | null;
  address?: string | null;
  profile_completed: boolean;
  email_verified?: boolean;
  email_verified_at?: string | null;
  profile_photo?: string | null;
  profile_photo_url?: string | null;
  created_at?: string | null;
};

export type LoginCredentials = {
  email: string;
  password: string;
  remember?: boolean;
};

export type RegisterPayload = {
  full_name: string;
  email: string;
  password: string;
  password_confirmation: string;
  whatsapp?: string;
};

export type ForgotPasswordPayload = {
  email: string;
};

export type ResetPasswordPayload = {
  token: string;
  email: string;
  password: string;
  password_confirmation: string;
};

type ApiUser = {
  id: number;
  full_name?: string | null;
  name?: string | null;
  email: string;
  role: unknown;
  whatsapp?: string | null;
  phone?: string | null;
  gender?: 'male' | 'female' | null;
  pekerjaan?: string | null;
  job?: string | null;
  address?: string | null;
  profile_completed?: boolean | null;
  email_verified?: boolean | null;
  email_verified_at?: string | null;
  profile_photo?: string | null;
  profile_photo_url?: string | null;
  created_at?: string | null;
};

type AuthResponse = {
  token?: string;
  user?: ApiUser;
  data?: {
    token?: string;
    user?: ApiUser;
  };
  message?: string;
};

type AuthMessageResponse = {
  success?: boolean;
  message?: string;
  errors?: Record<string, string[]>;
};

const SESSION_IDLE_MINUTES = Number(process.env.NEXT_PUBLIC_SESSION_IDLE_MINUTES ?? 120);
const REMEMBER_SESSION_DAYS = 30;

function idleMinutesToCookieDays(minutes: number) {
  return minutes / 60 / 24;
}

export class AuthError extends Error {
  errors?: Record<string, string[]>;

  constructor(message: string, errors?: Record<string, string[]>) {
    super(message);
    this.name = 'AuthError';
    this.errors = errors;
  }
}

function normalizeUser(user?: ApiUser): AuthUser {
  if (!user || !isUserRole(user.role)) {
    throw new AuthError('Akun tidak dapat dikenali. Silakan masuk kembali.');
  }

  return {
    id: user.id,
    full_name: user.full_name || user.name || '',
    email: user.email,
    role: user.role,
    whatsapp: user.whatsapp ?? user.phone ?? null,
    gender: user.gender === 'male' || user.gender === 'female' ? user.gender : null,
    pekerjaan: user.pekerjaan ?? user.job ?? null,
    address: user.address ?? null,
    profile_completed: Boolean(user.profile_completed),
    email_verified: Boolean(user.email_verified),
    email_verified_at: user.email_verified_at ?? null,
    profile_photo: user.profile_photo ?? null,
    profile_photo_url: user.profile_photo_url ?? null,
    created_at: user.created_at ?? null,
  };
}

function getAuthUser(response: AuthResponse) {
  return response.user ?? response.data?.user;
}

function getAuthToken(response: AuthResponse) {
  return response.token ?? response.data?.token;
}

function persistSession(user: AuthUser, remember = false, token?: string) {
  const options: Cookies.CookieAttributes = {
    path: '/',
    sameSite: 'lax',
    secure: typeof window !== 'undefined' && window.location.protocol === 'https:',
    expires: remember ? REMEMBER_SESSION_DAYS : idleMinutesToCookieDays(SESSION_IDLE_MINUTES),
  };

  if (remember) {
    options.expires = 30;
    Cookies.set(AUTH_REMEMBER_COOKIE, '1', {
      path: '/',
      expires: 30,
      sameSite: 'lax',
      secure: typeof window !== 'undefined' && window.location.protocol === 'https:',
    });
  } else {
    Cookies.remove(AUTH_REMEMBER_COOKIE, { path: '/' });
  }

  Cookies.set(AUTH_ROLE_COOKIE, user.role, options);

  if (token) {
    Cookies.set(AUTH_TOKEN_COOKIE, token, options);
  }
}

function isRememberedSession() {
  return Cookies.get(AUTH_REMEMBER_COOKIE) === '1';
}

function clearBrowserStorage() {
  if (typeof window === 'undefined') {
    return;
  }

  try {
    window.localStorage.clear();
  } catch {
    // Storage can be unavailable in private browsing or restricted contexts.
  }

  try {
    window.sessionStorage.clear();
  } catch {
    // Storage can be unavailable in private browsing or restricted contexts.
  }
}

function clearSessionCookies() {
  [
    AUTH_ROLE_COOKIE,
    AUTH_REMEMBER_COOKIE,
    AUTH_TOKEN_COOKIE,
    'XSRF-TOKEN',
    'laravel_session',
    'koshandayani_session',
    'kos_handayani_session',
  ].forEach((cookieName) => {
    Cookies.remove(cookieName);
    Cookies.remove(cookieName, { path: '/' });
  });
}

function clearLocalSession() {
  clearSessionCookies();
  clearBrowserStorage();
}

export function getRedirectPathForRole(role: UserRole) {
  return getRoleDashboardPath(role);
}

function friendlyErrorMessage(message?: string) {
  if (!message) return undefined;

  const lowerMessage = message.toLowerCase();

  if (lowerMessage.includes('validation failed')) {
    return 'Mohon lengkapi data yang masih kosong.';
  }

  if (lowerMessage.includes('unauthorized') || lowerMessage.includes('unauthenticated')) {
    return 'Sesi Anda telah berakhir. Silakan masuk kembali.';
  }

  if (lowerMessage.includes('forbidden')) {
    return 'Anda tidak memiliki akses untuk melakukan tindakan ini.';
  }

  if (lowerMessage.includes('internal server error')) {
    return 'Terjadi kendala. Silakan coba lagi.';
  }

  if (lowerMessage.includes('token reset password') || lowerMessage.includes('token tidak valid')) {
    return 'Tautan sudah tidak berlaku atau telah kedaluwarsa.';
  }

  return message;
}

export function getAuthErrorMessage(error: unknown, fallback = 'Terjadi kendala. Silakan coba lagi.') {
  if (error instanceof AuthError) {
    return friendlyErrorMessage(error.message) ?? fallback;
  }

  if (axios.isAxiosError(error)) {
    const data = error.response?.data as { message?: string; errors?: Record<string, string[]> } | undefined;
    const firstError = data?.errors ? Object.values(data.errors).flat()[0] : undefined;

    return friendlyErrorMessage(firstError ?? data?.message) ?? fallback;
  }

  if (error instanceof Error) {
    return friendlyErrorMessage(error.message) ?? fallback;
  }

  return fallback;
}

export function isUnauthorizedError(error: unknown) {
  return axios.isAxiosError(error) && error.response?.status === 401;
}

export const authService = {
  async login(credentials: LoginCredentials) {
    clearLocalSession();

    const { data } = await apiClient.post<AuthResponse>('/login', credentials);
    const user = normalizeUser(getAuthUser(data));

    persistSession(user, Boolean(credentials.remember), getAuthToken(data));

    return user;
  },

  async register(payload: RegisterPayload) {
    clearLocalSession();

    const { data } = await apiClient.post<AuthResponse>('/register', {
      ...payload,
      name: payload.full_name,
      phone: payload.whatsapp,
      role: 'tenant',
    });
    const apiUser = getAuthUser(data);

    if (!apiUser) {
      return null;
    }

    const user = normalizeUser(apiUser);
    persistSession(user, false, getAuthToken(data));

    return user;
  },

  async me() {
    const { data } = await apiClient.get<{ user?: ApiUser; data?: { user?: ApiUser } }>('/me');

    const user = normalizeUser(data.user ?? data.data?.user);
    persistSession(user, isRememberedSession());

    return user;
  },

  async touchSession() {
    const { data } = await apiClient.get<{ user?: ApiUser; data?: { user?: ApiUser } }>('/me');
    const user = normalizeUser(data.user ?? data.data?.user);
    persistSession(user, isRememberedSession());

    return user;
  },

  async logout() {
    try {
      await apiClient.post('/logout');
    } catch {
      // Logout lokal tetap harus berhasil meski token sudah invalid/expired di server.
    } finally {
      clearLocalSession();
    }
  },

  async forgotPassword(payload: ForgotPasswordPayload) {
    const { data } = await apiClient.post<AuthMessageResponse>('/forgot-password', payload);

    return data;
  },

  async resetPassword(payload: ResetPasswordPayload) {
    const { data } = await apiClient.post<AuthMessageResponse>('/reset-password', payload);
    clearLocalSession();

    return data;
  },

  clearSession: clearLocalSession,
};
