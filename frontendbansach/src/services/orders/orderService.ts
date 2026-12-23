import { apiClient } from '@/services/api/client';
import { getCollection } from '@/services/api/collection';
import { API_ENDPOINTS } from '@/services/api/endpoints';
import { mapOrder } from '@/services/api/mappers';
import type { ApiOrder, Resource } from '@/services/api/types';
import type { CartItem, Order, PaymentMethod } from '@/types';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useAuthStore } from '@/store/authStore';

export interface CreateOrderPayload {
  items: CartItem[]; subtotal: number; discountAmount: number; shippingFee: number; totalAmount: number;
  voucherCode?: string | null; paymentMethod: PaymentMethod;
  shippingInfo: { fullName: string; phone: string; address: string; note?: string };
}

export const orderService = {
  async getOrders(): Promise<Order[]> {
    return (await getCollection<ApiOrder>(API_ENDPOINTS.ORDERS.LIST)).map(mapOrder);
  },
  async getOrderById(id: string): Promise<Order> {
    const { data } = await apiClient.get<Resource<ApiOrder>>(API_ENDPOINTS.ORDERS.DETAIL(id));
    return mapOrder(data.data);
  },
  async createOrder(payload: CreateOrderPayload): Promise<Order> {
    const body = {
      shipping_name: payload.shippingInfo.fullName, shipping_phone: payload.shippingInfo.phone,
      shipping_address: payload.shippingInfo.address, note: payload.shippingInfo.note,
      payment_method: payload.paymentMethod.toLowerCase(), promotion_code: payload.voucherCode || undefined,
      items: payload.items.map((item) => ({ book_id: Number(item.book.id), quantity: item.quantity })),
    };
    const serialized = JSON.stringify(body);
    const storageKey = 'bookstore_pending_order_' + (useAuthStore.getState().user?.id ?? 'guest');
    let pendingRequest: { body: string; key: string } | null = null;
    try { pendingRequest = JSON.parse(await AsyncStorage.getItem(storageKey) ?? 'null'); } catch { /* Start a new request when there is no saved checkout. */ }
    if (!pendingRequest || pendingRequest.body !== serialized) {
      pendingRequest = { body: serialized, key: 'order-' + Date.now() + '-' + Math.random().toString(36).slice(2) };
      await AsyncStorage.setItem(storageKey, JSON.stringify(pendingRequest));
    }
    const { data } = await apiClient.post<Resource<ApiOrder>>(API_ENDPOINTS.ORDERS.CREATE, body, { headers: { 'Idempotency-Key': pendingRequest.key } });
    await AsyncStorage.removeItem(storageKey);
    const order = mapOrder(data.data);
    return order;
  },
  async cancelOrder(orderId: string): Promise<Order> {
    const { data } = await apiClient.post<Resource<ApiOrder>>(API_ENDPOINTS.ORDERS.CANCEL(orderId));
    return mapOrder(data.data);
  },
};
