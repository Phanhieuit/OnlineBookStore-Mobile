import Constants from 'expo-constants';
import { Platform } from 'react-native';
import { resolveApiBaseUrl } from './baseUrl';

export const API_CONFIG = {
  BASE_URL: resolveApiBaseUrl({
    configuredUrl: process.env.EXPO_PUBLIC_API_URL,
    development: __DEV__,
    platform: Platform.OS,
    webOrigin: typeof window !== 'undefined' ? window.location?.origin : undefined,
    hostUri: Constants.expoConfig?.hostUri,
  }),
  TIMEOUT_MS: 15000,
} as const;

export const API_ENDPOINTS = {
  AUTH: {
    LOGIN: '/login',
    REGISTER: '/register',
    FORGOT_PASSWORD: '/forgot-password',
    ME: '/user/profile',
    CHANGE_PASSWORD: '/change-password',
    LOGOUT: '/logout',
  },
  ADDRESSES: {
    CREATE: '/user/addresses',
    DEFAULT: (id: string) => `/user/addresses/${id}/default`,
    DELETE: (id: string) => `/user/addresses/${id}`,
  },
  BOOKS: {
    LIST: '/books',
    DETAIL: (id: string) => `/books/${id}`,
    CATEGORIES: '/categories',
  },
  ORDERS: {
    LIST: '/orders',
    CREATE: '/orders',
    DETAIL: (id: string) => `/orders/${id}`,
    CANCEL: (id: string) => `/orders/${id}/cancel`,
  },
  PROMOTIONS: { LIST: '/promotions', VALIDATE: '/promotions/validate' },
} as const;
