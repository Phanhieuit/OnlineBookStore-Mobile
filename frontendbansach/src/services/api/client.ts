import { create, AxiosError, type InternalAxiosRequestConfig } from 'axios';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

import { API_CONFIG } from './endpoints';

const TOKEN_KEY = 'bookstore_access_token';
let unauthorizedHandler: ((token: string) => Promise<void>) | undefined;

export function onUnauthorized(handler: (token: string) => Promise<void>): void {
  unauthorizedHandler = handler;
}

export async function getStoredAccessToken(): Promise<string | null> {
  try {
    if (Platform.OS === 'web') {
      return typeof window !== 'undefined' ? window.localStorage.getItem(TOKEN_KEY) : null;
    }
    return await SecureStore.getItemAsync(TOKEN_KEY);
  } catch {
    return null;
  }
}

export async function setStoredAccessToken(token: string | null): Promise<void> {
  try {
    if (Platform.OS === 'web') {
      if (typeof window !== 'undefined') {
        if (token) window.localStorage.setItem(TOKEN_KEY, token);
        else window.localStorage.removeItem(TOKEN_KEY);
      }
      return;
    }
    if (token) {
      await SecureStore.setItemAsync(TOKEN_KEY, token);
    } else {
      await SecureStore.deleteItemAsync(TOKEN_KEY);
    }
  } catch {
    // Ignore storage error gracefully
  }
}

export class ApiError extends Error {
  status?: number;
  code?: string;

  constructor(message: string, status?: number, code?: string) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.code = code;
  }
}

export const apiClient = create({
  baseURL: API_CONFIG.BASE_URL,
  timeout: API_CONFIG.TIMEOUT_MS,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

apiClient.interceptors.request.use(
  async (config: InternalAxiosRequestConfig) => {
    const token = await getStoredAccessToken();
    if (token && !config.headers.Authorization) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => Promise.reject(error)
);

apiClient.interceptors.response.use(
  (response) => response,
  async (error: AxiosError<{ message?: string; error?: string; errors?: Record<string, string[]> }>) => {
    if (!error.response) {
      return Promise.reject(
        new ApiError(
          'Không thể kết nối máy chủ. Vui lòng kiểm tra kết nối mạng và thử lại.',
          0,
          'NETWORK_ERROR'
        )
      );
    }

    const status = error.response.status;
    if (status === 502 && (error.response.data as { code?: string })?.code === 'BACKEND_UNAVAILABLE') {
      return Promise.reject(new ApiError(error.response.data.message ?? 'Không kết nối được Laravel.', 502, 'BACKEND_UNAVAILABLE'));
    }
    const validationErrors = Object.values(error.response.data?.errors ?? {}).flat();
    const serverMessage = validationErrors[0] || error.response.data?.message || error.response.data?.error;

    if (status === 401) {
      const authorization = error.config?.headers?.Authorization;
      if (typeof authorization === 'string' && !['/login', '/register'].includes(error.config?.url ?? '')) {
        await unauthorizedHandler?.(authorization.replace(/^Bearer /, ''));
      }
      return Promise.reject(
        new ApiError(serverMessage ?? 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 401, 'UNAUTHORIZED')
      );
    }

    if (status === 404) {
      return Promise.reject(new ApiError(serverMessage ?? 'Không tìm thấy dữ liệu yêu cầu.', 404, 'NOT_FOUND'));
    }

    if (status >= 500) {
      return Promise.reject(
        new ApiError(serverMessage ?? 'Hệ thống đang bảo trì. Vui lòng thử lại sau ít phút.', status, 'SERVER_ERROR')
      );
    }

    return Promise.reject(
      new ApiError(serverMessage ?? 'Đã có lỗi xảy ra. Vui lòng thử lại.', status, 'REQUEST_ERROR')
    );
  }
);
