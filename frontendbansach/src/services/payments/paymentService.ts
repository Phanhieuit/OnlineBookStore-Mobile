import { apiClient } from '@/services/api/client';
import type { Resource } from '@/services/api/types';
export interface PaymentSession { payment_url?: string; bank_name?: string; account_name?: string; account_number?: string; amount?: number; transfer_content?: string }
export interface PaymentMethodInfo { id: string; label: string; available: boolean }
export interface PaymentRecord { id: number; amount: number; payment_method: string; status: 'pending' | 'completed' | 'failed' | 'refunded'; created_at: string; paid_at: string | null; transaction_code: string | null; order: { id: number; order_code: string } }
export const paymentService = {
  async methods() { return (await apiClient.get<Resource<PaymentMethodInfo[]>>('/payment-methods')).data.data; },
  async start(orderId: string) { return (await apiClient.post<Resource<PaymentSession>>('/orders/' + orderId + '/payments')).data.data; },
  async transactions() {
    const records: PaymentRecord[] = [];
    let page = 1;
    let lastPage = 1;
    do {
      const response = await apiClient.get<Resource<{data: PaymentRecord[]; last_page?: number}>>('/payments', { params: { page } });
      records.push(...response.data.data.data);
      lastPage = response.data.data.last_page ?? 1;
      page++;
    } while (page <= lastPage);
    return records;
  },
};
