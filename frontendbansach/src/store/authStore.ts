import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { create } from 'zustand';

import { ApiError, onUnauthorized, setStoredAccessToken } from '@/services/api/client';
import { queryClient } from '@/services/api/queryClient';
import { profileService } from '@/services/auth/profileService';
import { useAppStore } from '@/store/appStore';
import { useCartStore } from '@/store/cartStore';
import { useWishlistStore } from '@/store/wishlistStore';
import type { UserProfile } from '@/types';

const USER_SESSION_KEY = 'bookstore_user_session_v2';
const REMEMBER_ME_KEY = 'bookstore_remember_identifier_v2';

async function secureGet(key: string): Promise<string | null> {
  try {
    if (Platform.OS === 'web') return typeof window !== 'undefined' ? window.localStorage.getItem(key) : null;
    return await SecureStore.getItemAsync(key);
  } catch { return null; }
}
async function secureSet(key: string, value: string | null): Promise<void> {
  if (Platform.OS === 'web') {
    if (typeof window !== 'undefined') {
      if (value === null) window.localStorage.removeItem(key);
      else window.localStorage.setItem(key, value);
    }
  } else if (value === null) await SecureStore.deleteItemAsync(key);
  else await SecureStore.setItemAsync(key, value);
}

export const GUEST_USER: UserProfile = {
  id: '', fullName: 'Bạn', email: '', phone: '', avatarInitials: 'BS',
  memberTier: 'Thành viên', joinedAt: '', addresses: [],
};

interface AuthState {
  user: UserProfile | null; token: string | null; isAuthenticated: boolean; isHydrated: boolean;
  rememberedIdentifier: string;
  hydrate: () => Promise<void>;
  setSession: (user: UserProfile, token: string, rememberIdentifier?: string) => Promise<void>;
  refreshProfile: () => Promise<UserProfile>;
  updateUserProfile: (patch: { fullName: string; email: string; phone: string }) => Promise<void>;
  logout: () => Promise<void>;
}

async function saveProfile(user: UserProfile, token: string) {
  await secureSet(USER_SESSION_KEY, JSON.stringify({ user, token }));
}

export const useAuthStore = create<AuthState>((set, get) => ({
  user: null, token: null, isAuthenticated: false, isHydrated: false, rememberedIdentifier: '',
  hydrate: async () => {
    try {
      // Remove credentials and sessions left by the old demo implementation.
      await Promise.all(['bookstore_user_password', 'bookstore_user_session'].map((key) => secureSet(key, null)));
      const [raw, remembered] = await Promise.all([secureGet(USER_SESSION_KEY), secureGet(REMEMBER_ME_KEY)]);
      set({ rememberedIdentifier: remembered ?? '' });
      if (raw) {
        const session = JSON.parse(raw) as { user: UserProfile; token: string };
        if (session.user?.id && session.token && !session.token.startsWith('mock-')) {
          await setStoredAccessToken(session.token);
          set({ user: session.user, token: session.token, isAuthenticated: true });
          try { await get().refreshProfile(); }
          catch (error) { if (error instanceof ApiError && error.status === 401) await get().logout(); }
          return;
        }
      }
      await setStoredAccessToken(null);
    } catch {
      await setStoredAccessToken(null);
      set({ user: null, token: null, isAuthenticated: false });
    } finally { set({ isHydrated: true }); }
  },
  setSession: async (user, token, rememberIdentifier) => {
    await queryClient.cancelQueries();
    queryClient.clear();
    if (get().user?.id && get().user?.id !== user.id) {
      useCartStore.getState().clearCart();
      useWishlistStore.getState().clearWishlist();
    }
    useAppStore.getState().clearAccountData();
    await setStoredAccessToken(token);
    await saveProfile(user, token);
    if (rememberIdentifier !== undefined) await secureSet(REMEMBER_ME_KEY, rememberIdentifier || null);
    set({ user, token, isAuthenticated: true, rememberedIdentifier: rememberIdentifier ?? get().rememberedIdentifier });
  },
  refreshProfile: async () => {
    const token = get().token;
    const user = await profileService.getProfile();
    if (token && token === get().token) {
      await saveProfile(user, token);
      set({ user });
    }
    return user;
  },
  updateUserProfile: async (patch) => {
    const token = get().token;
    const user = await profileService.updateProfile(patch);
    if (token && token === get().token) {
      await saveProfile(user, token);
      set({ user });
      await queryClient.invalidateQueries({ queryKey: ['profile'] });
    }
  },
  logout: async () => {
    // Clear state before cancelling requests so stale responses cannot restore this account.
    set({ user: null, token: null, isAuthenticated: false });
    await setStoredAccessToken(null);
    await secureSet(USER_SESSION_KEY, null);
    await queryClient.cancelQueries();
    queryClient.clear();
    useAppStore.getState().clearAccountData();
    useCartStore.getState().clearCart();
    useWishlistStore.getState().clearWishlist();
    await import('@react-native-async-storage/async-storage').then((module) => module.default.removeItem('bookstore_push_token'));
  },
}));

onUnauthorized(async (token) => {
  if (useAuthStore.getState().token === token) await useAuthStore.getState().logout();
});
