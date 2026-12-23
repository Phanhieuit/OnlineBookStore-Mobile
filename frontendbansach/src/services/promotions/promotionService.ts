import { apiClient } from '@/services/api/client';
import { API_ENDPOINTS } from '@/services/api/endpoints';
import type { ApiPromotion, ApiVoucherValidation, Resource } from '@/services/api/types';

export const promotionService = {
  async getPromotions(): Promise<ApiPromotion[]> {
    const { data } = await apiClient.get<Resource<ApiPromotion[]>>(API_ENDPOINTS.PROMOTIONS.LIST);
    return data.data;
  },
  async validate(code: string, subtotal: number): Promise<ApiVoucherValidation> {
    const { data } = await apiClient.post<ApiVoucherValidation>(API_ENDPOINTS.PROMOTIONS.VALIDATE, {
      code: code.trim().toUpperCase(), subtotal,
    });
    return data;
  },
};
