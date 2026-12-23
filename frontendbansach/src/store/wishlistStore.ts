import AsyncStorage from '@react-native-async-storage/async-storage';
import { create } from 'zustand';
import { createJSONStorage, persist } from 'zustand/middleware';

interface WishlistState {
  bookIds: string[];
  toggleWishlist: (bookId: string) => boolean;
  removeWishlist: (bookId: string) => void;
  isWishlisted: (bookId: string) => boolean;
  clearWishlist: () => void;
}

export const useWishlistStore = create<WishlistState>()(
  persist(
    (set, get) => ({
      bookIds: [],

      toggleWishlist: (bookId) => {
        const exists = get().bookIds.includes(bookId);
        set((state) => ({
          bookIds: exists
            ? state.bookIds.filter((id) => id !== bookId)
            : [bookId, ...state.bookIds],
        }));
        return !exists;
      },

      removeWishlist: (bookId) => {
        set((state) => ({
          bookIds: state.bookIds.filter((id) => id !== bookId),
        }));
      },

      isWishlisted: (bookId) => get().bookIds.includes(bookId),

      clearWishlist: () => set({ bookIds: [] }),
    }),
    {
      name: 'bookstore-wishlist-storage',
      version: 2,
      migrate: () => ({ bookIds: [] }),
      storage: createJSONStorage(() => AsyncStorage),
    }
  )
);
