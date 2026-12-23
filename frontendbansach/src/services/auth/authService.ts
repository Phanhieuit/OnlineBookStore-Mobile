import { apiClient } from '@/services/api/client';
import { API_ENDPOINTS } from '@/services/api/endpoints';
import { mapUser } from '@/services/api/mappers';
import type { ApiAuthResponse } from '@/services/api/types';
import { useAuthStore } from '@/store/authStore';
import type { UserProfile } from '@/types';
import { disablePush } from '@/services/account/pushService';
import { flushAccountSync } from '@/services/account/syncSession';

export interface LoginPayload { identifier: string; password: string; rememberMe: boolean }
export interface RegisterPayload { fullName: string; email: string; phone: string; password: string; confirmPassword: string }
export interface AuthResponse { user: UserProfile; token: string }

export const authService = {
  async login(payload: LoginPayload): Promise<AuthResponse> {
    const { data } = await apiClient.post<ApiAuthResponse>(API_ENDPOINTS.AUTH.LOGIN, {
      identifier: payload.identifier.trim(), password: payload.password, device_name: 'bookstore-app',
    });
    const user = mapUser(data.user);
    await useAuthStore.getState().setSession(user, data.token, payload.rememberMe ? payload.identifier : '');
    return { user, token: data.token };
  },
  async register(payload: RegisterPayload): Promise<AuthResponse> {
    const { data } = await apiClient.post<ApiAuthResponse>(API_ENDPOINTS.AUTH.REGISTER, {
      name: payload.fullName.trim(), email: payload.email.trim().toLowerCase(), phone: payload.phone.trim(),
      password: payload.password, password_confirmation: payload.confirmPassword,
    });
    const user = mapUser(data.user);
    await useAuthStore.getState().setSession(user, data.token, payload.email);
    return { user, token: data.token };
  },
  async forgotPassword(email: string): Promise<{ message: string }> {
    const { data } = await apiClient.post<{ message: string }>(API_ENDPOINTS.AUTH.FORGOT_PASSWORD, { email: email.trim() });
    return data;
  },
  async changePassword(currentPassword: string, newPassword: string): Promise<{ message: string }> {
    const { data } = await apiClient.post<{ message: string }>(API_ENDPOINTS.AUTH.CHANGE_PASSWORD, {
      current_password: currentPassword, password: newPassword, password_confirmation: newPassword,
    });
    return data;
  },
  async logout(): Promise<void> {
    try {
      const token = useAuthStore.getState().token;
      if (token) await flushAccountSync(token);
      await disablePush().catch(() => {});
      await apiClient.post(API_ENDPOINTS.AUTH.LOGOUT);
    }
    catch { /* Local session still expires when the server is unreachable. */ }
    finally { await useAuthStore.getState().logout(); }
  },
  async logoutAll(): Promise<void> {
    const token = useAuthStore.getState().token;
    if (token) await flushAccountSync(token);
    await disablePush().catch(() => {});
    await apiClient.post('/logout-all');
    await useAuthStore.getState().logout();
  },
};
