import AsyncStorage from '@react-native-async-storage/async-storage';
import { create } from 'zustand';
import { createJSONStorage, persist } from 'zustand/middleware';
import { promotionService } from '@/services/promotions/promotionService';
import type { ApiVoucherValidation } from '@/services/api/types';
import type { Book, CartItem } from '@/types';

const FREE_SHIPPING_THRESHOLD = 300000;
const BASE_SHIPPING_FEE = 25000;
interface CartState {
  items: CartItem[]; appliedVoucherCode: string | null; appliedVoucher: ApiVoucherValidation | null;
  addItem: (book: Book, quantity?: number) => void; removeItem: (id: string) => void;
  updateQuantity: (id: string, quantity: number) => void;
  toggleSelectItem: (id: string) => void; toggleSelectAll: (selected: boolean) => void;
  applyVoucher: (code: string) => Promise<{ ok: boolean; message: string }>;
  clearVoucher: () => void; removeSelectedItems: () => void; clearCart: () => void;
  refreshBooks: (books: Book[]) => void;
}
const noVoucher = { appliedVoucherCode: null, appliedVoucher: null };

export const useCartStore = create<CartState>()(persist((set, get) => ({
  items: [], ...noVoucher,
  addItem: (book, quantity = 1) => {
    if (book.stock <= 0 || quantity < 1) return;
    set((state) => {
      const existing = state.items.find((item) => item.book.id === book.id);
      const nextQuantity = Math.min(100, book.stock, (existing?.quantity ?? 0) + quantity);
      return { ...noVoucher, items: existing
        ? state.items.map((item) => item.book.id === book.id ? { ...item, book, quantity: nextQuantity, selected: true } : item)
        : [{ book, quantity: nextQuantity, selected: true }, ...state.items],
      };
    });
  },
  removeItem: (id) => set((state) => ({ ...noVoucher, items: state.items.filter((item) => item.book.id !== id) })),
  updateQuantity: (id, quantity) => {
    if (quantity < 1) { get().removeItem(id); return; }
    set((state) => ({ ...noVoucher, items: state.items.map((item) => item.book.id === id
      ? { ...item, quantity: Math.max(1, Math.min(100, item.book.stock, quantity)) } : item) }));
  },
  toggleSelectItem: (id) => set((state) => ({ ...noVoucher, items: state.items.map((item) =>
    item.book.id === id ? { ...item, selected: !item.selected } : item) })),
  toggleSelectAll: (selected) => set((state) => ({ ...noVoucher, items: state.items.map((item) => ({ ...item, selected })) })),
  applyVoucher: async (code) => {
    const normalized = code.trim().toUpperCase();
    if (!normalized) return { ok: false, message: 'Vui lòng nhập mã giảm giá' };
    const subtotal = computeCartSummary(get().items, null).subtotal;
    try {
      const voucher = await promotionService.validate(normalized, subtotal);
      if (computeCartSummary(get().items, null).subtotal !== subtotal) {
        return { ok: false, message: 'Giỏ hàng đã thay đổi. Vui lòng áp dụng lại mã.' };
      }
      set({ appliedVoucherCode: voucher.code, appliedVoucher: voucher });
      return { ok: true, message: voucher.message };
    } catch (error) {
      set(noVoucher);
      return { ok: false, message: error instanceof Error ? error.message : 'Không thể kiểm tra mã giảm giá' };
    }
  },
  clearVoucher: () => set(noVoucher),
  removeSelectedItems: () => set((state) => ({ ...noVoucher, items: state.items.filter((item) => !item.selected) })),
  clearCart: () => set({ items: [], ...noVoucher }),
  refreshBooks: (books) => set((state) => {
    const items = state.items.map((item) => {
      const book = books.find((entry) => entry.id === item.book.id);
      return { ...item, book: book ?? { ...item.book, stock: 0 } };
    });
    const changed = items.some((item, index) => item.book.price !== state.items[index].book.price
      || item.book.stock !== state.items[index].book.stock);
    return { items, ...(changed ? noVoucher : {}) };
  }),
}), {
  name: 'bookstore-cart-storage', version: 2, migrate: () => ({ items: [], ...noVoucher }),
  partialize: (state) => ({ items: state.items }),
  storage: createJSONStorage(() => AsyncStorage),
}));

export function computeCartSummary(items: CartItem[], voucherCode: string | null, voucher?: ApiVoucherValidation | null) {
  const selectedItems = items.filter((item) => item.selected);
  const subtotal = selectedItems.reduce((sum, item) => sum + item.book.price * item.quantity, 0);
  const originalSubtotal = selectedItems.reduce((sum, item) => sum + item.book.originalPrice * item.quantity, 0);
  let voucherDiscount = 0;
  if (voucher && voucher.code === voucherCode && subtotal >= voucher.min_order_amount) {
    voucherDiscount = voucher.discount_type === 'percent' ? subtotal * voucher.discount_value / 100 : voucher.discount_value;
    if (voucher.max_discount_amount !== null) voucherDiscount = Math.min(voucherDiscount, voucher.max_discount_amount);
    voucherDiscount = Math.min(subtotal, Math.round(voucherDiscount * 100) / 100);
  }
  const shippingFee = !selectedItems.length || subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : BASE_SHIPPING_FEE;
  return {
    selectedItems, subtotal, catalogSavings: Math.max(0, originalSubtotal - subtotal), voucherDiscount, shippingFee,
    total: Math.max(0, subtotal - voucherDiscount + shippingFee),
    totalQuantity: items.reduce((sum, item) => sum + item.quantity, 0),
    selectedCount: selectedItems.reduce((sum, item) => sum + item.quantity, 0),
    freeShippingThreshold: FREE_SHIPPING_THRESHOLD, remainingForFreeShip: Math.max(0, FREE_SHIPPING_THRESHOLD - subtotal),
  };
}
