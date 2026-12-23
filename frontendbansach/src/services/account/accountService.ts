import { apiClient } from '@/services/api/client';
import { mapBook } from '@/services/api/mappers';
import type { ApiBook, Resource } from '@/services/api/types';
import type { CartItem, NotificationItem } from '@/types';

export interface Preferences { order_notifications: boolean; promotion_notifications: boolean }
interface ApiNotification { id: number; type: 'ORDER' | 'PROMOTION' | 'SYSTEM'; title: string; message: string; created_at: string; read_at: string | null; order_id: number | null }
export const accountService = {
  async cart(token: string): Promise<CartItem[]> {
    const { data } = await apiClient.get<Resource<{ book: ApiBook; quantity: number }[]>>('/cart', { headers: { Authorization: 'Bearer ' + token } });
    return data.data.map((item) => ({ book: mapBook(item.book), quantity: item.quantity, selected: true }));
  },
  async saveCart(items: CartItem[], token: string) {
    await apiClient.put('/cart', { items: items.map((item) => ({ book_id: Number(item.book.id), quantity: item.quantity })) }, { headers: { Authorization: 'Bearer ' + token } });
  },
  async favorites(token: string): Promise<string[]> {
    const { data } = await apiClient.get<Resource<ApiBook[]>>('/favorites', { headers: { Authorization: 'Bearer ' + token } });
    return data.data.map((book) => String(book.id));
  },
  async favorite(id: string, selected: boolean, token: string) {
    const config = { headers: { Authorization: 'Bearer ' + token } };
    if (selected) await apiClient.put('/favorites/' + id, {}, config);
    else await apiClient.delete('/favorites/' + id, config);
  },
  async notifications(): Promise<NotificationItem[]> {
    const { data } = await apiClient.get<Resource<ApiNotification[]>>('/notifications');
    return data.data.map((item) => ({ id: String(item.id), type: item.type, title: item.title,
      message: item.message, createdAt: item.created_at, read: Boolean(item.read_at),
      orderId: item.order_id ? String(item.order_id) : undefined }));
  },
  async read(id: string) { await apiClient.patch('/notifications/' + id + '/read'); },
  async readAll() { await apiClient.post('/notifications/read-all'); },
  async preferences(): Promise<Preferences> { return (await apiClient.get<Resource<Preferences>>('/user/preferences')).data.data; },
  async savePreferences(preferences: Partial<Preferences>) { await apiClient.put('/user/preferences', preferences); },
};
