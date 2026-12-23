import AsyncStorage from '@react-native-async-storage/async-storage';
import { create } from 'zustand';
import { createJSONStorage, persist } from 'zustand/middleware';
import type { NotificationItem } from '@/types';
import { accountService } from '@/services/account/accountService';
import { showToast } from '@/components/common/ToastBanner';

interface AppState {
  hasCompletedOnboarding: boolean; searchHistory: string[]; notifications: NotificationItem[];
  notificationsEnabled: boolean; promoEmailsEnabled: boolean;
  completeOnboarding: () => void;
  addSearchHistory: (term: string) => void; removeSearchHistoryItem: (term: string) => void;
  clearSearchHistory: () => void; clearAccountData: () => void;
  markNotificationRead: (id: string) => void; markAllNotificationsRead: () => void;
  addNotification: (item: Omit<NotificationItem, 'id' | 'createdAt' | 'read'>) => void;
  toggleNotificationsEnabled: (value: boolean) => void; togglePromoEmailsEnabled: (value: boolean) => void;
}

export const useAppStore = create<AppState>()(persist((set) => ({
  hasCompletedOnboarding: false, searchHistory: [], notifications: [],
  notificationsEnabled: true, promoEmailsEnabled: true,
  completeOnboarding: () => set({ hasCompletedOnboarding: true }),
  addSearchHistory: (term) => {
    const trimmed = term.trim();
    if (trimmed) set((state) => ({
      searchHistory: [trimmed, ...state.searchHistory.filter((item) => item.toLowerCase() !== trimmed.toLowerCase())].slice(0, 8),
    }));
  },
  removeSearchHistoryItem: (term) => set((state) => ({ searchHistory: state.searchHistory.filter((item) => item !== term) })),
  clearSearchHistory: () => set({ searchHistory: [] }),
  clearAccountData: () => set({ notifications: [], searchHistory: [] }),
  markNotificationRead: (id) => { void accountService.read(id).then(() => set((state) => ({
    notifications: state.notifications.map((item) => item.id === id ? { ...item, read: true } : item),
  }))).catch((error) => showToast(error.message, 'error')); },
  markAllNotificationsRead: () => { void accountService.readAll().then(() => set((state) => ({ notifications: state.notifications.map((item) => ({ ...item, read: true })) }))).catch((error) => showToast(error.message, 'error')); },
  addNotification: (item) => set((state) => ({
    notifications: [{ ...item, id: 'event-' + Date.now(), createdAt: new Date().toISOString(), read: false }, ...state.notifications],
  })),
  toggleNotificationsEnabled: (value) => { void accountService.savePreferences({ order_notifications: value })
    .then(() => set({ notificationsEnabled: value })).catch((error) => showToast(error.message, 'error')); },
  togglePromoEmailsEnabled: (value) => { void accountService.savePreferences({ promotion_notifications: value })
    .then(() => set({ promoEmailsEnabled: value })).catch((error) => showToast(error.message, 'error')); },
}), {
  name: 'bookstore-app-storage',
  version: 2,
  migrate: (persisted) => {
    const old = persisted as Partial<AppState>;
    return { hasCompletedOnboarding: old.hasCompletedOnboarding ?? false, notifications: [], searchHistory: [] };
  },
  storage: createJSONStorage(() => AsyncStorage),
}));
